<?php
require_once('../auth.php');
require_once('../helpers/formularios.php');

formulariosGarantirTabelas($conn);
$anexoId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$anexoId = $anexoId === false ? 0 : (int)$anexoId;
if ($anexoId < 1) {
    http_response_code(404);
    exit('Anexo não encontrado.');
}

$stmt = $conn->prepare('SELECT a.*,r.id AS formulario_id FROM formularios_anexos a JOIN formularios_registros r ON r.id=a.formulario_id WHERE a.id=? LIMIT 1');
$stmt->bind_param('i', $anexoId);
$stmt->execute();
$anexo = $stmt->get_result()->fetch_assoc();
if (!$anexo) {
    http_response_code(404);
    exit('Anexo não encontrado.');
}
$diretorio = realpath(__DIR__ . '/uploads');
$caminho = $diretorio === false ? false : realpath($diretorio . DIRECTORY_SEPARATOR . $anexo['nome_armazenado']);
if ($diretorio === false || $caminho === false || strpos($caminho, $diretorio . DIRECTORY_SEPARATOR) !== 0 || !is_file($caminho)) {
    http_response_code(404);
    exit('O arquivo do anexo não está disponível.');
}

$nomeAscii = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$anexo['nome_original']);
header('Content-Type: ' . $anexo['mime_type']);
header('Content-Length: ' . (string)filesize($caminho));
header('Content-Disposition: attachment; filename="' . ($nomeAscii ?: 'anexo') . '"; filename*=UTF-8\'\'' . rawurlencode((string)$anexo['nome_original']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($caminho);
