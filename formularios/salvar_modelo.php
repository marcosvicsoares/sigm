<?php
require_once('../auth.php');
require_once('../helpers/formularios.php');

formulariosGarantirTabelas($conn);

function formulariosLimitePostBytes(string $limite): int
{
    $limite = trim($limite);
    if ($limite === '' || $limite === '0') {
        return 0;
    }
    $valor = (float)$limite;
    $unidade = strtolower(substr($limite, -1));
    if ($unidade === 'g') {
        $valor *= 1024;
    }
    if ($unidade === 'g' || $unidade === 'm') {
        $valor *= 1024;
    }
    if ($unidade === 'g' || $unidade === 'm' || $unidade === 'k') {
        $valor *= 1024;
    }
    return (int)$valor;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}
$postLimit = formulariosLimitePostBytes((string)ini_get('post_max_size'));
if ($postLimit > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimit) {
    http_response_code(413);
    exit('O envio excedeu o limite de dados configurado no servidor. Reduza o tamanho dos anexos ou solicite o ajuste de post_max_size.');
}
if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    exit('Requisição inválida. Atualize o formulário e tente novamente.');
}

$tipo = (string)($_POST['tipo'] ?? '');
if (!in_array($tipo, ['moc', 'falha'], true)) {
    http_response_code(422);
    exit('Tipo de formulário inválido.');
}
$criador = (int)$_SESSION['usuario_id'];
$formularioId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (array_key_exists('id', $_POST) && ($formularioId === false || (int)$formularioId < 1)) {
    http_response_code(422);
    exit('Identificador de documento inválido.');
}
$formularioId = $formularioId === false ? 0 : (int)$formularioId;
$emEdicao = $formularioId > 0;
$registroAtual = null;
$dadosAtuais = [];
$dadosJsonOriginal = '';
if ($emEdicao) {
    $stmt = $conn->prepare('SELECT id,tipo,codigo,titulo,status,dados_json,criado_por FROM formularios_registros WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $formularioId);
    $stmt->execute();
    $registroAtual = $stmt->get_result()->fetch_assoc();
    if (!$registroAtual) {
        http_response_code(404);
        exit('Documento não encontrado.');
    }
    if ($registroAtual['tipo'] !== $tipo) {
        http_response_code(422);
        exit('O tipo do documento não pode ser alterado.');
    }
    if (!formulariosPodeEditar($conn, $formularioId, $criador)) {
        http_response_code(403);
        exit('Somente o criador ou um responsável por assinatura pode editar este documento.');
    }
    $dadosAtuais = json_decode($registroAtual['dados_json'], true);
    $dadosAtuais = is_array($dadosAtuais) ? $dadosAtuais : [];
    $dadosJsonOriginal = (string)$registroAtual['dados_json'];
}

$titulo = trim((string)($_POST['titulo'] ?? ''));
if ($titulo === '') {
    http_response_code(422);
    exit('Informe o título ou resumo do documento.');
}
$motivoEdicao = trim(strip_tags((string)($_POST['motivo_edicao'] ?? '')));
if ($emEdicao && ($motivoEdicao === '' || mb_strlen($motivoEdicao, 'UTF-8') > 500)) {
    http_response_code(422);
    exit('Informe o motivo da edição (até 500 caracteres).');
}

$entrada = is_array($_POST['dados'] ?? null) ? $_POST['dados'] : [];
$funcionariosValidos = [];
foreach (formulariosFuncionariosAtivos($conn) as $func) {
    $funcionariosValidos[(int)$func['id']] = $func;
}
$estoqueValido = $tipo === 'moc' ? formulariosItensEstoque($conn) : [];
$campos = [];
$checks = [];
foreach (formulariosModelo($tipo) as $section) {
    foreach ($section[2] as $f) {
        $key = $f[0];
        $fieldType = $f[2] ?? 'textarea';
        if ($fieldType === 'checks') {
            $checks[$key] = $f[3];
        } else {
            $campos[$key] = $fieldType;
        }
    }
}

$criadorInfo = formulariosUsuarioAtual($conn, $emEdicao ? (int)$registroAtual['criado_por'] : $criador);
$solicitante = [
    'id' => (int)($criadorInfo['id'] ?? $criador),
    'nome' => (string)($criadorInfo['nome_completo'] ?? ''),
    'matricula' => (string)($criadorInfo['matricula'] ?? ''),
    'funcao' => (string)($criadorInfo['funcao'] ?? ''),
    'setor' => (string)($criadorInfo['setor'] ?? ''),
];
$dados = $emEdicao ? $dadosAtuais : [
    'titulo_documento' => $titulo,
    'solicitante' => $solicitante,
    'data_registro' => date('Y-m-d'),
];
$dados['titulo_documento'] = $titulo;
$dados['solicitante'] = $solicitante;
if (!$emEdicao) {
    $dados['data_registro'] = date('Y-m-d');
}

foreach ($campos as $key => $fieldType) {
    $value = $entrada[$key] ?? null;
    if ($fieldType === 'moc_reference') {
        continue;
    }
    if ($fieldType === 'employee') {
        $id = $value === '' || $value === null ? 0 : (int)$value;
        if ($id && !isset($funcionariosValidos[$id])) {
            $oldValue = $dadosAtuais[$key] ?? null;
            if (!$emEdicao || !is_array($oldValue) || (int)($oldValue['id'] ?? 0) !== $id) {
                http_response_code(422);
                exit('Funcionário selecionado inválido.');
            }
            $dados[$key] = $oldValue;
        } else {
            if (in_array($key, ['implementado_por', 'monitorado_por'], true) && !$id) {
                http_response_code(422);
                exit('Selecione um funcionário cadastrado para o campo: ' . formulariosEscape($key));
            }
            $dados[$key] = $id ? [
                'id' => $id,
                'nome' => $funcionariosValidos[$id]['nome_completo'],
                'matricula' => $funcionariosValidos[$id]['matricula'],
                'setor' => $funcionariosValidos[$id]['setor'],
            ] : null;
        }
    } elseif ($fieldType === 'employees') {
        $selected = [];
        if (is_array($value)) {
            $oldById = [];
            foreach ((array)($dadosAtuais[$key] ?? []) as $oldEmployee) {
                if (is_array($oldEmployee) && !empty($oldEmployee['id'])) {
                    $oldById[(int)$oldEmployee['id']] = $oldEmployee;
                }
            }
            foreach (array_slice($value, 0, 80) as $rawId) {
                $id = (int)$rawId;
                if (!$id) {
                    continue;
                }
                if (isset($funcionariosValidos[$id])) {
                    $person = $funcionariosValidos[$id];
                    $selected[] = ['id' => $id, 'nome' => $person['nome_completo'], 'matricula' => $person['matricula'], 'setor' => $person['setor']];
                } elseif ($emEdicao && isset($oldById[$id])) {
                    $selected[] = $oldById[$id];
                } else {
                    http_response_code(422);
                    exit('A lista contém um funcionário inválido.');
                }
            }
        }
        $dados[$key] = $selected;
    } elseif ($fieldType === 'stock_table') {
        $rows = [];
        foreach (array_slice(is_array($value) ? $value : [], 0, 30) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $estoqueId = (int)($row[0] ?? 0);
            $quantidade = filter_var($row[2] ?? null, FILTER_VALIDATE_INT);
            if ($estoqueId === 0 && trim((string)($row[2] ?? '')) === '') {
                continue;
            }
            if (!$estoqueId || !isset($estoqueValido[$estoqueId]) || $quantidade === false || $quantidade < 1) {
                http_response_code(422);
                exit('Revise os itens e quantidades selecionados na seção 6.');
            }
            $item = $estoqueValido[$estoqueId];
            $label = $item['nome'] . (!empty($item['tamanho']) ? ' · ' . $item['tamanho'] : '') . (!empty($item['codigo_ca']) ? ' · CA ' . $item['codigo_ca'] : '');
            $spec = trim(($item['descricao'] ?? '') . (!empty($item['local_setor']) ? ' · ' . $item['local_setor'] : ''));
            $rows[] = [$label, $spec, (string)$quantidade, (string)($item['unidade_medida'] ?? 'UN'), (string)(int)$item['quantidade'], (string)$estoqueId];
        }
        if ($emEdicao && $key === 'materiais') {
            foreach ((array)($dadosAtuais[$key] ?? []) as $oldRow) {
                if (is_array($oldRow) && (empty($oldRow[5]) || !isset($estoqueValido[(int)$oldRow[5]]))) {
                    $rows[] = $oldRow;
                }
            }
        }
        $dados[$key] = $rows;
    } elseif ($fieldType === 'table') {
        $rows = [];
        foreach (array_slice(is_array($value) ? $value : [], 0, 30) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $clean = [];
            foreach (array_slice($row, 0, 8) as $cell) {
                $clean[] = mb_substr(trim(strip_tags((string)$cell)), 0, 1000, 'UTF-8');
            }
            if (array_filter($clean, static fn($cell) => $cell !== '')) {
                $rows[] = $clean;
            }
        }
        $dados[$key] = $rows;
    } elseif (is_scalar($value)) {
        $dados[$key] = mb_substr(trim(strip_tags((string)$value)), 0, 5000, 'UTF-8');
    } else {
        $dados[$key] = '';
    }
}

foreach ($checks as $key => $allowed) {
    $values = is_array($entrada[$key] ?? null) ? $entrada[$key] : [];
    $dados[$key] = array_values(array_intersect($allowed, array_map('strval', $values)));
}
if (count($dados['requer_moc'] ?? []) > 1) {
    http_response_code(422);
    exit('Selecione somente uma opção para “Requer abertura de MOC?”.');
}

$dados['area_solicitante'] = $solicitante['setor'];
$responsaveis = [];
$responsaveisEntrada = is_array($_POST['responsaveis'] ?? null) ? $_POST['responsaveis'] : [];
$roles = $tipo === 'moc' ? [
    'responsavel_execucao' => 'Responsável pela execução',
    'apoio_engenharia' => 'Apoio técnico (Engenharia)',
    'apoio_sesmt' => 'SESMT / Segurança',
    'responsavel_monitoramento' => 'Responsável pelo monitoramento',
    'validador' => 'Validador do corpo técnico',
] : [];
foreach ($roles as $key => $label) {
    $id = filter_var($responsaveisEntrada[$key] ?? null, FILTER_VALIDATE_INT);
    if (!$id || !isset($funcionariosValidos[$id])) {
        $oldResponsible = $dadosAtuais['responsaveis'][$key] ?? null;
        if (!$emEdicao || !is_array($oldResponsible) || (int)($oldResponsible['id'] ?? 0) !== (int)$id) {
            http_response_code(422);
            exit('Selecione um funcionário ativo para: ' . formulariosEscape($label));
        }
        $responsaveis[$key] = $oldResponsible;
    } else {
        $person = $funcionariosValidos[$id];
        $responsaveis[$key] = ['id' => $id, 'nome' => $person['nome_completo'], 'matricula' => $person['matricula'], 'setor' => $person['setor']];
    }
}

$status = 'pendente_assinatura';
$mocRelacionado = null;
if ($tipo === 'falha') {
    $requerMoc = in_array('Sim', $dados['requer_moc'] ?? [], true);
    if ($requerMoc) {
        $mocId = $emEdicao ? filter_var($_POST['moc_relacionado_id'] ?? null, FILTER_VALIDATE_INT) : 0;
        $mocId = $mocId === false ? 0 : (int)$mocId;
        if ($mocId > 0) {
            $stmt = $conn->prepare("SELECT id,codigo,criado_por,status FROM formularios_registros WHERE id=? AND tipo='moc' LIMIT 1");
            $stmt->bind_param('i', $mocId);
            $stmt->execute();
            $mocRelacionado = $stmt->get_result()->fetch_assoc();
            if (!$mocRelacionado || ($mocRelacionado['status'] === 'cancelado' && (int)($dadosAtuais['moc_relacionado_id'] ?? 0) !== $mocId)) {
                http_response_code(422);
                exit('Selecione um MOC existente e não cancelado.');
            }
            $mocResponsavel = formulariosUsuarioAtual($conn, (int)$mocRelacionado['criado_por']);
            if (!$mocResponsavel) {
                http_response_code(422);
                exit('O criador do MOC selecionado não está disponível.');
            }
            $responsaveis['responsavel_retomada'] = [
                'id' => (int)$mocResponsavel['id'],
                'nome' => $mocResponsavel['nome_completo'],
                'matricula' => $mocResponsavel['matricula'],
                'setor' => $mocResponsavel['setor'],
            ];
            $dados['moc_relacionado_id'] = (int)$mocRelacionado['id'];
            $dados['numero_moc'] = (string)$mocRelacionado['codigo'];
        } else {
            $status = 'aguardando_moc';
            unset($responsaveis['responsavel_retomada']);
            unset($dados['moc_relacionado_id']);
            $dados['numero_moc'] = (string)($dadosAtuais['numero_moc'] ?? '');
        }
    } else {
        $responsaveis['responsavel_retomada'] = [
            'id' => (int)$criadorInfo['id'],
            'nome' => $criadorInfo['nome_completo'],
            'matricula' => $criadorInfo['matricula'],
            'setor' => $criadorInfo['setor'],
        ];
        unset($dados['moc_relacionado_id']);
        if (!$emEdicao || in_array('Sim', $dadosAtuais['requer_moc'] ?? [], true)) {
            $dados['numero_moc'] = '';
        }
    }
}
$dados['responsaveis'] = $responsaveis;
$dadosJson = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$criadorDocumento = (int)($registroAtual['criado_por'] ?? $criador);

$papeis = [];
if ($tipo === 'moc') {
    $papeis = [
        ['Solicitante / Gestor da área', $criadorDocumento],
        ['Responsável pela execução', (int)$responsaveis['responsavel_execucao']['id']],
        ['Apoio técnico (Engenharia)', (int)$responsaveis['apoio_engenharia']['id']],
        ['SESMT / Segurança', (int)$responsaveis['apoio_sesmt']['id']],
        ['Responsável pelo monitoramento', (int)$responsaveis['responsavel_monitoramento']['id']],
        ['Validador do corpo técnico', (int)$responsaveis['validador']['id']],
    ];
} elseif ($status !== 'aguardando_moc') {
    $papeis = [
        ['Identificado por', $criadorDocumento],
        ['Responsável pela retomada', (int)$responsaveis['responsavel_retomada']['id']],
    ];
}

$uploads = [];
try {
    if ($tipo === 'falha') {
        $quantidadeAtual = $emEdicao ? count(formulariosAnexos($conn, $formularioId)) : 0;
        $uploads = formulariosArmazenarUploads($_FILES['anexos'] ?? ['name' => []], $quantidadeAtual);
    } else {
        $uploadErrors = $_FILES['anexos']['error'] ?? [];
        if (is_array($uploadErrors) && array_filter($uploadErrors, static fn($error) => (int)$error !== UPLOAD_ERR_NO_FILE)) {
            http_response_code(422);
            exit('Anexos são permitidos somente em análises de falha.');
        }
    }
} catch (RuntimeException $e) {
    http_response_code(422);
    exit(formulariosEscape($e->getMessage()));
}

$statusPrecisaAguardarMoc = $emEdicao && $tipo === 'falha' && $status === 'aguardando_moc' && $registroAtual['status'] !== 'aguardando_moc';
if ($emEdicao && !$uploads && $titulo === (string)$registroAtual['titulo'] && $dadosJson === (string)$registroAtual['dados_json'] && !$statusPrecisaAguardarMoc) {
    header('Location: documento.php?id=' . $formularioId . '&sem_alteracao=1');
    exit;
}

$conn->begin_transaction();
try {
    if ($emEdicao) {
        $lock = $conn->prepare('SELECT id,tipo,codigo,titulo,status,dados_json,criado_por FROM formularios_registros WHERE id=? FOR UPDATE');
        $lock->bind_param('i', $formularioId);
        $lock->execute();
        $registroAtual = $lock->get_result()->fetch_assoc();
        if (!$registroAtual || $registroAtual['tipo'] !== $tipo || !formulariosPodeEditar($conn, $formularioId, $criador)) {
            throw new DomainException('Este documento não está mais disponível para edição por seu usuário.');
        }
        if ((string)$registroAtual['dados_json'] !== $dadosJsonOriginal) {
            throw new LogicException('O documento foi alterado por outro usuário. Reabra-o e reaplique sua edição.');
        }
        if ($uploads) {
            $count = $conn->prepare('SELECT COUNT(*) AS quantidade FROM formularios_anexos WHERE formulario_id=?');
            $count->bind_param('i', $formularioId);
            $count->execute();
            $anexosAtuais = (int)$count->get_result()->fetch_assoc()['quantidade'];
            if ($anexosAtuais + count($uploads) > 5) {
                throw new OverflowException('O limite total é de 5 anexos por análise.');
            }
        }
        $statusPrecisaAguardarMoc = $tipo === 'falha' && $status === 'aguardando_moc' && $registroAtual['status'] !== 'aguardando_moc';
        if ($uploads || $titulo !== (string)$registroAtual['titulo'] || $dadosJson !== (string)$registroAtual['dados_json'] || $statusPrecisaAguardarMoc) {
            formulariosArquivarVersao($conn, $formularioId, $criador, $motivoEdicao);
            $update = $conn->prepare('UPDATE formularios_registros SET titulo=?,dados_json=?,status=? WHERE id=?');
            $update->bind_param('sssi', $titulo, $dadosJson, $status, $formularioId);
            $update->execute();
            $deleteSignatures = $conn->prepare('DELETE FROM formularios_assinaturas WHERE formulario_id=?');
            $deleteSignatures->bind_param('i', $formularioId);
            $deleteSignatures->execute();
            $codigo = (string)$registroAtual['codigo'];
            $mocAnteriorId = (int)($dadosAtuais['moc_relacionado_id'] ?? 0);
            $mocNovoId = (int)($dados['moc_relacionado_id'] ?? 0);
            $logAction = $tipo === 'falha' && $mocAnteriorId !== $mocNovoId
                ? ($mocNovoId > 0 ? 'Vínculo de MOC em análise de falha' : 'Desvínculo de MOC em análise de falha')
                : ($status === 'aguardando_moc' && ($registroAtual['status'] ?? '') !== 'aguardando_moc'
                    ? 'Formulário aguardando vínculo de MOC'
                    : 'Edição de formulário');
            $logDetails = $codigo . ($mocNovoId > 0 ? ' · MOC ' . (string)($dados['numero_moc'] ?? '') : '') . ' · motivo: ' . $motivoEdicao;
            registrarLog($conn, $logAction, 'formularios_registros', $logDetails);
        } else {
            $codigo = (string)$registroAtual['codigo'];
        }
        if ($uploads) {
            formulariosGravarUploads($conn, $formularioId, $criador, $uploads);
        }
        if ($uploads || $titulo !== (string)$registroAtual['titulo'] || $dadosJson !== (string)$registroAtual['dados_json'] || $statusPrecisaAguardarMoc) {
            $sig = $conn->prepare('INSERT INTO formularios_assinaturas(formulario_id,papel,usuario_id) VALUES(?,?,?)');
            foreach ($papeis as [$papel, $uid]) {
                $sig->bind_param('isi', $formularioId, $papel, $uid);
                $sig->execute();
            }
        }
    } else {
        $codigo = formulariosProximoCodigo($conn, $tipo);
        $ins = $conn->prepare('INSERT INTO formularios_registros(tipo,codigo,titulo,status,dados_json,criado_por) VALUES(?,?,?,?,?,?)');
        $ins->bind_param('sssssi', $tipo, $codigo, $titulo, $status, $dadosJson, $criador);
        $ins->execute();
        $formularioId = (int)$conn->insert_id;
        registrarLog($conn, 'Criação de formulário', 'formularios_registros', $codigo);
        if ($uploads) {
            formulariosGravarUploads($conn, $formularioId, $criador, $uploads);
        }
        $sig = $conn->prepare('INSERT INTO formularios_assinaturas(formulario_id,papel,usuario_id) VALUES(?,?,?)');
        foreach ($papeis as [$papel, $uid]) {
            $sig->bind_param('isi', $formularioId, $papel, $uid);
            $sig->execute();
        }
    }
    $conn->commit();
    header('Location: documento.php?id=' . $formularioId . '&salvo=1');
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    formulariosRemoverUploads($uploads);
    error_log('Falha ao salvar formulário: ' . $e->getMessage());
    $statusErro = $e instanceof DomainException ? 403 : ($e instanceof LogicException ? 409 : ($e instanceof OverflowException ? 422 : 500));
    http_response_code($statusErro);
    exit(in_array($statusErro, [403, 409, 422], true) ? formulariosEscape($e->getMessage()) : 'Não foi possível salvar o documento. Tente novamente.');
}
