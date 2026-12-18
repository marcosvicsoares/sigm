<?php

/** Regras compartilhadas do módulo de formulários corporativos. */

function formulariosGarantirTabelas(mysqli $conn): void
{
    $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS formularios_registros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(30) NOT NULL,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    titulo VARCHAR(255) NOT NULL,
    status ENUM('rascunho','aguardando_moc','pendente_assinatura','concluido','cancelado') NOT NULL DEFAULT 'pendente_assinatura',
    dados_json LONGTEXT NOT NULL,
    criado_por INT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_form_tipo_status (tipo, status),
    INDEX idx_form_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
    if (!$conn->query($sql)) {
        throw new RuntimeException('Não foi possível preparar os formulários: ' . $conn->error);
    }

    $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS formularios_assinaturas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    formulario_id INT NOT NULL,
    papel VARCHAR(80) NOT NULL,
    usuario_id INT NOT NULL,
    status ENUM('pendente','assinado') NOT NULL DEFAULT 'pendente',
    solicitado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assinado_em DATETIME NULL,
    ip_assinatura VARCHAR(45) NULL,
    hash_assinatura CHAR(64) NULL,
    assinatura_imagem LONGTEXT NULL,
    UNIQUE KEY uq_form_assinatura (formulario_id, papel, usuario_id),
    INDEX idx_assinatura_usuario (usuario_id, status),
    CONSTRAINT fk_form_assinatura_registro FOREIGN KEY (formulario_id) REFERENCES formularios_registros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
    if (!$conn->query($sql)) {
        throw new RuntimeException('Não foi possível preparar as assinaturas: ' . $conn->error);
    }
    $column = $conn->query("SHOW COLUMNS FROM formularios_assinaturas LIKE 'assinatura_imagem'");
    if ($column && $column->num_rows === 0 && !$conn->query('ALTER TABLE formularios_assinaturas ADD COLUMN assinatura_imagem LONGTEXT NULL AFTER hash_assinatura')) {
        throw new RuntimeException('Não foi possível preparar a imagem da assinatura: ' . $conn->error);
    }
    $sql = "CREATE TABLE IF NOT EXISTS formularios_sequencias (
        tipo VARCHAR(30) NOT NULL,
        ano SMALLINT UNSIGNED NOT NULL,
        ultimo_numero INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (tipo, ano)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    if (!$conn->query($sql)) {
        throw new RuntimeException('Não foi possível preparar a numeração dos documentos: ' . $conn->error);
    }

    $statusColumn = $conn->query("SHOW COLUMNS FROM formularios_registros LIKE 'status'");
    if (!$statusColumn || $statusColumn->num_rows !== 1) {
        throw new RuntimeException('Não foi possível verificar o status dos formulários: ' . $conn->error);
    }
    $statusDefinition = (string)($statusColumn->fetch_assoc()['Type'] ?? '');
    if (strpos($statusDefinition, 'aguardando_moc') === false) {
        $sql = "ALTER TABLE formularios_registros MODIFY status ENUM('rascunho','aguardando_moc','pendente_assinatura','concluido','cancelado') NOT NULL DEFAULT 'pendente_assinatura'";
        if (!$conn->query($sql)) {
            throw new RuntimeException('Não foi possível preparar o status de vínculo do MOC: ' . $conn->error);
        }
    }

    $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS formularios_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    formulario_id INT NOT NULL,
    versao INT UNSIGNED NOT NULL,
    usuario_id INT NOT NULL,
    motivo VARCHAR(500) NOT NULL,
    snapshot_json LONGTEXT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_form_historico_versao (formulario_id, versao),
    CONSTRAINT fk_form_historico_registro FOREIGN KEY (formulario_id) REFERENCES formularios_registros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
    if (!$conn->query($sql)) {
        throw new RuntimeException('Não foi possível preparar o histórico dos formulários: ' . $conn->error);
    }

    $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS formularios_anexos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    formulario_id INT NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    nome_armazenado VARCHAR(80) NOT NULL UNIQUE,
    mime_type VARCHAR(100) NOT NULL,
    tamanho_bytes BIGINT UNSIGNED NOT NULL,
    enviado_por INT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_form_anexo (formulario_id),
    CONSTRAINT fk_form_anexo_registro FOREIGN KEY (formulario_id) REFERENCES formularios_registros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
    if (!$conn->query($sql)) {
        throw new RuntimeException('Não foi possível preparar os anexos dos formulários: ' . $conn->error);
    }
}

function formulariosPodeEditar(mysqli $conn, int $formularioId, int $usuarioId): bool
{
    $stmt = $conn->prepare(
        'SELECT 1 FROM formularios_registros r WHERE r.id=? AND (r.criado_por=? OR EXISTS (SELECT 1 FROM formularios_assinaturas a WHERE a.formulario_id=r.id AND a.usuario_id=?)) LIMIT 1'
    );
    $stmt->bind_param('iii', $formularioId, $usuarioId, $usuarioId);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function formulariosAnexos(mysqli $conn, int $formularioId): array
{
    $stmt = $conn->prepare('SELECT a.*,u.nome_completo AS enviado_por_nome FROM formularios_anexos a LEFT JOIN usuarios u ON u.id=a.enviado_por WHERE a.formulario_id=? ORDER BY a.id');
    $stmt->bind_param('i', $formularioId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function formulariosSnapshot(mysqli $conn, int $formularioId): array
{
    $stmt = $conn->prepare('SELECT r.*,u.nome_completo AS solicitante_nome,u.matricula AS solicitante_matricula,u.funcao AS solicitante_funcao,u.setor AS solicitante_setor FROM formularios_registros r LEFT JOIN usuarios u ON u.id=r.criado_por WHERE r.id=? FOR UPDATE');
    $stmt->bind_param('i', $formularioId);
    $stmt->execute();
    $documento = $stmt->get_result()->fetch_assoc();
    if (!$documento) {
        throw new RuntimeException('Documento não encontrado para arquivamento.');
    }

    $stmt = $conn->prepare('SELECT a.*,u.nome_completo,u.matricula FROM formularios_assinaturas a LEFT JOIN usuarios u ON u.id=a.usuario_id WHERE a.formulario_id=? ORDER BY a.id');
    $stmt->bind_param('i', $formularioId);
    $stmt->execute();
    $assinaturas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    return [
        'documento' => $documento,
        'assinaturas' => $assinaturas,
        'anexos' => formulariosAnexos($conn, $formularioId),
    ];
}

function formulariosArquivarVersao(mysqli $conn, int $formularioId, int $usuarioId, string $motivo): int
{
    $snapshot = formulariosSnapshot($conn, $formularioId);
    $stmt = $conn->prepare('SELECT COALESCE(MAX(versao),0)+1 AS proxima FROM formularios_historico WHERE formulario_id=?');
    $stmt->bind_param('i', $formularioId);
    $stmt->execute();
    $versao = (int)$stmt->get_result()->fetch_assoc()['proxima'];
    $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $stmt = $conn->prepare('INSERT INTO formularios_historico(formulario_id,versao,usuario_id,motivo,snapshot_json) VALUES(?,?,?,?,?)');
    $stmt->bind_param('iiiss', $formularioId, $versao, $usuarioId, $motivo, $json);
    $stmt->execute();
    return $versao;
}

function formulariosHistorico(mysqli $conn, int $formularioId): array
{
    $stmt = $conn->prepare('SELECT h.versao,h.usuario_id,h.motivo,h.criado_em,u.nome_completo AS editor_nome FROM formularios_historico h LEFT JOIN usuarios u ON u.id=h.usuario_id WHERE h.formulario_id=? ORDER BY h.versao DESC');
    $stmt->bind_param('i', $formularioId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function formulariosArmazenarUploads(array $files, int $quantidadeAtual): array
{
    $nomes = $files['name'] ?? [];
    if (!is_array($nomes)) {
        throw new RuntimeException('Formato de anexos inválido.');
    }
    if (!$nomes) {
        return [];
    }
    foreach (['tmp_name', 'error', 'size'] as $field) {
        if (!isset($files[$field]) || !is_array($files[$field])) {
            throw new RuntimeException('Os dados recebidos para os anexos estão incompletos.');
        }
    }

    $aceitos = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        'pdf' => 'application/pdf',
    ];
    $selecionados = [];
    foreach ($nomes as $indice => $nome) {
        $erro = (int)($files['error'][$indice] ?? UPLOAD_ERR_NO_FILE);
        if ($erro === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($erro !== UPLOAD_ERR_OK) {
            $mensagens = [
                UPLOAD_ERR_INI_SIZE => 'O anexo excede o limite de upload configurado no servidor.',
                UPLOAD_ERR_FORM_SIZE => 'O anexo excede o limite permitido pelo formulário.',
                UPLOAD_ERR_PARTIAL => 'O envio do anexo foi interrompido. Tente novamente.',
                UPLOAD_ERR_NO_TMP_DIR => 'A pasta temporária de upload não está disponível.',
                UPLOAD_ERR_CANT_WRITE => 'Não foi possível gravar o anexo enviado.',
                UPLOAD_ERR_EXTENSION => 'O servidor interrompeu o envio do anexo.',
            ];
            throw new RuntimeException($mensagens[$erro] ?? 'Falha ao receber um dos anexos.');
        }

        $tmp = (string)($files['tmp_name'][$indice] ?? '');
        $tamanho = (int)($files['size'][$indice] ?? 0);
        $nomeOriginal = basename(str_replace('\\', '/', (string)$nome));
        $extensao = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
        if ($tmp === '' || !is_uploaded_file($tmp) || $tamanho < 1 || $tamanho > 50 * 1024 * 1024) {
            throw new RuntimeException('Cada anexo deve ter conteúdo e tamanho máximo de 50 MB.');
        }
        if (!isset($aceitos[$extensao])) {
            throw new RuntimeException('São aceitos somente imagens JPG, PNG, GIF ou WebP, vídeos MP4, WebM ou MOV e arquivos PDF.');
        }
        if (!class_exists('finfo')) {
            throw new RuntimeException('A validação de anexos não está disponível no servidor.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if ($mime !== $aceitos[$extensao]) {
            throw new RuntimeException('O tipo real do arquivo não corresponde à extensão informada.');
        }
        $selecionados[] = [
            'tmp' => $tmp,
            'nome' => mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $nomeOriginal) ?: 'anexo.' . $extensao, 0, 255, 'UTF-8'),
            'ext' => $extensao,
            'mime' => $mime,
            'tamanho' => $tamanho,
        ];
    }

    if ($quantidadeAtual + count($selecionados) > 5) {
        throw new RuntimeException('Cada análise de falha pode ter no máximo 5 anexos.');
    }

    $diretorio = dirname(__DIR__) . '/formularios/uploads';
    if (!is_dir($diretorio) && !mkdir($diretorio, 0750, true) && !is_dir($diretorio)) {
        throw new RuntimeException('Não foi possível preparar o armazenamento dos anexos.');
    }

    $armazenados = [];
    try {
        foreach ($selecionados as $arquivo) {
            $nomeArmazenado = bin2hex(random_bytes(24)) . '.' . $arquivo['ext'];
            $destino = $diretorio . '/' . $nomeArmazenado;
            if (!move_uploaded_file($arquivo['tmp'], $destino)) {
                throw new RuntimeException('Não foi possível armazenar um dos anexos.');
            }
            $armazenados[] = $arquivo + ['nome_armazenado' => $nomeArmazenado, 'caminho' => $destino];
        }
    } catch (Throwable $e) {
        formulariosRemoverUploads($armazenados);
        throw $e;
    }
    return $armazenados;
}

function formulariosRemoverUploads(array $uploads): void
{
    foreach ($uploads as $upload) {
        $path = (string)($upload['caminho'] ?? '');
        if ($path !== '' && is_file($path)) {
            if (!unlink($path)) {
                error_log('Não foi possível remover um anexo enviado durante uma operação revertida: ' . $path);
            }
        }
    }
}

function formulariosGravarUploads(mysqli $conn, int $formularioId, int $usuarioId, array $uploads): void
{
    $stmt = $conn->prepare('INSERT INTO formularios_anexos(formulario_id,nome_original,nome_armazenado,mime_type,tamanho_bytes,enviado_por) VALUES(?,?,?,?,?,?)');
    foreach ($uploads as $upload) {
        $nome = $upload['nome'];
        $armazenado = $upload['nome_armazenado'];
        $mime = $upload['mime'];
        $tamanho = (int)$upload['tamanho'];
        $stmt->bind_param('isssii', $formularioId, $nome, $armazenado, $mime, $tamanho, $usuarioId);
        $stmt->execute();
    }
}

function formulariosFuncionariosAtivos(mysqli $conn): array
{
    $result = $conn->query("SELECT id, matricula, nome_completo, funcao, setor FROM usuarios WHERE COALESCE(status_conta, 'Ativo') = 'Ativo' AND (visibilidade IS NULL OR visibilidade <> 'fantasma') ORDER BY nome_completo");
    if (!$result) {
        throw new RuntimeException('Não foi possível consultar os funcionários: ' . $conn->error);
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}

function formulariosItensEstoque(mysqli $conn): array
{
    require_once __DIR__ . '/almoxarifado_busca.php';
    $items=[];
    foreach (almoxarifadoBuscarVariacoes($conn) as $row) {
        $items[(int)$row['estoque_id']] = $row;
    }
    return $items;
}

function formulariosUsuarioAtual(mysqli $conn, int $id): array
{
    $stmt = $conn->prepare('SELECT id, matricula, nome_completo, funcao, setor FROM usuarios WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: [];
}

function formulariosNomeTipo(string $tipo): string
{
    return $tipo === 'moc' ? 'MOC — Management of Change' : 'Análise de Falha';
}

function formulariosEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formulariosResumo(mysqli $conn): array
{
    $res = $conn->query("SELECT tipo, status, COUNT(*) total FROM formularios_registros GROUP BY tipo, status");
    $dados = ['total' => 0, 'pendentes' => 0, 'aguardando_moc' => 0, 'concluidos' => 0, 'moc' => 0, 'falha' => 0, 'por_mes' => ['moc'=>[], 'falha'=>[]]];
    while ($row = $res->fetch_assoc()) {
        $n = (int)$row['total'];
        $dados['total'] += $n;
        $dados['pendentes'] += $row['status'] === 'pendente_assinatura' ? $n : 0;
        $dados['aguardando_moc'] += $row['status'] === 'aguardando_moc' ? $n : 0;
        $dados['concluidos'] += $row['status'] === 'concluido' ? $n : 0;
        $dados[$row['tipo'] === 'moc' ? 'moc' : 'falha'] += $n;
    }
    $res = $conn->query("SELECT tipo,DATE_FORMAT(criado_em, '%Y-%m') mes,COUNT(*) total FROM formularios_registros WHERE criado_em >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY tipo,mes ORDER BY mes");
    while ($row = $res->fetch_assoc()) $dados['por_mes'][$row['tipo']][$row['mes']] = (int)$row['total'];
    return $dados;
}

/** Chamada dentro da transação que cria o documento; o lock por tipo/ano evita duplicidade concorrente. */
function formulariosProximoCodigo(mysqli $conn, string $tipo): string
{
    $tipo = $tipo === 'moc' ? 'moc' : 'falha';
    $prefixo = $tipo === 'moc' ? 'MOC' : 'AF';
    $ano = (int)date('Y');
    $ins=$conn->prepare('INSERT IGNORE INTO formularios_sequencias(tipo,ano,ultimo_numero) VALUES(?,?,0)');
    $ins->bind_param('si',$tipo,$ano);$ins->execute();
    $lock=$conn->prepare('SELECT ultimo_numero FROM formularios_sequencias WHERE tipo=? AND ano=? FOR UPDATE');
    $lock->bind_param('si',$tipo,$ano);$lock->execute();$seq=(int)($lock->get_result()->fetch_assoc()['ultimo_numero']??0);
    $like=$prefixo.'-'.$ano.'-%';
    $max=$conn->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo,'-',-1) AS UNSIGNED)),0) AS max_numero FROM formularios_registros WHERE tipo=? AND codigo LIKE ?");
    $max->bind_param('ss',$tipo,$like);$max->execute();$existente=(int)($max->get_result()->fetch_assoc()['max_numero']??0);
    $numero=max($seq,$existente)+1;
    $upd=$conn->prepare('UPDATE formularios_sequencias SET ultimo_numero=? WHERE tipo=? AND ano=?');
    $upd->bind_param('isi',$numero,$tipo,$ano);$upd->execute();
    return $prefixo.'-'.$ano.'-'.str_pad((string)$numero,5,'0',STR_PAD_LEFT);
}

/** Campos e seções espelhados nos modelos oficiais DOCX da Operação TCM. */
function formulariosModelo(string $tipo): array
{
    $moc = [
        ['1', 'Identificação da mudança', [
            ['equipamento_local', 'Equipamento / local'],
        ]],
        ['2', 'Tipo e origem da mudança', [
            ['tipo_mudanca', 'Tipo de mudança', 'checks', ['Permanente', 'Temporária', 'Emergencial']],
            ['acionadores', 'O que aciona o MOC', 'checks', ['Mudança de procedimento operacional', 'Novo método de trabalho', 'Alteração mecânica nos componentes da planta', 'Novo equipamento ou máquina vinculados ao TCM', 'Mudança no layout de bicos de pato', 'Outro']],
            ['outro_acionador', 'Outro acionador (descrever)'],
        ]],
        ['3', 'Descrição da mudança', [
            ['qual_mudanca', 'Qual será a mudança?'],
            ['situacao_atual', 'Situação atual'],
            ['situacao_proposta', 'Situação proposta'],
        ]],
        ['4', 'Objetivo e justificativa', [
            ['objetivo_mudanca', 'Objetivo da mudança'],
            ['motivo_mudanca', 'Motivo / problema que originou a necessidade'],
        ]],
        ['5', 'Melhoria esperada no processo', [
            ['indicadores', 'Indicadores de melhoria', 'table', ['Indicador / parâmetro', 'Situação atual', 'Meta após mudança', 'Como será medido']],
            ['melhoria_processo', 'Qual será a melhoria no processo?'],
            ['impacto_contratante', 'Impacto nos padrões da contratante', 'checks', ['Nenhum', 'Melhora', 'Pode afetar']],
        ]],
        ['6', 'Materiais e recursos necessários', [
            ['materiais', 'Materiais e itens do estoque', 'stock_table', ['Item / variação', 'Especificação', 'Qtd. solicitada', 'Un.', 'Saldo atual']],
            ['mao_obra', 'Mão de obra direta / equipe', 'employees'],
            ['mao_obra_indireta', 'Mão de obra indireta', 'employees'],
            ['equipamentos_ferramentas', 'Equipamentos / ferramentas'],
            ['custo_estimado', 'Custo estimado (R$)', 'number'],
            ['fornecedor_origem', 'Fornecedor / origem'],
        ]],
        ['7', 'Prazo e cronograma', [
            ['inicio_previsto', 'Início previsto', 'date'],
            ['termino_previsto', 'Término previsto', 'date'],
            ['duracao_estimada', 'Duração estimada'],
            ['tempo_parada', 'Tempo de parada do TCM'],
            ['requer_parada', 'Requer parada do equipamento?', 'checks', ['Sim', 'Não']],
            ['retorno_condicoes', 'Se temporária: retornou às condições originais?'],
            ['execucao_emergencial', 'Se emergencial: data da execução', 'date'],
			['execucao_hora_emergencial', 'Se emergencial: hora da execução', 'time'],
			['formalizacao_limite', 'Formalização data', 'date'],
			['formalizacao_hora_limite', 'Formalização hora', 'time'],
        ]],
        ['8', 'Responsáveis', []],
        ['9', 'Validação do corpo técnico', [
            ['parecer_tecnico', 'Parecer técnico', 'checks', ['Viável e necessária', 'Viável com ressalvas', 'Não viável']],
            ['observacoes_condicoes', 'Observações / condições'],
        ]],
        ['10', 'Análise de riscos ocupacionais (SESMT)', [
            ['perigos_ocupacionais', 'Novos perigos identificados'],
            ['riscos_ocupacionais', 'Riscos avaliados / impacto nos existentes'],
            ['controles_ocupacionais', 'Controles definidos'],
            ['apr_anexada', 'APR / planilha de avaliação', 'checks', ['Anexada']],
            ['revisao_pgr', 'Revisão do PGR / inventário de riscos', 'checks', ['Necessária', 'Não necessária']],
        ]],
        ['11', 'Análise de riscos operacionais', [
            ['perigos_operacionais', 'Novos perigos identificados'],
            ['riscos_operacionais', 'Riscos avaliados / impacto nos existentes'],
            ['controles_operacionais', 'Controles definidos'],
        ]],
        ['12', 'Treinamento e documentação', [
            ['treinamento_necessario', 'Treinamento necessário?', 'checks', ['Sim', 'Não']],
            ['data_treinamento', 'Data prevista do treinamento', 'date'],
            ['publico_treinamento', 'Público / equipe a treinar'],
            ['responsavel_treinamento', 'Responsável pelo treinamento', 'employee'],
            ['procedimentos_atualizar', 'Procedimentos a atualizar'],
            ['documentos_seguranca', 'Documentos de segurança a atualizar'],
        ]],
        ['13', 'Implementação e monitoramento', [
            ['data_implementacao', 'Data de implementação', 'date'],
            ['implementado_por', 'Implementado por', 'employee'],
            ['resultados_observados', 'Resultados observados em relação à meta (performance da planta)'],
            ['eficacia_mudanca', 'Eficácia da mudança', 'checks', ['Eficaz', 'Parcialmente eficaz', 'Ineficaz (reavaliar)']],
            ['monitorado_por', 'Monitorado por', 'employee'],
            ['data_encerramento', 'Data de encerramento', 'date'],
        ]],
        ['14', 'Registros obrigatórios', [
            ['registros_obrigatorios', 'Registros conferidos', 'checks', ['Formulário MOC preenchido', 'Análise de risco da mudança (APR ou planilha)', 'Evidência de treinamento (se necessário)', 'Validação pelo corpo técnico', 'Aprovação formal do gestor e do SESMT']],
        ]],
        ['15', 'Anexos', [
            ['anexo_1', 'Anexo 1'],
            ['anexo_2', 'Anexo 2'],
            ['anexo_3', 'Anexo 3'],
        ]],
    ];
    $falha = [
        ['1', 'Identificação da ocorrência', [
            ['data_ocorrencia', 'Data da ocorrência', 'date'],
			['hora_ocorrencia', 'Hora da ocorrência', 'time'],
			['data_identificacao', 'Data da identificação', 'date'],
			['hora_identificacao', 'Hora da identificação', 'time'],
            ['equipamento_local', 'Equipamento / local'],
            ['procedimento', 'Procedimento envolvido (código / nome)'],
            ['turno_equipe', 'Turno / equipe'],
        ]],
        ['2', 'Classificação', [
            ['tipo_falha', 'Tipo de falha', 'checks', ['Procedimento não seguido', 'Procedimento inadequado ou incompleto', 'Procedimento inexistente', 'Falha de equipamento / componente', 'Falha de comunicação / passagem de turno', 'Falta de treinamento', 'Outro']],
            ['outro_tipo_falha', 'Outro tipo de falha (descrever)'],
            ['areas_impactadas', 'Áreas impactadas', 'checks', ['Qualidade / performance', 'Segurança', 'Produção / parada', 'Padrões da contratante', 'Meio ambiente']],
            ['gravidade', 'Gravidade', 'checks', ['Baixa', 'Média', 'Alta', 'Crítica']],
        ]],
        ['3', 'O que houve', [
            ['descricao_fato', 'Descrição do fato'],
            ['sequencia_eventos', 'Sequência dos eventos', 'table', ['Hora', 'Sequência dos eventos']],
            ['acao_imediata', 'Ação imediata / contenção realizada'],
        ]],
        ['4', 'Consequências e impactos', [
            ['consequencias', 'Consequências para processo, equipamento, segurança ou padrões da contratante'],
            ['tempo_parada', 'Tempo de parada'],
            ['perda_producao', 'Perda de produção / qualidade'],
            ['custo_estimado', 'Custo estimado (R$)', 'number'],
            ['lesao_dano', 'Houve lesão ou dano a pessoas?', 'checks', ['Sim', 'Não']],
        ]],
        ['5', 'Análise de causa raiz', [
            ['porque_1', '1º Por que ocorreu?'],
            ['porque_2', '2º Por quê?'],
            ['porque_3', '3º Por quê?'],
            ['porque_4', '4º Por quê?'],
            ['porque_5', '5º Por quê?'],
            ['causa_raiz', 'Causa raiz identificada'],
            ['fatores_contribuintes', 'Fatores contribuintes', 'checks', ['Método', 'Máquina', 'Mão de obra', 'Material', 'Medição', 'Meio ambiente']],
        ]],
        ['6', 'Tratativa e plano de ação', [
            ['plano_acao', 'Plano de ação', 'table', ['Ação', 'Tipo', 'Responsável', 'Prazo', 'Status']],
            ['requer_moc', 'Requer abertura de MOC?', 'checks', ['Sim', 'Não']],
            ['numero_moc', 'Nº do MOC', 'moc_reference'],
            ['procedimento_revisar', 'Procedimento a revisar / criar'],
            ['treinamento_necessario', 'Treinamento necessário?', 'checks', ['Sim', 'Não']],
            ['licoes_aprendidas', 'Divulgação das lições aprendidas', 'checks', ['Realizada', 'Pendente']],
        ]],
        ['7', 'Verificação de eficácia', [
            ['data_verificacao', 'Data da verificação', 'date'],
            ['verificado_por', 'Verificado por'],
            ['resultado_eficacia', 'Resultado', 'checks', ['Eficaz', 'Parcialmente eficaz', 'Ineficaz (reabrir análise)']],
            ['recorrencia', 'Houve recorrência?', 'checks', ['Não', 'Sim']],
            ['evidencias_verificacao', 'Evidências da verificação'],
        ]],
        ['8', 'Anexos', [
            ['anexos_falha', 'Anexos incluídos', 'checks', ['Fotos e evidências da ocorrência', 'Registros SCADA / dados operacionais', 'Procedimento revisado ou criado', 'Registro de treinamento', 'MOC relacionado (se aplicável)', 'Outros']],
        ]],
    ];
    return $tipo === 'moc' ? $moc : $falha;
}

function formulariosLayoutInicio(string $titulo, string $subtitulo = ''): void
{
    echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . formulariosEscape($titulo) . ' | SIGM</title><link rel="icon" type="image/png" sizes="32x32" href="../img/Plusmineral.png"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"><link rel="stylesheet" href="../css/style.css"><style>';
    echo <<<'SIGMFORMCSS'
body{min-height:100vh;padding:0;background:var(--ink);color:var(--cloud);font-size:14px}
.module-topbar{position:sticky;top:0;z-index:100;min-height:60px;padding:0 2rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;background:var(--slate);border-bottom:1px solid rgba(200,169,110,.15)}
.module-brand{display:flex;align-items:center;gap:.75rem;min-width:0}
.module-brand strong{color:var(--ore);font:700 1.6rem/1 "Barlow Condensed",sans-serif;letter-spacing:.04em}
.module-brand span{padding-left:.75rem;border-left:1px solid rgba(200,169,110,.2);color:var(--mist);font:600 .78rem "Barlow Condensed",sans-serif;letter-spacing:.16em;text-transform:uppercase}
.module-nav{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.module-nav-link{display:inline-flex;align-items:center;gap:.4rem;padding:.45rem .8rem;border:1px solid rgba(255,255,255,.08);border-radius:4px;color:var(--mist);background:transparent;font:600 .76rem "Barlow Condensed",sans-serif;letter-spacing:.08em;text-decoration:none;text-transform:uppercase;transition:all .2s}
.module-nav-link:hover,.module-nav-link:focus-visible{color:var(--ore);border-color:var(--ore);outline:none}
.module-main{position:relative;z-index:1;max-width:1500px;margin:0 auto;padding:1.75rem 2rem 3rem}
.wrap{width:100%;max-width:none;margin:0 auto}.form-shell{width:100%}
.module-main .page-header{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin:0 0 1.5rem;padding:0 0 1.25rem;border-bottom:1px solid rgba(200,169,110,.18)}
.module-eyebrow{color:var(--ore);font:700 .68rem "Barlow Condensed",sans-serif;letter-spacing:.2em;text-transform:uppercase;margin-bottom:.35rem}
.module-main .page-title{font:700 2rem/1 "Barlow Condensed",sans-serif;letter-spacing:.01em;color:var(--white)}
.module-main .page-sub{font-size:.82rem;color:var(--mist);margin-top:.4rem}
.module-header-actions{display:flex;align-items:center;gap:.65rem;flex-wrap:wrap}
.status-pill{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:20px;background:rgba(61,171,106,.12);border:1px solid rgba(61,171,106,.25);font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#6FD4A0}
.module-main .btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-height:36px;padding:.5rem .85rem;border:1px solid transparent;border-radius:4px;font:600 .78rem "Barlow Condensed",sans-serif;letter-spacing:.07em;text-transform:uppercase;text-decoration:none;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
.module-main .btn-primary{background:var(--ore);color:var(--ink);border-color:var(--ore)}
.module-main .btn-primary:hover{background:var(--ore-dk);border-color:var(--ore-dk)}
.module-main .btn-secondary,.module-main .btn-ghost{background:var(--steel);color:var(--cloud);border-color:rgba(200,169,110,.18)}
.module-main .btn-secondary:hover,.module-main .btn-ghost:hover{color:var(--white);border-color:var(--ore);background:rgba(200,169,110,.08)}
.form-actions{display:flex;flex-wrap:wrap;gap:.65rem;align-items:center}
.module-main .card,.module-card{background:var(--slate);border:1px solid rgba(200,169,110,.12);border-radius:var(--radius-lg);overflow:hidden;margin-bottom:1.25rem;box-shadow:none}
.module-main .card-header,.module-card .card-header{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.85rem 1.25rem;border-bottom:1px solid rgba(200,169,110,.1);background:rgba(200,169,110,.025)}
.module-main .card-title{font:600 .75rem "Barlow Condensed",sans-serif;letter-spacing:.14em;text-transform:uppercase;color:var(--cloud)}
.module-main .card-header .form-actions{flex:1;justify-content:flex-end}
.module-main .card-header .form-actions .form-control{width:250px;max-width:100%}
.module-main .card-header .form-actions .form-select{width:auto;min-width:145px}
.module-main .card-body,.module-card .card-body{padding:1.25rem}
.module-main .form-control,.module-main .form-select{min-height:38px;width:100%;padding:9px 12px;border:1px solid rgba(200,169,110,.18);border-radius:var(--radius);background:var(--steel);color:var(--white);outline:none;font:400 .88rem "Barlow",sans-serif;transition:border-color .15s,background .15s}
.module-main textarea.form-control{min-height:96px;resize:vertical;line-height:1.55}
.module-main .form-control:focus,.module-main .form-select:focus{border-color:var(--ore);box-shadow:0 0 0 2px rgba(200,169,110,.1)}
.module-main .form-select option{background:var(--slate);color:var(--white)}
.module-main .form-control[readonly],.module-main .form-control:disabled{color:var(--mist);opacity:1}
.form-field{display:flex;flex-direction:column;gap:5px;min-width:0}.field-label{font-size:.62rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--mist)}
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:1rem}.form-field.full{grid-column:1/-1}
.section-number{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;margin-right:.55rem;border:1px solid rgba(200,169,110,.2);border-radius:50%;background:rgba(200,169,110,.1);color:var(--ore);font:700 .7rem "Barlow Condensed",sans-serif}
.module-main .grid-4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem}
.module-main .grid-2{display:grid;grid-template-columns:1.3fr 1fr;gap:1rem}
.table-wrap{width:100%;overflow-x:auto}.module-table{width:100%;border-collapse:collapse;font-size:.8rem}
.module-table th{padding:10px 12px;background:rgba(200,169,110,.04);border-bottom:1px solid rgba(200,169,110,.12);color:var(--mist);font-size:.6rem;font-weight:700;letter-spacing:.14em;text-align:left;text-transform:uppercase;white-space:nowrap}
.module-table td{padding:10px 12px;border-bottom:1px solid rgba(255,255,255,.05);color:var(--cloud);vertical-align:middle}
.module-table tbody tr:hover td{background:rgba(200,169,110,.025)}.module-table tbody tr:last-child td{border-bottom:0}
.check-list{display:flex;width:100%;align-items:flex-start;gap:.55rem .75rem;flex-wrap:wrap}.check-option{display:inline-flex;flex:0 1 auto;align-items:center;gap:.45rem;max-width:100%;padding:.45rem .65rem;border:1px solid rgba(255,255,255,.06);border-radius:5px;background:rgba(255,255,255,.025);color:var(--cloud);font-size:.82rem;line-height:1.35}.check-option input{flex:0 0 auto;accent-color:var(--ore)}
.row-action-heading,.row-action-cell{width:42px;text-align:center!important}.row-action-cell{padding:6px!important}
.btn-row-remove{display:inline-grid;width:32px;height:32px;place-items:center;border:1px solid rgba(217,79,79,.24);border-radius:50%;background:rgba(217,79,79,.08);color:#F09090;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
.btn-row-remove:hover,.btn-row-remove:focus-visible{border-color:var(--danger);background:rgba(217,79,79,.18);color:#fff;outline:none}
.visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.employee-picker,.stock-picker{width:100%;min-width:0}
.employee-picker-control{display:flex;align-items:stretch;gap:.55rem}
.employee-picker-control .form-control{flex:1;min-width:0}
.btn-add-item{display:grid;width:44px;min-width:44px;place-items:center;border:1px solid rgba(200,169,110,.18);border-radius:4px;background:var(--steel);color:var(--mist);font-size:1.1rem;cursor:pointer;transition:color .15s,border-color .15s,background .15s}
.btn-add-item:hover,.btn-add-item:focus-visible{border-color:var(--ore);background:rgba(200,169,110,.08);color:var(--ore);outline:none}
.employee-options,.stock-search-results{display:flex;max-height:240px;flex-direction:column;margin-top:.45rem;overflow:auto;border:1px solid rgba(200,169,110,.14);border-radius:var(--radius);background:var(--slate)}
.employee-option,.stock-search-option{display:flex;flex-direction:column;align-items:flex-start;gap:3px;width:100%;padding:.6rem .75rem;border:0;border-bottom:1px solid rgba(255,255,255,.05);background:transparent;color:var(--cloud);font:400 .82rem "Barlow",sans-serif;text-align:left;cursor:pointer}
.employee-option:hover,.employee-option:focus-visible,.stock-search-option:hover,.stock-search-option:focus-visible{background:rgba(200,169,110,.09);color:var(--white);outline:none}
.employee-option:last-child,.stock-search-option:last-child{border-bottom:0}
.stock-search-control{position:relative;margin-bottom:.75rem}
.stock-search-control>i{position:absolute;top:50%;left:.85rem;z-index:1;transform:translateY(-50%);color:var(--mist);font-size:1rem}
.stock-search-control .form-control{padding-left:2.6rem}
.stock-search-option small{color:var(--mist);font-size:.72rem}
.picker-empty{padding:.7rem .75rem;color:var(--mist);font-size:.8rem}
.employee-selected{display:flex;flex-wrap:wrap;gap:.45rem;margin-top:.65rem}
.employee-chip{display:inline-flex;align-items:center;gap:.45rem;padding:.3rem .55rem;border:1px solid rgba(200,169,110,.16);border-radius:4px;background:var(--steel);color:var(--cloud);font-size:.78rem}
.employee-chip-remove{display:grid;width:18px;height:18px;place-items:center;padding:0;border:0;background:transparent;color:#F09090;font-size:1rem;line-height:1;cursor:pointer}
.employee-chip-remove:hover,.employee-chip-remove:focus-visible{color:#fff;outline:none}
.stock-selected-table .stock-code{color:var(--mist);font-size:.78rem;white-space:nowrap}
.stock-selected-table td strong{display:block;color:var(--cloud);font-weight:500}
.stock-item-details{display:block;margin-top:3px;color:var(--mist);font-size:.72rem}
.stock-selected-table .stock-quantity{width:88px;min-width:72px;margin-left:auto}
.stock-selected-table td:nth-child(3){width:110px}
[hidden]{display:none!important}
.signature-img{max-width:200px;max-height:78px;object-fit:contain;background:#fff;padding:6px;border-radius:4px}.signature-block{min-height:110px;margin-top:.8rem;padding-top:.6rem;border-top:1px solid rgba(200,169,110,.18);text-align:center}.signature-block img{display:block;margin:0 auto .35rem}.signature-pending{color:var(--warning)}
.document-paper{max-width:1050px;margin:0 auto;padding:28px;background:#fff;color:#202833;box-shadow:0 12px 45px rgba(0,0,0,.3)}.document-paper h1,.document-paper h2,.document-paper h3{color:#192b43}.document-title{margin-bottom:12px;padding:16px;border:2px solid #203a59;text-align:center}.document-title h1{margin:0 0 4px;font:700 21px "Barlow Condensed",sans-serif}.document-title p{margin:0;font-size:12px}
.document-title{display:grid;grid-template-columns:160px minmax(0,1fr) 160px;align-items:center;gap:12px}.document-title img{display:block;width:100%;max-width:160px;max-height:160px;object-fit:contain}.document-title-copy{text-align:center}
.doc-meta{width:100%;margin:10px 0 16px;border-collapse:collapse}.doc-meta td,.doc-table td,.doc-table th{padding:7px;border:1px solid #7b8794;vertical-align:top}.doc-meta td{width:25%}.doc-section{margin:14px 0;page-break-inside:avoid}.doc-section h2{margin:0;padding:8px;background:#203a59;color:#fff;font:700 15px "Barlow Condensed",sans-serif}
.doc-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));border-left:1px solid #7b8794}.doc-value{min-width:0;min-height:58px;padding:7px;border-right:1px solid #7b8794;border-bottom:1px solid #7b8794;white-space:pre-wrap;overflow-wrap:anywhere}.doc-value b{display:block;margin-bottom:4px;color:#536477;font-size:9px;text-transform:uppercase}.doc-table{width:100%;border-collapse:collapse;font-size:12px}.doc-signatures{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.doc-signatures .signature-block{border-color:#697887;color:#26374b}.muted-text{color:var(--mist)}
@media(max-width:950px){.module-main .grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}.module-main .grid-2{grid-template-columns:1fr}}
@media(max-width:700px){.module-topbar{padding:0 1rem}.module-main{padding:1.25rem 1rem 2rem}.module-nav-link span{display:none}.module-main .page-header{align-items:flex-start}.module-main .page-title{font-size:1.75rem}.module-header-actions{width:100%}.module-main .card-header .form-actions{justify-content:flex-start}.module-main .card-header .form-actions .form-control,.module-main .card-header .form-actions .form-select{flex:1 1 150px;width:auto;min-width:0}.form-grid{grid-template-columns:1fr}.form-field.full{grid-column:auto}.doc-grid{grid-template-columns:1fr}.doc-signatures{grid-template-columns:1fr 1fr}.document-title{grid-template-columns:80px minmax(0,1fr) 80px;padding:10px;gap:6px}.document-title img{max-width:76px;max-height:42px}.document-title h1{font-size:17px}}
@media(max-width:420px){.module-brand span{font-size:.68rem}.status-pill{font-size:.6rem;padding:6px 8px}.module-main .grid-4{grid-template-columns:1fr}.doc-signatures{grid-template-columns:1fr}.document-paper{padding:16px}.document-title{grid-template-columns:58px minmax(0,1fr) 58px;padding:8px;gap:4px}.document-title img{max-width:56px;max-height:34px}.document-title h1{font-size:15px}.document-title p{font-size:10px}}
@media print{body{background:#fff!important;color:#111!important;padding:0!important}body:before,.module-topbar,.screen-only,.module-main .page-header{display:none!important}.module-main{max-width:none;padding:0}.wrap{max-width:none}.document-paper{max-width:none;padding:0;box-shadow:none}.doc-section{break-inside:avoid}.document-paper *{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
SIGMFORMCSS;
    echo '</style></head><body><header class="module-topbar"><a class="module-brand" href="../dashboard.php" aria-label="SIGM - Início"><strong>PLUS</strong><span>Controle documental</span></a><nav class="module-nav" aria-label="Navegação do módulo"><a class="module-nav-link" href="../dashboard.php"><i class="bi bi-house-door"></i><span>Início</span></a><a class="module-nav-link" href="painel.php"><i class="bi bi-file-earmark-text"></i><span>Formulários</span></a><a class="module-nav-link" href="pendencias.php"><i class="bi bi-pen"></i><span>Assinaturas</span></a></nav></header><main class="module-main"><div class="wrap"><div class="form-shell"><div class="page-header"><div><div class="module-eyebrow">Plus Mineral · Operação TCM</div><h1 class="page-title">' . formulariosEscape($titulo) . '</h1><div class="page-sub">' . formulariosEscape($subtitulo) . '</div></div><div class="module-header-actions"><div class="status-pill"><i class="bi bi-shield-check"></i> SIGM · Operação ativa</div></div></div>';
}

function formulariosLayoutFim(): void
{
    echo '</div></div></main></body></html>';
}

function formulariosImagemAssinatura($imagem): string
{
    $imagem = trim((string)$imagem);
    if ($imagem === '' || strlen($imagem) > 700000) return '';
    if (!preg_match('#^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=\r\n]+)$#D', $imagem, $match)) return '';
    $base64 = preg_replace('/\s+/', '', $match[2]);
    $bin = base64_decode($base64, true);
    if ($bin === false || strlen($bin) > 500000) return '';
    return 'data:image/' . $match[1] . ';base64,' . $base64;
}
