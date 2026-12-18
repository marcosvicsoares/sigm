<?php
require_once(__DIR__ . '/../auth.php');
require_once(__DIR__ . '/../helpers/relatorio_diario.php');

$cargoUsuario = (string)($_SESSION['funcao'] ?? '');
$cargosPermitidos = array_merge(
    $acesso_gerencial ?? [],
    $acesso_supervisao ?? []
);
if (!in_array($cargoUsuario, $cargosPermitidos, true)) {
    http_response_code(403);
    exit('Acesso não autorizado ao Relatório Diário.');
}

try {
    garantirTabelaRelatorioDiario($conn);
    $relatorios = listarRelatoriosDiarios($conn);
    $dataHistoricoSelecionado = null;
    $revisoesSelecionadas = [];
    if (array_key_exists('data', $_GET)) {
        $dataIndicada = $_GET['data'];
        if (!is_string($dataIndicada) || !dataRelatorioDiarioValida($dataIndicada)) {
            http_response_code(400);
            exit('Data do relatório inválida.');
        }

        foreach ($relatorios as $relatorio) {
            if ((string)$relatorio['data_relatorio'] === $dataIndicada) {
                $dataHistoricoSelecionado = $dataIndicada;
                break;
            }
        }
        if ($dataHistoricoSelecionado === null) {
            http_response_code(404);
            exit('Relatório não encontrado.');
        }
        $revisoesSelecionadas = listarRevisoesRelatorioDiario($conn, $dataHistoricoSelecionado);
    }
} catch (RuntimeException $exception) {
    error_log('Relatório Diário: ' . $exception->getMessage());
    http_response_code(500);
    exit(escaparRelatorioDiario($exception->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico de Relatórios | SIGM</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../img/Plusmineral.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --ore:#C8A96E; --ore-dk:#A07840; --ink:#0D1117; --slate:#1A2233;
            --steel:#263248; --mist:#8899AA; --cloud:#CDD5E0; --white:#F0F4F8;
            --line:rgba(200,169,110,.15);
        }
        body { position:relative; min-height:100vh; background:#111827; color:var(--cloud); font-family:'Barlow',sans-serif; font-size:14px; }
        body::before { content:''; position:fixed; inset:0; pointer-events:none; z-index:0; background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,.018) 39px,rgba(255,255,255,.018) 40px),repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,.018) 39px,rgba(255,255,255,.018) 40px); }
        .page-wrap { position:relative; z-index:1; max-width:1100px; }
        .heading,.panel { background:var(--slate); color:var(--cloud); border:1px solid var(--line); border-radius:12px; }
        .heading h1 { color:var(--ore); font-family:'Barlow Condensed',sans-serif; font-size:1.8rem; font-weight:700; }
        .panel { border-radius:10px; box-shadow:0 2px 12px rgba(0,0,0,.18); }
        .section-heading { color:var(--ore); border-bottom:1px solid var(--line); padding-bottom:.5rem; }
        .table { --bs-table-color:var(--cloud); --bs-table-bg:transparent; --bs-table-border-color:rgba(255,255,255,.07); --bs-table-hover-bg:rgba(200,169,110,.04); }
        .table>:not(caption)>*>* { background-color:transparent; color:var(--cloud); }
        .table thead th { background:var(--steel)!important; color:var(--mist); border-color:var(--line); }
        .form-control { background:var(--steel); border-color:rgba(200,169,110,.22); color:var(--white); }
        .form-control:focus { background:var(--steel); border-color:var(--ore); color:var(--white); box-shadow:0 0 0 .2rem rgba(200,169,110,.14); }
        .form-control::placeholder { color:var(--mist); }
        .btn-ore { border:1px solid var(--ore); background:var(--ore); color:var(--ink); font-weight:700; }
        .btn-ore:hover { border-color:var(--ore-dk); background:var(--ore-dk); color:var(--ink); }
        .btn-outline-ore { border:1px solid rgba(200,169,110,.35); background:transparent; color:var(--ore); }
        .btn-outline-ore:hover { border-color:var(--ore); background:rgba(200,169,110,.1); color:var(--ore); }
        .btn-outline-light { color:var(--cloud); }
        .text-muted { color:var(--mist)!important; }
        .modal-content { background:var(--slate); color:var(--cloud); border:1px solid var(--line); }
        .modal-header,.modal-footer { border-color:var(--line); }
        .modal-iframe { display:block; width:100%; height:min(76vh, 900px); border:0; background:#fff; }
        @media (max-width:575.98px) { .modal-iframe { height:76vh; } }
    </style>
</head>
<body>
<main class="container page-wrap py-4">
    <header class="heading p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="mb-1"><i class="bi bi-clock-history me-2"></i>Histórico de relatórios</h1>
            <div class="opacity-75">Consulte e abra os relatórios diários já salvos.</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-ore" href="index.php"><i class="bi bi-plus-lg me-1"></i>Novo relatório</a>
            <a class="btn btn-outline-light" href="../dashboard.php"><i class="bi bi-arrow-left me-1"></i>Voltar ao painel</a>
        </div>
    </header>

    <section class="panel card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h2 class="section-heading h5 mb-0 flex-grow-1">Relatórios salvos</h2>
                <?php if ($relatorios): ?>
                    <label class="visually-hidden" for="filtro-historico">Filtrar histórico</label>
                    <div class="input-group" style="max-width:300px">
                        <span class="input-group-text bg-transparent text-muted border-secondary"><i class="bi bi-search"></i></span>
                        <input class="form-control" type="search" id="filtro-historico" placeholder="Filtrar por data ou controle">
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($relatorios): ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="tabela-historico">
                        <thead>
                            <tr><th>Nº de controle</th><th>Data do relatório</th><th class="text-end">Ações</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($relatorios as $relatorio): ?>
                            <?php $dataRelatorio = (string)$relatorio['data_relatorio']; ?>
                            <tr>
                                <td><?= (int)$relatorio['numero_controle'] ?></td>
                                <td><?= escaparRelatorioDiario(date('d/m/Y', strtotime($dataRelatorio))) ?></td>
                                <td class="text-end text-nowrap">
                                    <button
                                        class="btn btn-sm btn-outline-ore js-abrir-relatorio"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalRelatorio"
                                        data-report-url="index.php?data=<?= rawurlencode($dataRelatorio) ?>&amp;modal=1"
                                        data-report-date="<?= escaparRelatorioDiario(date('d/m/Y', strtotime($dataRelatorio))) ?>"
                                    ><i class="bi bi-eye me-1"></i>Abrir relatório</button>
                                    <?php if ((int)$relatorio['total_revisoes'] > 0): ?>
                                        <a class="btn btn-sm btn-outline-ore ms-1" href="historico.php?data=<?= rawurlencode($dataRelatorio) ?>">
                                            <i class="bi bi-clock-history me-1"></i>Revisões (<?= (int)$relatorio['total_revisoes'] ?>)
                                        </a>
                                    <?php endif; ?>
                                    <a class="btn btn-sm btn-outline-light ms-1" href="index.php?data=<?= rawurlencode($dataRelatorio) ?>&amp;editar=1">
                                        <i class="bi bi-pencil me-1"></i>Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p id="historico-vazio" class="text-muted text-center py-4 mb-0 d-none">Nenhum relatório corresponde à busca.</p>
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                    Ainda não há relatórios salvos.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($dataHistoricoSelecionado !== null): ?>
        <section class="panel card mt-4" id="historico-revisoes">
            <div class="card-body p-4">
                <h2 class="section-heading h5">Revisões do relatório de <?= escaparRelatorioDiario(date('d/m/Y', strtotime($dataHistoricoSelecionado))) ?></h2>
                <?php if ($revisoesSelecionadas): ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Revisão</th><th>Registrada em</th><th>Editado por</th><th class="text-end">Ação</th></tr></thead>
                            <tbody>
                            <?php foreach ($revisoesSelecionadas as $revisao): ?>
                                <tr>
                                    <td><?= (int)$revisao['numero_revisao'] ?></td>
                                    <td><?= escaparRelatorioDiario(date('d/m/Y H:i', strtotime($revisao['revisado_em']))) ?></td>
                                    <td><?= escaparRelatorioDiario($revisao['editor']) ?></td>
                                    <td class="text-end">
                                        <button
                                            class="btn btn-sm btn-outline-ore"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalRelatorio"
                                            data-report-url="index.php?data=<?= rawurlencode($dataHistoricoSelecionado) ?>&amp;revisao=<?= (int)$revisao['numero_revisao'] ?>&amp;modal=1"
                                            data-report-date="<?= escaparRelatorioDiario(date('d/m/Y', strtotime($dataHistoricoSelecionado))) ?> — Revisão <?= (int)$revisao['numero_revisao'] ?>"
                                        ><i class="bi bi-eye me-1"></i>Abrir versão</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">Este relatório ainda não possui revisões salvas.</p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<div class="modal fade" id="modalRelatorio" tabindex="-1" aria-labelledby="modalRelatorioTitulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalRelatorioTitulo">Relatório diário</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body p-0">
                <iframe class="modal-iframe" id="visualizador-relatorio" title="Visualização do relatório"></iframe>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modalRelatorio = document.getElementById('modalRelatorio');
const visualizadorRelatorio = document.getElementById('visualizador-relatorio');
modalRelatorio.addEventListener('show.bs.modal', function (event) {
    const botao = event.relatedTarget;
    visualizadorRelatorio.src = botao.dataset.reportUrl;
    document.getElementById('modalRelatorioTitulo').textContent = 'Relatório diário — ' + botao.dataset.reportDate;
});
modalRelatorio.addEventListener('hidden.bs.modal', function () {
    visualizadorRelatorio.src = 'about:blank';
});
const filtroHistorico = document.getElementById('filtro-historico');
if (filtroHistorico) {
    filtroHistorico.addEventListener('input', function () {
        const termo = filtroHistorico.value.trim().toLocaleLowerCase('pt-BR');
        let linhasVisiveis = 0;
        document.querySelectorAll('#tabela-historico tbody tr').forEach(function (linha) {
            const corresponde = linha.textContent.toLocaleLowerCase('pt-BR').includes(termo);
            linha.classList.toggle('d-none', !corresponde);
            if (corresponde) linhasVisiveis++;
        });
        document.getElementById('historico-vazio').classList.toggle('d-none', linhasVisiveis !== 0);
    });
}
</script>
</body>
</html>
