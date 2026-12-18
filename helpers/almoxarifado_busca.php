<?php

function almoxarifadoBuscarVariacoes(mysqli $conn, string $termo = '', int $limite = 0): array
{
    $limite = max(0, min($limite, 1000));
    $sql = "SELECT p.id AS produto_id, p.nome, p.descricao, p.unidade_medida, p.local_setor,
                   p.codigo_patrimonio, p.codigo_produto, e.id AS estoque_id,
                   e.codigo_ca, e.tamanho, e.quantidade
            FROM almoxarifado_produtos p
            INNER JOIN almoxarifado_estoque e ON e.produto_id = p.id
            WHERE p.status_produto = 'ativo'";

    $termo = trim($termo);
    $stmt = null;
    if ($termo !== '') {
        $sql .= ' AND (p.nome LIKE ? OR e.codigo_ca LIKE ? OR p.codigo_patrimonio LIKE ? OR p.codigo_produto LIKE ?)';
        $busca = '%' . $termo . '%';
        $stmt = $conn->prepare($sql . ' ORDER BY p.nome ASC, e.tamanho ASC, e.codigo_ca ASC' . ($limite > 0 ? ' LIMIT ' . $limite : ''));
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a busca no almoxarifado: ' . $conn->error);
        }
        $stmt->bind_param('ssss', $busca, $busca, $busca, $busca);
    } else {
        $sql .= ' ORDER BY p.nome ASC, e.tamanho ASC, e.codigo_ca ASC';
        if ($limite > 0) {
            $sql .= ' LIMIT ' . $limite;
        }
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar a consulta ao almoxarifado: ' . $conn->error);
        }
    }

    if (!$stmt->execute()) {
        $erro = $stmt->error;
        $stmt->close();
        throw new RuntimeException('Não foi possível consultar os itens do almoxarifado: ' . $erro);
    }

    $result = $stmt->get_result();
    $itens = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    $stmt->close();

    return $itens;
}
