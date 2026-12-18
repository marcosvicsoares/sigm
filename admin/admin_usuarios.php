<?php
require_once(__DIR__ . '/../auth.php');
require_once(__DIR__ . '/../cfg/config.php');
checkPageAccess($acesso_master);

$cargos_ativos = [];
$cargos_ativos_result = $conn->query("SELECT nome FROM cargos WHERE ativo = 1 ORDER BY nome");
if (!$cargos_ativos_result) {
    error_log('Falha ao carregar cargos ativos: ' . $conn->error);
    throw new RuntimeException('Não foi possível carregar os cargos cadastrados.');
}
while ($cargo_ativo = $cargos_ativos_result->fetch_assoc()) {
    $cargos_ativos[] = $cargo_ativo['nome'];
}
$secoes_navegacao = secoesNavegacao();

// Lógica de processamento de formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $erro = "Requisição inválida. Atualize a página e tente novamente.";
    } elseif (isset($_POST['salvar_acesso'])) {
        $transacao_iniciada = false;
        try {
            $grupo_enviado = $_POST['grupo_acesso'] ?? null;
            if (!is_string($grupo_enviado) || !array_key_exists($grupo_enviado, $grupos_acesso)) {
                throw new RuntimeException('O acesso selecionado é inválido.');
            }

            $cargos_enviados = $_POST['cargos'] ?? [];
            if (!is_array($cargos_enviados)) {
                throw new RuntimeException('A lista de cargos selecionados é inválida.');
            }

            $cargos_result = $conn->query("SELECT id FROM cargos");
            if (!$cargos_result) {
                throw new RuntimeException('Não foi possível validar os cargos cadastrados.');
            }
            $ids_cargos_validos = array_map(
                static function (array $cargo): int {
                    return (int)$cargo['id'];
                },
                $cargos_result->fetch_all(MYSQLI_ASSOC)
            );

            $ids_cargos_selecionados = [];
            foreach ($cargos_enviados as $cargo_id_enviado) {
                $cargo_id_selecionado = is_scalar($cargo_id_enviado)
                    ? filter_var($cargo_id_enviado, FILTER_VALIDATE_INT)
                    : false;
                if ($cargo_id_selecionado === false || $cargo_id_selecionado < 1) {
                    throw new RuntimeException('Um dos cargos selecionados é inválido.');
                }
                $ids_cargos_selecionados[] = (int)$cargo_id_selecionado;
            }
            $ids_cargos_selecionados = array_values(array_unique($ids_cargos_selecionados));
            if (array_diff($ids_cargos_selecionados, $ids_cargos_validos) !== []) {
                throw new RuntimeException('Um dos cargos selecionados não existe mais.');
            }

            if (!$conn->begin_transaction()) {
                throw new RuntimeException('Não foi possível iniciar a atualização do acesso.');
            }
            $transacao_iniciada = true;
            $coluna_acesso = '`acesso_' . $grupo_enviado . '`';
            if (!$conn->query("UPDATE cargos SET {$coluna_acesso} = 0")) {
                throw new RuntimeException('Não foi possível atualizar os cargos vinculados ao acesso.');
            }

            if ($ids_cargos_selecionados !== []) {
                $stmt_atualizar_acesso = $conn->prepare(
                    "UPDATE cargos SET {$coluna_acesso} = 1 WHERE id = ?"
                );
                if (!$stmt_atualizar_acesso) {
                    throw new RuntimeException('Não foi possível preparar a atualização do acesso.');
                }
                foreach ($ids_cargos_selecionados as $cargo_id_selecionado) {
                    $stmt_atualizar_acesso->bind_param('i', $cargo_id_selecionado);
                    if (!$stmt_atualizar_acesso->execute()) {
                        throw new RuntimeException('Não foi possível atualizar um dos cargos.');
                    }
                }
            }

            if (!$conn->commit()) {
                throw new RuntimeException('Não foi possível concluir a atualização do acesso.');
            }
            $transacao_iniciada = false;
            $sucesso = 'Cargos vinculados ao acesso atualizados.';
        } catch (mysqli_sql_exception $e) {
            if ($transacao_iniciada) {
                $conn->rollback();
            }
            error_log('Falha ao atualizar os cargos do acesso: ' . $e->getMessage());
            $erro = 'Não foi possível atualizar os cargos vinculados ao acesso.';
        } catch (RuntimeException $e) {
            if ($transacao_iniciada) {
                $conn->rollback();
            }
            $erro = $e->getMessage();
        }
    } elseif (isset($_POST['salvar_modulo'])) {
        $transacao_iniciada = false;
        try {
            $modulo_id_enviado = $_POST['modulo_id'] ?? null;
            $modulo_id = is_scalar($modulo_id_enviado)
                ? filter_var($modulo_id_enviado, FILTER_VALIDATE_INT)
                : false;
            $ativo_enviado = $_POST['ativo'] ?? null;
            if (
                $modulo_id === false
                || $modulo_id < 1
                || !is_scalar($ativo_enviado)
                || !in_array((string)$ativo_enviado, ['0', '1'], true)
            ) {
                throw new RuntimeException('As configurações do módulo são inválidas.');
            }

            $stmt_modulo = $conn->prepare(
                "SELECT id FROM modulos_sistema WHERE id = ? AND menu_visivel = 1 LIMIT 1"
            );
            if (!$stmt_modulo) {
                throw new RuntimeException('Não foi possível validar o módulo selecionado.');
            }
            $stmt_modulo->bind_param('i', $modulo_id);
            if (!$stmt_modulo->execute() || !$stmt_modulo->get_result()->fetch_assoc()) {
                throw new RuntimeException('O módulo selecionado não existe mais.');
            }

            $acessos_enviados = $_POST['acessos'] ?? [];
            if (!is_array($acessos_enviados)) {
                throw new RuntimeException('A lista de acessos do módulo é inválida.');
            }
            $acessos_modulo = [];
            foreach ($acessos_enviados as $grupo_enviado) {
                if (!is_string($grupo_enviado) || !array_key_exists($grupo_enviado, $grupos_acesso)) {
                    throw new RuntimeException('Um dos acessos selecionados para o módulo é inválido.');
                }
                $acessos_modulo[] = $grupo_enviado;
            }
            $acessos_modulo = array_values(array_unique($acessos_modulo));

            $resultado_links_modulo = $conn->prepare(
                "SELECT id FROM modulos_menu WHERE modulo_id = ? ORDER BY id"
            );
            if (!$resultado_links_modulo) {
                throw new RuntimeException('Não foi possível carregar os links do módulo.');
            }
            $resultado_links_modulo->bind_param('i', $modulo_id);
            if (!$resultado_links_modulo->execute()) {
                throw new RuntimeException('Não foi possível carregar os links do módulo.');
            }
            $ids_links_modulo = array_map(
                static function (array $link): int {
                    return (int)$link['id'];
                },
                $resultado_links_modulo->get_result()->fetch_all(MYSQLI_ASSOC)
            );

            $links_enviados = $_POST['links'] ?? [];
            if (!is_array($links_enviados) || count($links_enviados) !== count($ids_links_modulo)) {
                throw new RuntimeException('As posições dos links são inválidas. Atualize a página e tente novamente.');
            }
            $disposicoes_links = [];
            foreach ($ids_links_modulo as $id_link) {
                $dados_link = $links_enviados[(string)$id_link] ?? null;
                if (!is_array($dados_link)) {
                    throw new RuntimeException('As posições dos links são inválidas. Atualize a página e tente novamente.');
                }
                $secao_link = $dados_link['secao'] ?? null;
                $ordem_enviada = $dados_link['ordem'] ?? null;
                $ordem_link = is_scalar($ordem_enviada)
                    ? filter_var($ordem_enviada, FILTER_VALIDATE_INT)
                    : false;
                if (
                    !is_string($secao_link)
                    || !array_key_exists($secao_link, $secoes_navegacao)
                    || $ordem_link === false
                    || $ordem_link < 1
                    || $ordem_link > 999
                ) {
                    throw new RuntimeException('A seção ou a ordem de um link é inválida.');
                }
                $disposicoes_links[$id_link] = [
                    'secao' => $secao_link,
                    'ordem' => $ordem_link,
                ];
            }

            if (!$conn->begin_transaction()) {
                throw new RuntimeException('Não foi possível iniciar a atualização do módulo.');
            }
            $transacao_iniciada = true;
            $stmt_atualizar_modulo = $conn->prepare(
                "UPDATE modulos_sistema SET ativo = ? WHERE id = ?"
            );
            $stmt_remover_acessos = $conn->prepare(
                "DELETE FROM modulos_grupos_acesso WHERE modulo_id = ?"
            );
            $stmt_inserir_acesso = $conn->prepare(
                "INSERT INTO modulos_grupos_acesso (modulo_id, grupo_acesso) VALUES (?, ?)"
            );
            $stmt_disposicao = $conn->prepare(
                "INSERT INTO modulos_menu_disposicao (menu_id, secao, ordem)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE secao = VALUES(secao), ordem = VALUES(ordem)"
            );
            if (!$stmt_atualizar_modulo || !$stmt_remover_acessos || !$stmt_inserir_acesso || !$stmt_disposicao) {
                throw new RuntimeException('Não foi possível preparar a atualização do módulo.');
            }

            $ativo = (int)$ativo_enviado;
            $stmt_atualizar_modulo->bind_param('ii', $ativo, $modulo_id);
            if (!$stmt_atualizar_modulo->execute()) {
                throw new RuntimeException('Não foi possível atualizar o estado do módulo.');
            }

            $stmt_remover_acessos->bind_param('i', $modulo_id);
            if (!$stmt_remover_acessos->execute()) {
                throw new RuntimeException('Não foi possível substituir os acessos do módulo.');
            }
            foreach ($acessos_modulo as $grupo_modulo) {
                $stmt_inserir_acesso->bind_param('is', $modulo_id, $grupo_modulo);
                if (!$stmt_inserir_acesso->execute()) {
                    throw new RuntimeException('Não foi possível salvar um dos acessos do módulo.');
                }
            }

            foreach ($disposicoes_links as $id_link => $disposicao) {
                $secao_link = $disposicao['secao'];
                $ordem_link = $disposicao['ordem'];
                $stmt_disposicao->bind_param('isi', $id_link, $secao_link, $ordem_link);
                if (!$stmt_disposicao->execute()) {
                    throw new RuntimeException('Não foi possível salvar a posição de um link.');
                }
            }

            if (!$conn->commit()) {
                throw new RuntimeException('Não foi possível concluir a atualização do módulo.');
            }
            $transacao_iniciada = false;
            $sucesso = 'Módulo, acessos e navegação atualizados.';
        } catch (mysqli_sql_exception $e) {
            if ($transacao_iniciada) {
                $conn->rollback();
            }
            error_log('Falha ao atualizar as permissões do módulo: ' . $e->getMessage());
            $erro = 'Não foi possível atualizar o módulo e seus acessos.';
        } catch (RuntimeException $e) {
            if ($transacao_iniciada) {
                $conn->rollback();
            }
            $erro = $e->getMessage();
        }
    } elseif (isset($_POST['salvar_cargo_detalhes'])) {
        $transacao_iniciada = false;
        try {
            $cargo_id_enviado = $_POST['cargo_id'] ?? null;
            $cargo_id = is_scalar($cargo_id_enviado)
                ? filter_var($cargo_id_enviado, FILTER_VALIDATE_INT)
                : false;
            $nome_cargo_enviado = $_POST['nome_cargo'] ?? null;
            if ($cargo_id === false || $cargo_id < 1 || !is_string($nome_cargo_enviado)) {
                throw new RuntimeException('Os dados do cargo são inválidos.');
            }
            $nome_cargo = trim(sanitizeInput($nome_cargo_enviado));
            $tamanho_nome_cargo = function_exists('mb_strlen')
                ? mb_strlen($nome_cargo, 'UTF-8')
                : strlen($nome_cargo);
            $ativo_enviado = $_POST['ativo'] ?? '0';
            if (
                $nome_cargo === ''
                || $tamanho_nome_cargo > 100
                || !is_scalar($ativo_enviado)
                || !in_array((string)$ativo_enviado, ['0', '1'], true)
            ) {
                throw new RuntimeException('Informe um nome e um status válidos para o cargo.');
            }

            if (!$conn->begin_transaction()) {
                throw new RuntimeException('Não foi possível iniciar a atualização do cargo.');
            }
            $transacao_iniciada = true;
            $stmt_cargo_atual = $conn->prepare("SELECT nome FROM cargos WHERE id = ? LIMIT 1");
            if (!$stmt_cargo_atual) {
                throw new RuntimeException('Não foi possível localizar o cargo selecionado.');
            }
            $stmt_cargo_atual->bind_param('i', $cargo_id);
            if (!$stmt_cargo_atual->execute()) {
                throw new RuntimeException('Não foi possível localizar o cargo selecionado.');
            }
            $cargo_atual = $stmt_cargo_atual->get_result()->fetch_assoc();
            if (!$cargo_atual) {
                throw new RuntimeException('O cargo selecionado não existe mais.');
            }

            $stmt_atualizar_cargo = $conn->prepare("UPDATE cargos SET nome = ?, ativo = ? WHERE id = ?");
            if (!$stmt_atualizar_cargo) {
                throw new RuntimeException('Não foi possível preparar a atualização do cargo.');
            }
            $ativo = (int)$ativo_enviado;
            $stmt_atualizar_cargo->bind_param('sii', $nome_cargo, $ativo, $cargo_id);
            if (!$stmt_atualizar_cargo->execute()) {
                throw new RuntimeException('Não foi possível atualizar o cargo.');
            }

            if ($cargo_atual['nome'] !== $nome_cargo) {
                $stmt_atualizar_usuarios = $conn->prepare("UPDATE usuarios SET funcao = ? WHERE funcao = ?");
                if (!$stmt_atualizar_usuarios) {
                    throw new RuntimeException('Não foi possível atualizar os usuários vinculados ao cargo.');
                }
                $stmt_atualizar_usuarios->bind_param('ss', $nome_cargo, $cargo_atual['nome']);
                if (!$stmt_atualizar_usuarios->execute()) {
                    throw new RuntimeException('Não foi possível atualizar os usuários vinculados ao cargo.');
                }
            }

            if (!$conn->commit()) {
                throw new RuntimeException('Não foi possível concluir a atualização do cargo.');
            }
            $transacao_iniciada = false;
            $sucesso = 'Dados do cargo atualizados. As permissões por acesso foram preservadas.';
        } catch (mysqli_sql_exception $e) {
            if ($transacao_iniciada) {
                $conn->rollback();
            }
            error_log('Falha ao atualizar os dados do cargo: ' . $e->getMessage());
            $erro = 'Não foi possível atualizar o cargo. Verifique se o nome já está em uso.';
        } catch (RuntimeException $e) {
            if ($transacao_iniciada) {
                $conn->rollback();
            }
            $erro = $e->getMessage();
        }
    } elseif (
        isset($_POST['salvar_cargo'])
        && (string)($_POST['cargo_id'] ?? '') === '0'
    ) {
        $nome_cargo = is_string($_POST['nome_cargo'] ?? null) ? trim(sanitizeInput($_POST['nome_cargo'])) : '';
        $cargo_id_enviado = $_POST['cargo_id'] ?? '';
        $cargo_id = $cargo_id_enviado === '' ? 0 : (is_scalar($cargo_id_enviado) ? filter_var($cargo_id_enviado, FILTER_VALIDATE_INT) : false);
        $tamanho_nome_cargo = function_exists('mb_strlen') ? mb_strlen($nome_cargo, 'UTF-8') : strlen($nome_cargo);
        $permissoes_cargo = array_fill_keys(array_keys($grupos_acesso), 0);

        if (
            !isset($_POST['salvar_modulos'])
            && ($nome_cargo === '' || $tamanho_nome_cargo > 100 || $cargo_id === false || $cargo_id < 0)
        ) {
            $erro = "Informe um nome válido para o cargo.";
        } elseif (isset($_POST['salvar_modulos'])) {
            $transacao_iniciada = false;
            try {
                $resultado_modulos = $conn->query("SELECT id FROM modulos_sistema WHERE menu_visivel = 1 ORDER BY id");
                if (!$resultado_modulos) {
                    throw new RuntimeException('Não foi possível carregar os módulos.');
                }

                $ids_modulos = array_map(
                    static function (array $modulo): int {
                        return (int)$modulo['id'];
                    },
                    $resultado_modulos->fetch_all(MYSQLI_ASSOC)
                );
                $resultado_links = $conn->query(
                    "SELECT mi.id
                     FROM modulos_menu mi
                     INNER JOIN modulos_sistema m ON m.id = mi.modulo_id
                     WHERE m.menu_visivel = 1
                     ORDER BY mi.id"
                );
                if (!$resultado_links) {
                    throw new RuntimeException('Não foi possível carregar os links de navegação.');
                }
                $ids_links = array_map(
                    static function (array $link): int {
                        return (int)$link['id'];
                    },
                    $resultado_links->fetch_all(MYSQLI_ASSOC)
                );

                $modulos_enviados = $_POST['modulos'] ?? null;
                if (!is_array($modulos_enviados) || count($modulos_enviados) !== count($ids_modulos)) {
                    throw new RuntimeException('As configurações dos módulos são inválidas. Atualize a página e tente novamente.');
                }

                $configuracoes_modulos = [];
                foreach ($ids_modulos as $id_modulo) {
                    $dados_modulo = $modulos_enviados[(string)$id_modulo] ?? null;
                    if (!is_array($dados_modulo)) {
                        throw new RuntimeException('As configurações dos módulos são inválidas. Atualize a página e tente novamente.');
                    }

                    $ativo_enviado = $dados_modulo['ativo'] ?? null;
                    if (!is_scalar($ativo_enviado) || !in_array((string)$ativo_enviado, ['0', '1'], true)) {
                        throw new RuntimeException('O estado de um módulo é inválido.');
                    }

                    $configuracoes_modulos[$id_modulo] = (int)$ativo_enviado;
                }

                $links_enviados = $_POST['links'] ?? null;
                if (!is_array($links_enviados) || count($links_enviados) !== count($ids_links)) {
                    throw new RuntimeException('As configurações dos links são inválidas. Atualize a página e tente novamente.');
                }

                $configuracoes_links = [];
                foreach ($ids_links as $id_link) {
                    $dados_link = $links_enviados[(string)$id_link] ?? null;
                    if (!is_array($dados_link)) {
                        throw new RuntimeException('As configurações dos links são inválidas. Atualize a página e tente novamente.');
                    }

                    $secao_link = $dados_link['secao'] ?? null;
                    $ordem_enviada = $dados_link['ordem'] ?? null;
                    $ordem_link = is_scalar($ordem_enviada)
                        ? filter_var($ordem_enviada, FILTER_VALIDATE_INT)
                        : false;
                    if (
                        !is_string($secao_link)
                        || !array_key_exists($secao_link, $secoes_navegacao)
                        || $ordem_link === false
                        || $ordem_link < 1
                        || $ordem_link > 999
                    ) {
                        throw new RuntimeException('A seção ou a ordem de um link é inválida.');
                    }

                    $configuracoes_links[$id_link] = [
                        'secao' => $secao_link,
                        'ordem' => $ordem_link,
                    ];
                }

                if (!$conn->begin_transaction()) {
                    throw new RuntimeException('Não foi possível iniciar a atualização dos módulos.');
                }
                $transacao_iniciada = true;
                $stmt_atualizar = $conn->prepare("UPDATE modulos_sistema SET ativo = ? WHERE id = ?");
                $stmt_disposicao = $conn->prepare(
                    "INSERT INTO modulos_menu_disposicao (menu_id, secao, ordem)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE secao = VALUES(secao), ordem = VALUES(ordem)"
                );
                if (!$stmt_atualizar || !$stmt_disposicao) {
                    throw new RuntimeException('Não foi possível preparar a atualização da navegação.');
                }

                foreach ($configuracoes_modulos as $id_modulo => $ativo) {
                    $stmt_atualizar->bind_param('ii', $ativo, $id_modulo);
                    if (!$stmt_atualizar->execute()) {
                        throw new RuntimeException('Não foi possível atualizar o estado de um módulo.');
                    }
                }

                foreach ($configuracoes_links as $id_link => $configuracao_link) {
                    $secao_link = $configuracao_link['secao'];
                    $ordem_link = $configuracao_link['ordem'];
                    $stmt_disposicao->bind_param('isi', $id_link, $secao_link, $ordem_link);
                    if (!$stmt_disposicao->execute()) {
                        throw new RuntimeException('Não foi possível atualizar a posição de um link.');
                    }
                }

                if (!$conn->commit()) {
                    throw new RuntimeException('Não foi possível concluir a atualização dos módulos.');
                }
                $transacao_iniciada = false;
                $sucesso = 'Navegação e módulos atualizados. Os acessos seguem as permissões dos cargos.';
            } catch (mysqli_sql_exception $e) {
                if ($transacao_iniciada) {
                    $conn->rollback();
                }
                error_log('Falha ao atualizar o estado dos módulos: ' . $e->getMessage());
                $erro = 'Não foi possível atualizar os módulos.';
            } catch (RuntimeException $e) {
                if ($transacao_iniciada) {
                    $conn->rollback();
                }
                $erro = $e->getMessage();
            }
        } else {
            $transacao_iniciada = false;
            try {
                $stmt = $conn->prepare("SELECT id FROM cargos WHERE nome = ? AND id <> ? LIMIT 1");
                if (!$stmt) {
                    throw new RuntimeException('Não foi possível validar o nome do cargo.');
                }
                $stmt->bind_param("si", $nome_cargo, $cargo_id);
                if (!$stmt->execute() || !$stmt->store_result()) {
                    throw new RuntimeException('Não foi possível validar o nome do cargo.');
                }
                if ($stmt->num_rows > 0) {
                    throw new RuntimeException("Já existe um cargo com esse nome.");
                }

                if (!$conn->begin_transaction()) {
                    throw new RuntimeException('Não foi possível iniciar a atualização do cargo.');
                }
                $transacao_iniciada = true;
                $colunas_acesso = [];
                $valores_acesso = [];
                foreach ($permissoes_cargo as $grupo => $permitido) {
                    $colunas_acesso[] = "`acesso_" . $grupo . "` = " . $permitido;
                    $valores_acesso[] = (string)$permitido;
                }

                if ($cargo_id > 0) {
                    $stmt = $conn->prepare("SELECT nome FROM cargos WHERE id = ?");
                    if (!$stmt) {
                        throw new RuntimeException('Não foi possível localizar o cargo selecionado.');
                    }
                    $stmt->bind_param("i", $cargo_id);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Não foi possível localizar o cargo selecionado.');
                    }
                    $cargo_atual = $stmt->get_result()->fetch_assoc();
                    if (!$cargo_atual) {
                        throw new RuntimeException("O cargo selecionado não existe mais.");
                    }

                    $sql = "UPDATE cargos SET nome = ?, ativo = ?, " . implode(', ', $colunas_acesso) . " WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) {
                        throw new RuntimeException('Não foi possível preparar a atualização do cargo.');
                    }
                    $ativo = isset($_POST['ativo']) ? 1 : 0;
                    $stmt->bind_param("sii", $nome_cargo, $ativo, $cargo_id);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Não foi possível atualizar o cargo.');
                    }

                    if ($cargo_atual['nome'] !== $nome_cargo) {
                        $stmt = $conn->prepare("UPDATE usuarios SET funcao = ? WHERE funcao = ?");
                        if (!$stmt) {
                            throw new RuntimeException('Não foi possível atualizar os usuários vinculados ao cargo.');
                        }
                        $stmt->bind_param("ss", $nome_cargo, $cargo_atual['nome']);
                        if (!$stmt->execute()) {
                            throw new RuntimeException('Não foi possível atualizar os usuários vinculados ao cargo.');
                        }
                    }
                } else {
                    $sql = "INSERT INTO cargos (nome, ativo, " . implode(', ', array_map(function ($grupo) {
                        return "`acesso_" . $grupo . "`";
                    }, array_keys($permissoes_cargo))) . ") VALUES (?, 1, " . implode(', ', $valores_acesso) . ")";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) {
                        throw new RuntimeException('Não foi possível preparar o cadastro do cargo.');
                    }
                    $stmt->bind_param("s", $nome_cargo);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Não foi possível cadastrar o cargo.');
                    }
                }

                if (!$conn->commit()) {
                    throw new RuntimeException('Não foi possível concluir a atualização do cargo.');
                }
                $transacao_iniciada = false;
                $sucesso = "Cargo e permissões atualizados com sucesso.";
            } catch (mysqli_sql_exception $e) {
                if ($transacao_iniciada) {
                    $conn->rollback();
                }
                error_log('Falha ao salvar cargo: ' . $e->getMessage());
                $erro = "Não foi possível salvar o cargo. Verifique se o nome já está em uso e tente novamente.";
            } catch (RuntimeException $e) {
                if ($transacao_iniciada) {
                    $conn->rollback();
                }
                $erro = $e->getMessage();
            }
        }
    } else {
        // --- NOVO: Lógica de Desbloqueio de Conta ---
        if (isset($_POST['desbloquear'])) {
            $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
            if ($id) {
                $sql = "UPDATE usuarios SET tentativas_erradas=0, bloqueado_ate=NULL, status_bloqueio='ativo', status_conta='Ativo' WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $sucesso = "Conta desbloqueada e contadores de segurança resetados!";
                }
            }
        }

        // Lógica de Reset de Senha
        if (isset($_POST['resetar_senha'])) {
            $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
            if ($id && $id > 0) {
                $nova_senha = password_hash('123456', PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios SET senha=?, pergunta_secreta=NULL, resposta_secreta=NULL WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $nova_senha, $id);
                if ($stmt->execute()) {
                    $sucesso = "Senha do usuário resetada para: 123456";
                }
            }
        }

        // Lógica de Atualização de Dados (Nome, Cargo, Status)
        if (isset($_POST['atualizar'])) {
            $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
            $nome = sanitizeInput($_POST['nome'] ?? '');
            $funcao = sanitizeInput($_POST['funcao'] ?? '');
            $status = sanitizeInput($_POST['status'] ?? 'Ativo');
            $data_adm = sanitizeInput($_POST['data_adm'] ?? '');
            $data_dem = !empty($_POST['data_dem']) ? sanitizeInput($_POST['data_dem']) : null;

            if ($id && $id > 0 && !empty($nome) && in_array($funcao, $cargos_ativos, true) && !empty($status)) {
                $sql = "UPDATE usuarios SET nome_completo=?, funcao=?, status_conta=?, data_contratacao=?, data_desligamento=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssi", $nome, $funcao, $status, $data_adm, $data_dem, $id);
                if ($stmt->execute()) {
                    $sucesso = "Dados atualizados com sucesso!";
                }
            } else {
                $erro = "Dados inválidos. Verifique os campos obrigatórios.";
            }
        }
    }
}

$cargos_ativos = [];
$cargos_admin = [];
$cargos_result = $conn->query("SELECT * FROM cargos ORDER BY nome");
if (!$cargos_result) {
    error_log('Falha ao carregar cargos para administração: ' . $conn->error);
    throw new RuntimeException('Não foi possível carregar os cargos cadastrados.');
}
while ($cargo = $cargos_result->fetch_assoc()) {
    $cargos_admin[] = $cargo;
    if ((int)$cargo['ativo'] === 1) {
        $cargos_ativos[] = $cargo['nome'];
    }
}

$modulos_result = $conn->query(
    "SELECT id, slug, nome, secao, ordem, ativo
     FROM modulos_sistema
     WHERE menu_visivel = 1
     ORDER BY secao, ordem, nome"
);
if (!$modulos_result) {
    error_log('Falha ao carregar módulos para administração: ' . $conn->error);
    throw new RuntimeException('Não foi possível carregar os módulos cadastrados.');
}
$modulos_admin = $modulos_result->fetch_all(MYSQLI_ASSOC);

$links_modulos = [];
$links_modulos_result = $conn->query(
    "SELECT mi.id, mi.modulo_id, mi.nome, mi.url, mi.ordem,
            COALESCE(md.secao, m.secao) AS secao,
            COALESCE(md.ordem, mi.ordem) AS ordem_disposicao
     FROM modulos_menu mi
     INNER JOIN modulos_sistema m ON m.id = mi.modulo_id
     LEFT JOIN modulos_menu_disposicao md ON md.menu_id = mi.id
     WHERE m.menu_visivel = 1
     ORDER BY m.secao, m.ordem, mi.ordem, mi.nome"
);
if (!$links_modulos_result) {
    error_log('Falha ao carregar posições dos links de navegação: ' . $conn->error);
    throw new RuntimeException('Não foi possível carregar a disposição do menu.');
}
while ($link_modulo = $links_modulos_result->fetch_assoc()) {
    $links_modulos[(int)$link_modulo['modulo_id']][] = $link_modulo;
}

$grupos_modulos = [];
$grupos_modulos_result = $conn->query("SELECT modulo_id, grupo_acesso FROM modulos_grupos_acesso");
if (!$grupos_modulos_result) {
    error_log('Falha ao carregar grupos de acesso dos módulos: ' . $conn->error);
    throw new RuntimeException('Não foi possível carregar os grupos de acesso dos módulos.');
}
while ($grupo_modulo = $grupos_modulos_result->fetch_assoc()) {
    $grupos_modulos[(int)$grupo_modulo['modulo_id']][] = (string)$grupo_modulo['grupo_acesso'];
}

$usuarios = $conn->query("SELECT * FROM usuarios ORDER BY nome_completo ASC");
if (!$usuarios) {
    error_log('Falha ao carregar usuários para administração: ' . $conn->error);
    throw new RuntimeException('Não foi possível carregar os usuários.');
}
$total_usuarios = (int)$usuarios->num_rows;
$usuarios_ativos = 0;
while ($usuario_resumo = $usuarios->fetch_assoc()) {
    if (($usuario_resumo['status_conta'] ?? '') === 'Ativo') {
        $usuarios_ativos++;
    }
}
$usuarios->data_seek(0);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestão de Usuários | Plus Mineral</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../img/Plusmineral.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --plus-dark: #1A2233;
            --plus-gold: #C8A96E;
            --plus-light: #111827;
        }
        body { background-color: var(--plus-light); color: var(--cloud); font-family: 'Barlow', sans-serif; }
        .page-header { position: relative; z-index: 1; }
        main.container { position: relative; }
        .page-header { background: var(--plus-dark); border-bottom: 1px solid rgba(200,169,110,.25); color: var(--white); padding: 1.25rem 0; margin-bottom: 1.75rem; }
        .page-header .text-muted { color: var(--mist) !important; }
        .page-title-accent { color: var(--ore); }
        .card-custom { border: 1px solid rgba(200,169,110,.14); border-radius: var(--radius-lg); background: var(--slate); color: var(--cloud); box-shadow: 0 8px 24px rgba(0,0,0,.18); }
        .card-custom .card-header, .card-custom .card-body { background: var(--slate); color: var(--cloud); }
        .card-custom .text-muted { color: var(--mist) !important; }
        .card-custom .text-dark { color: var(--white) !important; }
        .card-custom .bg-light { background: #111827 !important; color: var(--cloud) !important; }
        .card-custom .form-label { color: var(--mist); }
        .card-custom .form-control:focus, .card-custom .form-select:focus { border-color: var(--ore); box-shadow: 0 0 0 .2rem rgba(200,169,110,.15); }
        .dp-summary { height: 100%; padding: 1rem 1.25rem; border: 1px solid rgba(200,169,110,.14); border-radius: var(--radius-lg); background: var(--slate); }
        .btn-plus { background: var(--ore); border: 1px solid var(--ore); color: #111827; font-weight: 700; }
        .btn-plus:hover, .btn-plus:focus { background: #ddc18d; border-color: #ddc18d; color: #111827; }
        .page-header .btn-outline-secondary { border-color: var(--mist); color: var(--white); }
        .page-header .btn-outline-secondary:hover { background: var(--white); color: var(--ink); }
        .stat-value { color: var(--white); font: 700 1.6rem 'Barlow Condensed', sans-serif; }
        .stat-label { color: var(--mist); font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; }
        .section-heading { color: var(--ore); }
        .accordion-item { border: 1px solid rgba(200,169,110,.14); border-radius: var(--radius-lg) !important; overflow: hidden; background: var(--slate); color: var(--cloud); }
        .accordion-item + .accordion-item { margin-top: .75rem; }
        .accordion-button { gap: .75rem; padding: 1rem 1.1rem; background: var(--slate); color: var(--cloud); }
        .accordion-button::after { filter: invert(1); }
        .accordion-button:not(.collapsed) { background: #202b40; color: var(--white); box-shadow: none; }
        .accordion-button:focus { box-shadow: 0 0 0 .2rem rgba(200,169,110,.16); }
        .accordion-body { background: var(--slate); color: var(--cloud); }
        .permission-tile { height: 100%; padding: .8rem .9rem; border: 1px solid var(--steel); border-radius: 11px; background: #111827; transition: border-color .15s, background .15s; }
        .permission-tile:hover { border-color: var(--ore); background: #172033; }
        .permission-tile .form-check-input:checked { background-color: var(--ore); border-color: var(--ore); }
        .permission-tile .form-check-input:focus { box-shadow: 0 0 0 .2rem rgba(200,169,110,.15); }
        .permission-tile label { color: var(--cloud); font-size: .88rem; font-weight: 600; cursor: pointer; }
        .card-custom .form-control, .card-custom .form-select { background-color: #111827; border-color: var(--steel); color: var(--white); }
        .card-custom .form-control::placeholder { color: var(--mist); }
        .card-custom .form-select option { background-color: #111827; color: var(--white); }
        .dp-filter-panel { background: var(--slate); border: 1px solid rgba(200,169,110,.14); border-radius: var(--radius-lg); padding: 1rem; }
        .dp-filter-panel .form-control, .dp-filter-panel .form-select { background-color: #111827; border-color: var(--steel); color: var(--white); }
        .dp-filter-panel .form-control::placeholder { color: var(--mist); }
        .dp-filter-panel .form-select option { background-color: #111827; color: var(--white); }
        .employee-card { height: 100%; overflow: hidden; border: 1px solid rgba(200,169,110,.14); border-radius: var(--radius-lg); background: var(--slate); color: var(--cloud); transition: border-color .2s, transform .2s; }
        .employee-card:hover { border-color: rgba(200,169,110,.5); transform: translateY(-2px); }
        .employee-card.is-blocked { border-color: rgba(217,79,79,.65); }
        .employee-avatar { width: 48px; height: 48px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 50%; object-fit: cover; background: var(--ore-lt); color: var(--ore); font-size: 1.4rem; }
        .employee-name { color: var(--white); font-weight: 700; line-height: 1.2; }
        .employee-meta, .employee-detail-label { color: var(--mist); font-size: .76rem; }
        .employee-divider { border-color: rgba(200,169,110,.12); }
        .employee-card .form-label { color: var(--mist); font-size: .72rem; font-weight: 600; text-transform: uppercase; }
        .employee-card .btn { font-size: .78rem; }
        .module-group-badge { background: rgba(200,169,110,.12); border: 1px solid rgba(200,169,110,.25); color: var(--ore); }
        .nav-link-layout { padding: .65rem; border: 1px solid var(--steel); border-radius: var(--radius); background: #111827; }
        .access-card, .role-card, .module-card { border: 1px solid rgba(200,169,110,.16); border-radius: var(--radius-lg); background: #172033; transition: border-color .2s, transform .2s; }
        .access-card:hover, .role-card:hover, .module-card:hover { border-color: rgba(200,169,110,.55); transform: translateY(-2px); }
        .access-card-title, .role-card-title, .module-card-title { color: var(--white); font-size: 1.05rem; font-weight: 700; }
        .access-card-icon { color: var(--ore); font-size: 1.25rem; }
        .modal-content { border: 1px solid rgba(200,169,110,.25); border-radius: var(--radius-lg); background: var(--slate); color: var(--cloud); }
        .modal-header, .modal-footer { border-color: rgba(200,169,110,.15); }
        .modal-title { color: var(--white); font-weight: 700; }
        .modal .btn-close { filter: invert(1); }
        .modal .form-label { color: var(--mist); }
        .modal .permission-tile { cursor: pointer; }
        .dp-empty { color: var(--mist); }
        .alert-info { --bs-alert-color: #cde7f5; --bs-alert-bg: rgba(74,144,217,.12); --bs-alert-border-color: rgba(74,144,217,.25); }
        .badge-security { font-size: .7rem; }
        @media (max-width: 767.98px) {
            .page-header .header-actions { width: 100%; }
            .page-header .header-actions .btn { flex: 1; }
            .accordion-button { align-items: flex-start; }
            .role-summary { flex-wrap: wrap; }
        }
    </style>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header class="page-header shadow-sm">
    <div class="container d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <h2 class="fw-bold mb-1">Gestão de <span class="page-title-accent">Usuários e Acessos</span></h2>
            <p class="text-muted small mb-0"><i class="bi bi-shield-check me-1"></i>Administre usuários, cargos e permissões do sistema</p>
        </div>
        <div class="header-actions d-flex gap-2">
            <a href="../dashboard.php" class="btn btn-outline-secondary rounded-pill px-4"><i class="bi bi-arrow-left me-1"></i>Voltar</a>
        </div>
    </div>
</header>

<main class="container pb-5">
    <?php if (isset($sucesso)): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm border-0" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($erro)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm border-0" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="dp-summary"><div class="stat-value"><?= $total_usuarios ?></div><div class="stat-label">Usuários</div></div></div>
        <div class="col-6 col-lg-3"><div class="dp-summary"><div class="stat-value"><?= $usuarios_ativos ?></div><div class="stat-label">Ativos</div></div></div>
        <div class="col-6 col-lg-3"><div class="dp-summary"><div class="stat-value"><?= $total_usuarios - $usuarios_ativos ?></div><div class="stat-label">Inativos</div></div></div>
        <div class="col-6 col-lg-3"><div class="dp-summary"><div class="stat-value"><?= count($cargos_ativos) ?></div><div class="stat-label">Cargos ativos</div></div></div>
    </div>

    <section class="card card-custom mb-4">
        <div class="card-header border-0 px-4 pt-4 pb-3">
            <h4 class="section-heading fw-bold mb-1"><i class="bi bi-shield-lock me-2"></i>Acessos por cargo</h4>
            <p class="text-muted small mb-0">Abra um acesso para definir quais cargos recebem essa permissão.</p>
        </div>
        <div class="card-body px-4 pt-3">
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                <?php foreach ($grupos_acesso as $grupo => $rotulo): ?>
                    <?php
                        $cargos_no_acesso = [];
                        foreach ($cargos_admin as $cargo_acesso) {
                            if ((int)$cargo_acesso['acesso_' . $grupo] === 1) {
                                $cargos_no_acesso[] = $cargo_acesso;
                            }
                        }
                        $modal_acesso_id = 'modal-acesso-' . $grupo;
                    ?>
                    <div class="col">
                        <article class="access-card p-3 h-100">
                            <div class="d-flex align-items-start justify-content-between gap-3">
                                <div>
                                    <h5 class="access-card-title mb-1"><?= htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') ?></h5>
                                    <div class="small text-muted"><?= count($cargos_no_acesso) ?> cargo(s) com este acesso</div>
                                </div>
                                <span class="access-card-icon"><i class="bi bi-key-fill"></i></span>
                            </div>
                            <button type="button" class="btn btn-outline-light btn-sm rounded-pill mt-3" data-bs-toggle="modal" data-bs-target="#<?= $modal_acesso_id ?>">
                                <i class="bi bi-pencil-square me-1"></i>Configurar cargos
                            </button>
                        </article>
                    </div>
                    <div class="modal fade" id="<?= $modal_acesso_id ?>" tabindex="-1" aria-labelledby="<?= $modal_acesso_id ?>-titulo" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                            <form class="modal-content" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="salvar_acesso" value="1">
                                <input type="hidden" name="grupo_acesso" value="<?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="modal-header">
                                        <div>
                                            <h5 class="modal-title" id="<?= $modal_acesso_id ?>-titulo"><?= htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') ?></h5>
                                            <div class="small text-muted">Selecione os cargos que terão este acesso.</div>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                                </div>
                                <div class="modal-body">
                                        <?php if ($cargos_admin === []): ?>
                                            <div class="alert alert-warning mb-0">Cadastre um cargo antes de configurar acessos.</div>
                                        <?php else: ?>
                                            <div class="d-flex flex-column gap-2">
                                                <?php foreach ($cargos_admin as $cargo_acesso): ?>
                                                    <?php
                                                        $id_cargo_acesso = (int)$cargo_acesso['id'];
                                                        $id_checkbox_acesso = $modal_acesso_id . '-cargo-' . $id_cargo_acesso;
                                                    ?>
                                                    <label class="permission-tile d-flex align-items-center gap-2" for="<?= $id_checkbox_acesso ?>">
                                                        <input class="form-check-input mt-0" type="checkbox" name="cargos[]" value="<?= $id_cargo_acesso ?>" id="<?= $id_checkbox_acesso ?>" <?= (int)$cargo_acesso['acesso_' . $grupo] === 1 ? 'checked' : '' ?>>
                                                        <span class="flex-grow-1"><?= htmlspecialchars($cargo_acesso['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="badge rounded-pill <?= (int)$cargo_acesso['ativo'] === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                                            <?= (int)$cargo_acesso['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                                                        </span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                </div>
                                <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-plus rounded-pill px-4"><i class="bi bi-check2 me-1"></i>Salvar acesso</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="card card-custom mb-4">
        <div class="card-header border-0 px-4 pt-4 pb-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h4 class="section-heading fw-bold mb-1"><i class="bi bi-person-badge me-2"></i>Cargos cadastrados</h4>
                <p class="text-muted small mb-0">Edite nome e status sem alterar as permissões vinculadas aos acessos.</p>
            </div>
            <button class="btn btn-plus rounded-pill px-4" type="button" data-bs-toggle="modal" data-bs-target="#modal-novo-cargo">
                <i class="bi bi-plus-lg me-2"></i>Adicionar cargo
            </button>
        </div>
        <div class="card-body px-4 pt-3">
            <?php if ($cargos_admin === []): ?>
                <div class="alert alert-warning rounded-3 mb-0"><i class="bi bi-info-circle me-2"></i>Nenhum cargo cadastrado.</div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                    <?php foreach ($cargos_admin as $cargo): ?>
                        <?php
                            $cargo_id_html = (int)$cargo['id'];
                            $total_acessos_cargo = 0;
                            foreach ($grupos_acesso as $grupo => $rotulo) {
                                if ((int)$cargo['acesso_' . $grupo] === 1) {
                                    $total_acessos_cargo++;
                                }
                            }
                            $modal_cargo_id = 'modal-cargo-' . $cargo_id_html;
                        ?>
                        <div class="col">
                            <article class="role-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <h5 class="role-card-title mb-1"><?= htmlspecialchars($cargo['nome'], ENT_QUOTES, 'UTF-8') ?></h5>
                                    <span class="badge rounded-pill <?= (int)$cargo['ativo'] === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= (int)$cargo['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                                    </span>
                                </div>
                                <div class="small text-muted"><?= $total_acessos_cargo ?> acesso(s) vinculado(s)</div>
                                <button type="button" class="btn btn-outline-light btn-sm rounded-pill mt-3" data-bs-toggle="modal" data-bs-target="#<?= $modal_cargo_id ?>">
                                    <i class="bi bi-pencil-square me-1"></i>Editar cargo
                                </button>
                            </article>
                        </div>
                        <div class="modal fade" id="<?= $modal_cargo_id ?>" tabindex="-1" aria-labelledby="<?= $modal_cargo_id ?>-titulo" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                                <form class="modal-content" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="salvar_cargo_detalhes" value="1">
                                    <input type="hidden" name="cargo_id" value="<?= $cargo_id_html ?>">
                                    <div class="modal-header">
                                            <h5 class="modal-title" id="<?= $modal_cargo_id ?>-titulo">Editar cargo</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                                    </div>
                                    <div class="modal-body">
                                            <label class="form-label" for="<?= $modal_cargo_id ?>-nome">Nome do cargo</label>
                                            <input id="<?= $modal_cargo_id ?>-nome" type="text" name="nome_cargo" class="form-control mb-3" maxlength="100" required value="<?= htmlspecialchars($cargo['nome'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="ativo" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch" name="ativo" value="1" id="<?= $modal_cargo_id ?>-ativo" <?= (int)$cargo['ativo'] === 1 ? 'checked' : '' ?>>
                                                <label class="form-check-label fw-semibold" for="<?= $modal_cargo_id ?>-ativo">Cargo ativo</label>
                                            </div>
                                    </div>
                                    <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                                            <button type="submit" class="btn btn-plus rounded-pill px-4">Salvar cargo</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="modal fade" id="modal-novo-cargo" tabindex="-1" aria-labelledby="modal-novo-cargo-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="cargo_id" value="0">
                <input type="hidden" name="salvar_cargo" value="1">
                <div class="modal-header">
                        <h5 class="modal-title" id="modal-novo-cargo-titulo">Adicionar cargo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                        <label for="novo-nome-cargo" class="form-label">Nome do cargo</label>
                        <input id="novo-nome-cargo" type="text" name="nome_cargo" class="form-control" maxlength="100" required placeholder="Ex.: Coordenador de Operações">
                        <p class="small text-muted mt-3 mb-0">Após criar o cargo, atribua os acessos desejados nos cards acima.</p>
                </div>
                <div class="modal-footer">
                        <button type="button" class="btn btn-outline-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-plus rounded-pill px-4"><i class="bi bi-plus-circle me-1"></i>Criar cargo</button>
                </div>
            </form>
        </div>
    </div>

    <section class="card card-custom mb-4">
        <div class="card-header border-0 px-4 pt-4 pb-3">
            <h4 class="section-heading fw-bold mb-1"><i class="bi bi-grid-3x3-gap me-2"></i>Módulos do sistema</h4>
            <p class="text-muted small mb-0">Abra um módulo para escolher os acessos autorizados e configurar sua navegação.</p>
        </div>
        <div class="card-body px-4 pt-3">
            <?php if ($modulos_admin === []): ?>
                <div class="alert alert-warning rounded-3 mb-0">Nenhum módulo cadastrado.</div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                    <?php foreach ($modulos_admin as $modulo): ?>
                        <?php
                            $modulo_id_html = (int)$modulo['id'];
                            $grupos_modulo = $grupos_modulos[$modulo_id_html] ?? [];
                            $links_modulo = $links_modulos[$modulo_id_html] ?? [];
                            $modal_modulo_id = 'modal-modulo-' . $modulo_id_html;
                        ?>
                        <div class="col">
                            <article class="module-card p-3 h-100">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <h5 class="module-card-title mb-1"><?= htmlspecialchars($modulo['nome'], ENT_QUOTES, 'UTF-8') ?></h5>
                                    <span class="badge rounded-pill <?= (int)$modulo['ativo'] === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= (int)$modulo['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                                    </span>
                                </div>
                                <div class="small text-muted mb-2"><?= count($grupos_modulo) ?> acesso(s) autorizado(s)</div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($grupos_modulo as $grupo_modulo): ?>
                                        <span class="badge rounded-pill module-group-badge"><?= htmlspecialchars($grupos_acesso[$grupo_modulo] ?? $grupo_modulo, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endforeach; ?>
                                    <?php if ($grupos_modulo === []): ?>
                                        <span class="small text-muted">Nenhum acesso configurado</span>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="btn btn-outline-light btn-sm rounded-pill mt-3" data-bs-toggle="modal" data-bs-target="#<?= $modal_modulo_id ?>">
                                    <i class="bi bi-sliders me-1"></i>Configurar módulo
                                </button>
                            </article>
                        </div>
                        <div class="modal fade" id="<?= $modal_modulo_id ?>" tabindex="-1" aria-labelledby="<?= $modal_modulo_id ?>-titulo" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
                                <form class="modal-content" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="salvar_modulo" value="1">
                                    <input type="hidden" name="modulo_id" value="<?= $modulo_id_html ?>">
                                    <div class="modal-header">
                                            <div>
                                                <h5 class="modal-title" id="<?= $modal_modulo_id ?>-titulo"><?= htmlspecialchars($modulo['nome'], ENT_QUOTES, 'UTF-8') ?></h5>
                                                <div class="small text-muted">Defina os acessos que poderão utilizar este módulo.</div>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                                    </div>
                                    <div class="modal-body">
                                            <input type="hidden" name="ativo" value="0">
                                            <div class="form-check form-switch mb-4">
                                                <input class="form-check-input" type="checkbox" role="switch" name="ativo" value="1" id="<?= $modal_modulo_id ?>-ativo" <?= (int)$modulo['ativo'] === 1 ? 'checked' : '' ?>>
                                                <label class="form-check-label fw-semibold" for="<?= $modal_modulo_id ?>-ativo">Módulo ativo</label>
                                                <div class="small text-muted">Módulos inativos não aparecem no menu e bloqueiam o acesso direto.</div>
                                            </div>

                                            <fieldset class="mb-4">
                                                <legend class="section-heading fs-6 fw-bold mb-2">Acessos autorizados</legend>
                                                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-2">
                                                    <?php foreach ($grupos_acesso as $grupo => $rotulo): ?>
                                                        <?php $id_acesso_modulo = $modal_modulo_id . '-acesso-' . $grupo; ?>
                                                        <div class="col">
                                                            <label class="permission-tile d-flex align-items-center gap-2" for="<?= $id_acesso_modulo ?>">
                                                                <input class="form-check-input mt-0" type="checkbox" name="acessos[]" value="<?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?>" id="<?= $id_acesso_modulo ?>" <?= in_array($grupo, $grupos_modulo, true) ? 'checked' : '' ?>>
                                                                <span><?= htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8') ?></span>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                <div class="small text-muted mt-2">Os demais cargos precisam de pelo menos um dos acessos selecionados. Cargos mestres mantêm o acesso administrativo definido pelo sistema.</div>
                                            </fieldset>

                                            <?php if ($links_modulo !== []): ?>
                                                <div class="border-top pt-3">
                                                    <div class="section-heading fw-bold mb-2">Disposição no painel de navegação</div>
                                                    <div class="d-flex flex-column gap-2">
                                                        <?php foreach ($links_modulo as $link_modulo): ?>
                                                            <?php
                                                                $id_link = (int)$link_modulo['id'];
                                                                $secao_link = (string)$link_modulo['secao'];
                                                                if (!array_key_exists($secao_link, $secoes_navegacao)) {
                                                                    $secao_link = 'Operacional';
                                                                }
                                                                $ordem_link = (int)$link_modulo['ordem_disposicao'];
                                                            ?>
                                                            <div class="row g-2 align-items-center nav-link-layout">
                                                                <div class="col-12 col-lg-5">
                                                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($link_modulo['nome'], ENT_QUOTES, 'UTF-8') ?></div>
                                                                    <div class="small text-muted text-break"><?= htmlspecialchars($link_modulo['url'], ENT_QUOTES, 'UTF-8') ?></div>
                                                                </div>
                                                                <div class="col-8 col-lg-5">
                                                                    <label class="visually-hidden" for="<?= $modal_modulo_id ?>-link-secao-<?= $id_link ?>">Seção</label>
                                                                    <select id="<?= $modal_modulo_id ?>-link-secao-<?= $id_link ?>" name="links[<?= $id_link ?>][secao]" class="form-select form-select-sm">
                                                                        <?php foreach ($secoes_navegacao as $nome_secao => $ordem_secao): ?>
                                                                            <option value="<?= htmlspecialchars($nome_secao, ENT_QUOTES, 'UTF-8') ?>" <?= $secao_link === $nome_secao ? 'selected' : '' ?>><?= htmlspecialchars($nome_secao, ENT_QUOTES, 'UTF-8') ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="col-4 col-lg-2">
                                                                    <label class="visually-hidden" for="<?= $modal_modulo_id ?>-link-ordem-<?= $id_link ?>">Ordem</label>
                                                                    <input id="<?= $modal_modulo_id ?>-link-ordem-<?= $id_link ?>" type="number" name="links[<?= $id_link ?>][ordem]" class="form-control form-control-sm" min="1" max="999" required value="<?= $ordem_link > 0 ? $ordem_link : 10 ?>">
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                    </div>
                                    <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                                            <button type="submit" class="btn btn-plus rounded-pill px-4"><i class="bi bi-check2 me-1"></i>Salvar módulo</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card card-custom overflow-hidden">
        <div class="card-header border-0 px-4 pt-4 pb-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h4 class="section-heading fw-bold mb-1"><i class="bi bi-people me-2"></i>Usuários</h4>
                <p class="text-muted small mb-0">Gerencie contas, cargos, status e informações de segurança.</p>
            </div>
        </div>
        <div class="card-body pt-0">
            <div class="dp-filter-panel mb-3">
                <div class="row g-2">
                    <div class="col-md-9">
                        <label for="filtroUsuario" class="visually-hidden">Buscar usuário</label>
                        <input id="filtroUsuario" type="search" class="form-control" placeholder="Buscar por nome, matrícula ou cargo">
                    </div>
                    <div class="col-md-3">
                        <label for="filtroStatusUsuario" class="visually-hidden">Filtrar status</label>
                        <select id="filtroStatusUsuario" class="form-select">
                            <option value="">Todos os status</option>
                            <option value="Ativo">Ativos</option>
                            <option value="Inativo">Inativos</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="row g-3" id="listaUsuarios">
                <?php
                $usuarios->data_seek(0);
                while ($usuario_form = $usuarios->fetch_assoc()):
                    $usuario_id = (int)$usuario_form['id'];
                ?>
                    <form id="usuario-<?= $usuario_id ?>" method="POST" class="d-none">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" value="<?= $usuario_id ?>">
                    </form>
                <?php endwhile; ?>
                <?php $usuarios->data_seek(0); ?>
                <?php while ($u = $usuarios->fetch_assoc()):
                    $usuario_id = (int)$u['id'];
                    $form_usuario = 'usuario-' . $usuario_id;
                    $status_usuario = (string)($u['status_conta'] ?? 'Inativo');
                    $status_ativo = $status_usuario === 'Ativo';
                    $bloqueado = (($u['status_bloqueio'] ?? '') !== 'ativo' || !$status_ativo);
                    $nome_usuario = (string)($u['nome_completo'] ?? '');
                    $matricula_usuario = (string)($u['matricula'] ?? '');
                    $funcao_usuario = (string)($u['funcao'] ?? '');
                    $termo_busca = htmlspecialchars(
                        $nome_usuario . ' ' . $matricula_usuario . ' ' . $funcao_usuario,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                ?>
                    <div class="col-md-6 col-xl-4 user-item" data-search="<?= $termo_busca ?>" data-status="<?= htmlspecialchars($status_usuario, ENT_QUOTES, 'UTF-8') ?>">
                        <article class="employee-card p-3 <?= $bloqueado ? 'is-blocked' : '' ?>">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if (!empty($u['foto_perfil'])): ?>
                                    <img class="employee-avatar" src="<?= htmlspecialchars('../perfil/img/' . $u['foto_perfil'], ENT_QUOTES, 'UTF-8') ?>" alt="Foto de <?= htmlspecialchars($nome_usuario, ENT_QUOTES, 'UTF-8') ?>">
                                <?php else: ?>
                                    <div class="employee-avatar"><i class="bi bi-person-fill"></i></div>
                                <?php endif; ?>
                                <div class="min-w-0 flex-grow-1">
                                    <label class="visually-hidden" for="usuario-nome-<?= $usuario_id ?>">Nome</label>
                                    <input id="usuario-nome-<?= $usuario_id ?>" form="<?= $form_usuario ?>" type="text" name="nome" class="form-control form-control-sm fw-bold" required value="<?= htmlspecialchars($nome_usuario, ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="employee-meta mt-1">Matrícula: <?= htmlspecialchars($matricula_usuario ?: '---', ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge text-bg-<?= $status_ativo ? 'success' : 'secondary' ?>"><?= htmlspecialchars($status_usuario, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (($u['status_bloqueio'] ?? '') === 'administrativo'): ?>
                                    <span class="badge text-bg-danger badge-security">Bloqueio administrativo</span>
                                <?php elseif ((int)($u['tentativas_erradas'] ?? 0) > 0): ?>
                                    <span class="badge text-bg-warning badge-security">Tentativas: <?= (int)$u['tentativas_erradas'] ?></span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary badge-security">Sem alertas</span>
                                <?php endif; ?>
                            </div>

                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label mb-1" for="usuario-cargo-<?= $usuario_id ?>">Cargo / função</label>
                                    <select id="usuario-cargo-<?= $usuario_id ?>" form="<?= $form_usuario ?>" name="funcao" class="form-select form-select-sm">
                                        <?php foreach ($cargos_ativos as $c): ?>
                                            <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>" <?= $funcao_usuario === $c ? 'selected' : '' ?>><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label mb-1" for="usuario-status-<?= $usuario_id ?>">Status</label>
                                    <select id="usuario-status-<?= $usuario_id ?>" form="<?= $form_usuario ?>" name="status" class="form-select form-select-sm">
                                        <option value="Ativo" <?= $status_ativo ? 'selected' : '' ?>>Ativo</option>
                                        <option value="Inativo" <?= !$status_ativo ? 'selected' : '' ?>>Inativo</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label mb-1" for="usuario-admissao-<?= $usuario_id ?>">Admissão</label>
                                    <input id="usuario-admissao-<?= $usuario_id ?>" form="<?= $form_usuario ?>" type="date" name="data_adm" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($u['data_contratacao'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label mb-1" for="usuario-desligamento-<?= $usuario_id ?>">Desligamento</label>
                                    <input id="usuario-desligamento-<?= $usuario_id ?>" form="<?= $form_usuario ?>" type="date" name="data_dem" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($u['data_desligamento'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>

                            <hr class="employee-divider my-3">
                            <div class="d-flex flex-wrap gap-2">
                                <button form="<?= $form_usuario ?>" type="submit" name="atualizar" class="btn btn-sm btn-success flex-grow-1" title="Salvar alterações"><i class="bi bi-check-lg me-1"></i>Salvar</button>
                                <button form="<?= $form_usuario ?>" type="submit" name="desbloquear" class="btn btn-sm btn-info text-white" title="Desbloquear conta"><i class="bi bi-unlock-fill"></i></button>
                                <button form="<?= $form_usuario ?>" type="submit" name="resetar_senha" class="btn btn-sm btn-warning" onclick="return confirm('Resetar senha para 123456?')" title="Resetar senha"><i class="bi bi-key"></i></button>
                            </div>
                        </article>
                    </div>
                <?php endwhile; ?>
            </div>
            <div class="dp-empty text-center py-5" id="usuariosSemResultado" <?= $total_usuarios > 0 ? 'hidden' : '' ?>>Nenhum usuário corresponde à busca.</div>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('.modal').forEach((modal) => {
        document.body.appendChild(modal);
    });

    const filtroUsuario = document.getElementById('filtroUsuario');
    const filtroStatusUsuario = document.getElementById('filtroStatusUsuario');
    const cartoesUsuario = Array.from(document.querySelectorAll('.user-item'));
    const avisoSemUsuario = document.getElementById('usuariosSemResultado');

    function filtrarUsuarios() {
        const termo = filtroUsuario.value.trim().toLocaleLowerCase('pt-BR');
        const status = filtroStatusUsuario.value;
        let encontrados = 0;

        cartoesUsuario.forEach((cartao) => {
            const correspondeBusca = cartao.dataset.search.toLocaleLowerCase('pt-BR').includes(termo);
            const correspondeStatus = status === '' || cartao.dataset.status === status;
            cartao.hidden = !correspondeBusca || !correspondeStatus;
            if (!cartao.hidden) encontrados++;
        });

        avisoSemUsuario.hidden = encontrados > 0;
    }

    filtroUsuario.addEventListener('input', filtrarUsuarios);
    filtroStatusUsuario.addEventListener('change', filtrarUsuarios);
</script>
</body>
</html>