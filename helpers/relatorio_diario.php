<?php

const RELATORIO_DIARIO_INICIO_CONTRATO = '2025-07-02';

function garantirTabelaRelatorioDiario(mysqli $conn): void
{
    $sql = "CREATE TABLE IF NOT EXISTS relatorios_diarios (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        data_relatorio DATE NOT NULL,
        dados_json LONGTEXT NOT NULL,
        criado_por INT NOT NULL,
        atualizado_por INT NOT NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_relatorios_diarios_data (data_relatorio),
        KEY idx_relatorios_diarios_atualizado (atualizado_em)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sql)) {
        error_log('Não foi possível criar a tabela relatorios_diarios: ' . $conn->error);
        throw new RuntimeException('Não foi possível preparar o armazenamento do Relatório Diário.');
    }

    $sqlRevisoes = "CREATE TABLE IF NOT EXISTS relatorios_diarios_revisoes (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        relatorio_id INT UNSIGNED NOT NULL,
        numero_revisao INT UNSIGNED NOT NULL,
        dados_json LONGTEXT NOT NULL,
        revisado_por INT NOT NULL,
        revisado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_relatorios_diarios_revisao_numero (relatorio_id, numero_revisao),
        KEY idx_relatorios_diarios_revisao_data (relatorio_id, revisado_em),
        CONSTRAINT fk_relatorios_diarios_revisoes_relatorio
            FOREIGN KEY (relatorio_id) REFERENCES relatorios_diarios (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sqlRevisoes)) {
        error_log('Não foi possível criar a tabela relatorios_diarios_revisoes: ' . $conn->error);
        throw new RuntimeException('Não foi possível preparar o histórico de revisões do Relatório Diário.');
    }
}

function dataRelatorioDiarioValida(string $data): bool
{
    $dataObj = DateTime::createFromFormat('!Y-m-d', $data);
    return $dataObj !== false && $dataObj->format('Y-m-d') === $data;
}

function buscarFuncionariosRelatorioDiario(mysqli $conn, string $data): array
{
    $sql = "SELECT id, matricula, nome_completo, funcao
            FROM usuarios
            WHERE visibilidade <> 'fantasma'
              AND status_conta IN ('Ativo', 'Inativo')
              AND COALESCE(data_contratacao, DATE(data_criacao)) <= ?
              AND (data_desligamento IS NULL OR data_desligamento >= ?)
              AND (status_conta = 'Ativo' OR data_desligamento IS NOT NULL)
            ORDER BY nome_completo ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível consultar os funcionários do relatório.');
    }

    $stmt->bind_param('ss', $data, $data);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível carregar os funcionários do relatório.');
    }

    $result = $stmt->get_result();
    $funcionarios = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $funcionarios;
}

function buscarVeiculosRelatorioDiario(mysqli $conn, string $data): array
{
    $sql = "SELECT id, prefixo, modelo, placa, data_cadastro, data_devolucao_locadora
            FROM frota_alugada
            WHERE DATE(data_cadastro) <= ?
              AND (
                    status_veiculo <> 'Devolvido'
                    OR (data_devolucao_locadora IS NOT NULL AND DATE(data_devolucao_locadora) >= ?)
              )
            ORDER BY prefixo ASC, modelo ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível consultar os veículos do relatório.');
    }

    $stmt->bind_param('ss', $data, $data);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível carregar os veículos do relatório.');
    }

    $result = $stmt->get_result();
    $veiculos = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $veiculos;
}

function buscarRelatorioDiario(mysqli $conn, string $data): ?array
{
    $sql = "SELECT relatorio.dados_json,
                   (
                       SELECT COUNT(*)
                       FROM relatorios_diarios AS anterior
                       WHERE anterior.criado_em < relatorio.criado_em
                          OR (anterior.criado_em = relatorio.criado_em AND anterior.id <= relatorio.id)
                   ) AS numero_controle
            FROM relatorios_diarios AS relatorio
            WHERE relatorio.data_relatorio = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível consultar o relatório salvo.');
    }

    $stmt->bind_param('s', $data);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível carregar o relatório salvo.');
    }

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return null;
    }

    $dados = json_decode($row['dados_json'], true);
    if (!is_array($dados)) {
        error_log('JSON inválido no Relatório Diário de ' . $data);
        throw new RuntimeException('Os dados do relatório salvo estão inválidos.');
    }

    return [
        'numero_controle' => (int)$row['numero_controle'],
        'dados' => $dados,
    ];
}

function listarRelatoriosDiarios(mysqli $conn): array
{
    $sql = "SELECT relatorio.id,
                   relatorio.data_relatorio,
                   (
                       SELECT COUNT(*)
                       FROM relatorios_diarios_revisoes AS revisao
                       WHERE revisao.relatorio_id = relatorio.id
                   ) AS total_revisoes
            FROM relatorios_diarios AS relatorio
            ORDER BY relatorio.criado_em ASC, relatorio.id ASC";
    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException('Não foi possível listar os Relatórios Diários.');
    }

    $relatorios = $result->fetch_all(MYSQLI_ASSOC);
    foreach ($relatorios as $indice => &$relatorio) {
        $relatorio['numero_controle'] = $indice + 1;
    }
    unset($relatorio);
    return array_reverse($relatorios);
}

function listarRevisoesRelatorioDiario(mysqli $conn, string $data): array
{
    $sql = "SELECT revisao.numero_revisao,
                   revisao.revisado_por,
                   revisao.revisado_em,
                   COALESCE(usuario.nome_completo, CONCAT('Usuário #', revisao.revisado_por)) AS editor
            FROM relatorios_diarios_revisoes AS revisao
            INNER JOIN relatorios_diarios AS relatorio ON relatorio.id = revisao.relatorio_id
            LEFT JOIN usuarios AS usuario ON usuario.id = revisao.revisado_por
            WHERE relatorio.data_relatorio = ?
            ORDER BY revisao.numero_revisao DESC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível consultar as revisões do relatório.');
    }

    $stmt->bind_param('s', $data);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível carregar as revisões do relatório.');
    }

    $result = $stmt->get_result();
    $revisoes = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $revisoes;
}

function buscarRevisaoRelatorioDiario(mysqli $conn, string $data, int $numeroRevisao): ?array
{
    $sql = "SELECT revisao.dados_json,
                   revisao.numero_revisao,
                   revisao.revisado_por,
                   revisao.revisado_em,
                   COALESCE(usuario.nome_completo, CONCAT('Usuário #', revisao.revisado_por)) AS editor
            FROM relatorios_diarios_revisoes AS revisao
            INNER JOIN relatorios_diarios AS relatorio ON relatorio.id = revisao.relatorio_id
            LEFT JOIN usuarios AS usuario ON usuario.id = revisao.revisado_por
            WHERE relatorio.data_relatorio = ?
              AND revisao.numero_revisao = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Não foi possível consultar a revisão do relatório.');
    }

    $stmt->bind_param('si', $data, $numeroRevisao);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível carregar a revisão do relatório.');
    }

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return null;
    }

    $dados = json_decode($row['dados_json'], true);
    if (!is_array($dados)) {
        error_log('JSON inválido na revisão ' . $numeroRevisao . ' do Relatório Diário de ' . $data);
        throw new RuntimeException('Os dados da revisão do relatório estão inválidos.');
    }

    return [
        'numero_revisao' => (int)$row['numero_revisao'],
        'revisado_por' => (int)$row['revisado_por'],
        'revisado_em' => (string)$row['revisado_em'],
        'editor' => (string)$row['editor'],
        'dados' => $dados,
    ];
}

function salvarRelatorioDiario(mysqli $conn, string $data, array $dados, int $usuarioId): void
{
    try {
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException('Não foi possível serializar os dados do relatório.', 0, $exception);
    }

    if (!$conn->begin_transaction()) {
        throw new RuntimeException('Não foi possível iniciar o salvamento do relatório.');
    }

    try {
        $stmt = $conn->prepare('SELECT id, dados_json FROM relatorios_diarios WHERE data_relatorio = ? LIMIT 1 FOR UPDATE');
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar o salvamento do relatório.');
        }
        $stmt->bind_param('s', $data);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível consultar o relatório existente.');
        }
        $relatorioExistente = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($relatorioExistente) {
            $relatorioId = (int)$relatorioExistente['id'];
            $stmt = $conn->prepare('SELECT COALESCE(MAX(numero_revisao), 0) + 1 AS proxima_revisao FROM relatorios_diarios_revisoes WHERE relatorio_id = ?');
            if (!$stmt) {
                throw new RuntimeException('Não foi possível preparar o histórico de revisões.');
            }
            $stmt->bind_param('i', $relatorioId);
            if (!$stmt->execute()) {
                $stmt->close();
                throw new RuntimeException('Não foi possível numerar a revisão do relatório.');
            }
            $numeroRevisao = (int)$stmt->get_result()->fetch_assoc()['proxima_revisao'];
            $stmt->close();

            $stmt = $conn->prepare('INSERT INTO relatorios_diarios_revisoes (relatorio_id, numero_revisao, dados_json, revisado_por) VALUES (?, ?, ?, ?)');
            if (!$stmt) {
                throw new RuntimeException('Não foi possível preparar o registro da revisão.');
            }
            $dadosAnteriores = (string)$relatorioExistente['dados_json'];
            $stmt->bind_param('iisi', $relatorioId, $numeroRevisao, $dadosAnteriores, $usuarioId);
            if (!$stmt->execute()) {
                $stmt->close();
                throw new RuntimeException('Não foi possível registrar a revisão do relatório.');
            }
            $stmt->close();

            $stmt = $conn->prepare('UPDATE relatorios_diarios SET dados_json = ?, atualizado_por = ?, atualizado_em = CURRENT_TIMESTAMP WHERE id = ?');
            if (!$stmt) {
                throw new RuntimeException('Não foi possível preparar a atualização do relatório.');
            }
            $stmt->bind_param('sii', $json, $usuarioId, $relatorioId);
        } else {
            $stmt = $conn->prepare('INSERT INTO relatorios_diarios (data_relatorio, dados_json, criado_por, atualizado_por) VALUES (?, ?, ?, ?)');
            if (!$stmt) {
                throw new RuntimeException('Não foi possível preparar o salvamento do relatório.');
            }
            $stmt->bind_param('ssii', $data, $json, $usuarioId, $usuarioId);
        }

        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível salvar o Relatório Diário.');
        }
        $stmt->close();
        if (!$conn->commit()) {
            throw new RuntimeException('Não foi possível confirmar o salvamento do relatório.');
        }
    } catch (Throwable $exception) {
        $conn->rollback();
        if ($exception instanceof RuntimeException) {
            throw $exception;
        }
        throw new RuntimeException('Não foi possível salvar o Relatório Diário.', 0, $exception);
    }
}

function escaparRelatorioDiario($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}
