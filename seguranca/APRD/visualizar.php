<?php
require_once(__DIR__ . '/../../auth.php');
require_once(__DIR__ . '/../../cfg/config.php');
require_once(__DIR__ . '/aprd_helpers.php');

garantirTabelaAprd($conn);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador de APRD inválido.');
}

$stmt = $conn->prepare('SELECT id, analise_json, relatorio_html, arquivo_path, data_cadastro FROM aprd_analises WHERE id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(500);
    exit('Erro ao consultar relatório APRD.');
}
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    exit('Relatório APRD não encontrado.');
}

$analise = json_decode((string)$row['analise_json'], true);
if (!is_array($analise)) {
    $analise = [];
}
$arquivos = decodificarArquivosAprd($row['arquivo_path'] ?? null);
$cadastro = date('d/m/Y H:i', strtotime((string)$row['data_cadastro']));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SESMT | Relatório APRD #<?= (int)$id ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="../../img/Plusmineral.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --ink:#0D1117; --slate:#1A2233; --ore:#C8A96E; --mist:#8899AA; --cloud:#CDD5E0; --white:#F0F4F8; --line:rgba(200,169,110,.18); }
        body { margin:0; min-height:100vh; background:var(--ink); color:var(--cloud); font-family:'Barlow',sans-serif; }
        .topbar { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; padding:.8rem 2rem; background:var(--slate); border-bottom:1px solid var(--line); }
        .brand { display:flex; align-items:center; gap:.7rem; }
        .brand strong { color:var(--ore); font:700 1.55rem/1 'Barlow Condensed',sans-serif; letter-spacing:.08em; }
        .brand span { padding-left:.7rem; border-left:1px solid var(--line); color:var(--mist); font:600 .78rem 'Barlow Condensed',sans-serif; letter-spacing:.14em; text-transform:uppercase; }
        .btn-nav { display:inline-flex; align-items:center; gap:.4rem; padding:.45rem .8rem; border:1px solid var(--line); border-radius:4px; color:var(--cloud); background:transparent; font:600 .76rem 'Barlow Condensed',sans-serif; letter-spacing:.08em; text-decoration:none; text-transform:uppercase; cursor:pointer; }
        .btn-nav:hover { color:var(--ore); border-color:var(--ore); }
        .btn-nav.primary { color:var(--ink); background:var(--ore); border-color:var(--ore); }
        main { max-width:1200px; margin:auto; padding:1.5rem 1.25rem 3rem; }
        .panel { background:var(--slate); border:1px solid var(--line); border-radius:8px; overflow:hidden; }
        #iframeRelatorio { width:100%; min-height:78vh; border:0; background:#fff; display:block; }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand"><strong>SIGM</strong><span>Relatório APRD #<?= (int)$id ?></span></div>
    <nav class="d-flex flex-wrap gap-2">
        <?php foreach ($arquivos as $idx => $arq):
            $rotuloArq = !empty($arq['lado']) ? $arq['lado'] : 'Mídia ' . ((int)$idx + 1);
        ?>
            <a href="ver_midia.php?id=<?= (int)$id ?>&idx=<?= (int)$idx ?>" target="_blank" rel="noopener noreferrer" class="btn-nav">
                <i class="bi bi-paperclip"></i> <?= aprdEscapar($rotuloArq) ?>
            </a>
        <?php endforeach; ?>
        <button type="button" id="btn-imprimir" class="btn-nav"><i class="bi bi-printer"></i> Imprimir</button>
        <a href="historico.php" class="btn-nav"><i class="bi bi-clipboard-data"></i> Histórico</a>
        <a href="index.php" class="btn-nav primary"><i class="bi bi-plus-lg"></i> Nova APRD</a>
    </nav>
</header>

<main>
    <div class="mb-3">
        <?php
        $tipoDocVis = aprdNormalizarTipoDocumento($analise['tipo_documento'] ?? 'APRD');
        $audNomeVis = trim((string)($analise['auditor']['nome'] ?? ''));
        $audMatVis = trim((string)($analise['auditor']['matricula'] ?? ''));
        ?>
        <div class="small text-uppercase fw-bold" style="color:var(--ore);">
            <span class="badge bg-warning bg-opacity-25 text-warning me-1"><?= aprdEscapar($tipoDocVis) ?></span>
            Registrado em <?= aprdEscapar($cadastro) ?>
            <?php if ($audNomeVis !== ''): ?>
                · Auditado por <?= aprdEscapar($audNomeVis . ($audMatVis !== '' ? ' (Mat. ' . $audMatVis . ')' : '')) ?>
            <?php endif; ?>
        </div>
        <h1 class="h4 text-white mb-0">
            <?= aprdEscapar(($analise['servico'] ?? '') ?: 'APRD #' . $id) ?>
        </h1>
    </div>

    <div class="panel">
        <iframe id="iframeRelatorio" title="Relatório técnico APRD" srcdoc="<?= aprdEscapar($row['relatorio_html']) ?>"></iframe>
    </div>
</main>

<script>
const iframe = document.getElementById('iframeRelatorio');
iframe.addEventListener('load', () => {
    try {
        const h = iframe.contentDocument.body.scrollHeight;
        if (h > 400) iframe.style.height = (h + 40) + 'px';
    } catch (_) {}
});
document.getElementById('btn-imprimir').addEventListener('click', () => {
    if (iframe.contentWindow) {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    }
});
</script>
</body>
</html>
