<?php
require_once __DIR__ . '/../cfg/config.php';
require_once __DIR__ . '/../helpers/almoxarifado_busca.php';
header('Content-Type: application/json');

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
if (mb_strlen($q, 'UTF-8') < 2) {
    echo json_encode([]);
    exit;
}

$produtos = [];
foreach (almoxarifadoBuscarVariacoes($conn, $q, 15) as $item) {
    if (!empty($item['codigo_ca']) && $item['codigo_ca'] !== 'N/A') {
        $codigo = 'CA: ' . $item['codigo_ca'];
    } elseif (!empty($item['codigo_patrimonio'])) {
        $codigo = 'PAT: ' . $item['codigo_patrimonio'];
    } else {
        $codigo = 'ID: ' . $item['produto_id'];
    }

    $produtos[] = [
        'id' => $item['produto_id'],
        'descricao' => $item['nome'],
        'local_setor' => $item['local_setor'],
        'codigo_patrimonio' => $item['codigo_patrimonio'],
        'estoque_id' => $item['estoque_id'],
        'codigo_ca' => $item['codigo_ca'],
        'tamanho' => $item['tamanho'],
        'estoque' => $item['quantidade'],
        'codigo' => $codigo,
    ];
}

echo json_encode($produtos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
exit;
