<?php
require_once(__DIR__ . '/../../auth.php');
require_once(__DIR__ . '/../../cfg/config.php');
require_once(__DIR__ . '/aprd_helpers.php');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Método não permitido.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$idx = filter_input(INPUT_GET, 'idx', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador de APRD inválido.');
}
$idx = ($idx !== false && $idx !== null && $idx >= 0) ? $idx : 0;

garantirTabelaAprd($conn);

$stmt = $conn->prepare('SELECT arquivo_path FROM aprd_analises WHERE id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(500);
    exit('Erro ao consultar anexo da APRD.');
}
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || empty($row['arquivo_path'])) {
    http_response_code(404);
    exit('Esta APRD não possui mídia anexada.');
}

$arquivos = decodificarArquivosAprd($row['arquivo_path']);
if (!isset($arquivos[$idx])) {
    http_response_code(404);
    exit('Arquivo solicitado não encontrado.');
}

$caminho = caminhoArquivoAprd((string)$arquivos[$idx]['arquivo']);
if ($caminho === null) {
    http_response_code(404);
    exit('Arquivo de mídia não localizado no armazenamento privado.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string)$finfo->file($caminho);
$permitidos = aprdMimesPermitidos();
if (!isset($permitidos[$mime])) {
    http_response_code(415);
    exit('Formato de mídia não permitido.');
}

$ext = pathinfo($caminho, PATHINFO_EXTENSION);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($caminho));
header('Content-Disposition: inline; filename="aprd-' . $id . '-' . ($idx + 1) . '.' . $ext . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($caminho);
