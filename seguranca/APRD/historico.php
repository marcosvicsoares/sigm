<?php
require_once(__DIR__ . '/../../auth.php');
require_once(__DIR__ . '/../../cfg/config.php');
require_once(__DIR__ . '/aprd_helpers.php');

garantirTabelaAprd($conn);

$podeExcluir = !empty($is_seguranca) || !empty($is_admin) || !empty($is_master);
$msgFeedback = '';
$tipoFeedback = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $idExcluir = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!is_string($csrfToken) || !validateCsrfToken($csrfToken)) {
        $msgFeedback = 'Requisição inválida. Atualize a página e tente novamente.';
        $tipoFeedback = 'danger';
    } elseif (!$podeExcluir) {
        $msgFeedback = 'Você não tem permissão para excluir registros de APRD.';
        $tipoFeedback = 'danger';
    } elseif (!$idExcluir || $idExcluir < 1) {
        $msgFeedback = 'Identificador de APRD inválido.';
        $tipoFeedback = 'danger';
    } else {
        $stmtBusca = $conn->prepare('SELECT arquivo_path FROM aprd_analises WHERE id = ? LIMIT 1');
        $stmtBusca->bind_param('i', $idExcluir);
        $stmtBusca->execute();
        $rowBusca = $stmtBusca->get_result()->fetch_assoc();
        $stmtBusca->close();

        if ($rowBusca) {
            $stmtDel = $conn->prepare('DELETE FROM aprd_analises WHERE id = ? LIMIT 1');
            $stmtDel->bind_param('i', $idExcluir);
            if ($stmtDel->execute()) {
                removerArquivosAprd(decodificarArquivosAprd($rowBusca['arquivo_path'] ?? null));
                registrarLog($conn, 'Excluiu análise de APRD #' . $idExcluir, 'seguranca', '');
                $msgFeedback = "APRD #{$idExcluir} excluída com sucesso.";
            } else {
                $msgFeedback = 'Não foi possível excluir o registro.';
                $tipoFeedback = 'danger';
            }
            $stmtDel->close();
        }
    }
}

$sql = 'SELECT a.id, a.analise_json, a.arquivo_path, a.data_cadastro, u.nome_completo AS autor_nome
        FROM aprd_analises a
        LEFT JOIN usuarios u ON u.id = a.criado_por
        ORDER BY a.data_cadastro DESC, a.id DESC';
$res = $conn->query($sql);

$registros = [];
$totalAprds = 0;
$totalConformes = 0;
$totalNc = 0;
$somaScores = 0;

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $analise = json_decode((string)$row['analise_json'], true);
        if (!is_array($analise)) {
            $analise = [];
        }
        $itens = is_array($analise['itens_auditoria'] ?? null)
            ? $analise['itens_auditoria']
            : (is_array($analise['itens'] ?? null) ? $analise['itens'] : []);
        $nc = array_values(array_filter($itens, static fn($it) => empty($it['conforme'])));
        $score = (int)($analise['score'] ?? 0);

        $totalAprds++;
        $somaScores += $score;
        $totalNc += count($nc);
        if (count($nc) === 0) {
            $totalConformes++;
        }

        $registros[] = [
            'row' => $row,
            'analise' => $analise,
            'nc' => $nc,
            'arquivos' => decodificarArquivosAprd($row['arquivo_path'] ?? null),
        ];
    }
    $res->free();
}

$scoreMedio = $totalAprds > 0 ? round($somaScores / $totalAprds) : 0;
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SESMT | Histórico de APRDs</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../../img/Plusmineral.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700&family=Barlow+Condensed:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --ink: #0D1117;
            --slate: #1A2233;
            --steel: #263248;
            --ore: #C8A96E;
            --ore-dk: #A07840;
            --mist: #8899AA;
            --cloud: #CDD5E0;
            --white: #F0F4F8;
            --line: rgba(200, 169, 110, .18);
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: var(--ink); color: var(--cloud); font-family: 'Barlow', sans-serif; }
        .topbar {
            position: sticky; top: 0; z-index: 20;
            display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;
            padding: .8rem 2rem; background: var(--slate); border-bottom: 1px solid var(--line);
        }
        .brand { display: flex; align-items: center; gap: .7rem; }
        .brand strong { color: var(--ore); font: 700 1.55rem/1 'Barlow Condensed', sans-serif; letter-spacing: .08em; }
        .brand span { padding-left: .7rem; border-left: 1px solid var(--line); color: var(--mist); font: 600 .78rem 'Barlow Condensed', sans-serif; letter-spacing: .14em; text-transform: uppercase; }
        .nav-actions { display: flex; gap: .5rem; flex-wrap: wrap; }
        .btn-nav {
            display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .8rem;
            border: 1px solid var(--line); border-radius: 4px; color: var(--cloud); background: transparent;
            font: 600 .76rem 'Barlow Condensed', sans-serif; letter-spacing: .08em; text-decoration: none; text-transform: uppercase;
        }
        .btn-nav:hover { color: var(--ore); border-color: var(--ore); }
        .btn-nav.primary { color: var(--ink); background: var(--ore); border-color: var(--ore); }

        main { max-width: 1460px; margin: auto; padding: 1.6rem 2rem 3rem; }
        .eyebrow { color: var(--ore); font: 700 .7rem 'Barlow Condensed', sans-serif; letter-spacing: .2em; text-transform: uppercase; }
        h1 { margin: .2rem 0 0; color: var(--white); font: 700 2rem/1 'Barlow Condensed', sans-serif; text-transform: uppercase; }
        .kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin: 1.2rem 0 1.4rem; }
        .kpi, .panel { background: var(--slate); border: 1px solid var(--line); border-radius: 8px; }
        .kpi { padding: 1rem 1.1rem; }
        .kpi small { color: var(--mist); font-size: .68rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; display: block; }
        .kpi strong { color: var(--white); font: 700 1.75rem/1.1 'Barlow Condensed', sans-serif; display: block; margin-top: .25rem; }

        .panel-head { display: flex; justify-content: space-between; align-items: center; gap: .8rem; flex-wrap: wrap; padding: .9rem 1.1rem; border-bottom: 1px solid var(--line); }
        .form-control { background: var(--steel); border: 1px solid var(--line); color: var(--white); font-size: .85rem; }
        .form-control:focus { background: var(--steel); border-color: var(--ore); color: var(--white); box-shadow: none; }
        .form-control::placeholder { color: var(--mist); }

        .aprd-table { width: 100%; border-collapse: collapse; font-size: .84rem; }
        .aprd-table th { padding: .7rem .8rem; color: var(--mist); border-bottom: 1px solid var(--line); font: 700 .66rem 'Barlow Condensed', sans-serif; letter-spacing: .1em; text-transform: uppercase; text-align: left; }
        .aprd-table td { padding: .7rem .8rem; border-bottom: 1px solid rgba(255,255,255,.05); vertical-align: middle; }
        .aprd-row:hover { background: rgba(200, 169, 110, .06); }
        .nc-box { background: rgba(13, 17, 23, .65); border-left: 3px solid var(--ore); padding: .85rem 1rem; }
        .pill { display: inline-block; padding: .2rem .55rem; border-radius: 999px; font-size: .72rem; font-weight: 700; }
        .pill-ok { background: rgba(76, 175, 80, .18); color: #8fd493; }
        .pill-warn { background: rgba(224, 168, 79, .18); color: #f0c874; }
        .pill-nc { background: rgba(217, 79, 79, .18); color: #f4a0a0; }

        @media (max-width: 900px) { .kpis { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { main { padding: 1.1rem 1rem 2rem; } .topbar { padding: .8rem 1rem; } .kpis { grid-template-columns: 1fr; } .brand span { display: none; } }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand"><strong>SIGM</strong><span>Histórico &amp; Não Conformidades · APRD</span></div>
    <nav class="nav-actions">
        <a href="index.php" class="btn-nav primary"><i class="bi bi-plus-lg"></i> Nova Análise APRD</a>
        <a href="../seguranca_dashboard.php" class="btn-nav"><i class="bi bi-shield-shaded"></i> Dashboard Segurança</a>
        <a href="../../dashboard.php" class="btn-nav"><i class="bi bi-house-door"></i> Início</a>
    </nav>
</header>

<main>
    <div class="eyebrow">Auditoria SESMT</div>
    <h1>Histórico de APRDs Analisadas</h1>

    <?php if ($msgFeedback !== ''): ?>
        <div class="alert alert-<?= aprdEscapar($tipoFeedback) ?> mt-3"><?= aprdEscapar($msgFeedback) ?></div>
    <?php endif; ?>

    <section class="kpis">
        <article class="kpi"><small>Total de APRDs</small><strong><?= $totalAprds ?></strong></article>
        <article class="kpi"><small>100% Conformes</small><strong style="color:#8fd493;"><?= $totalConformes ?></strong></article>
        <article class="kpi"><small>Não Conformidades</small><strong style="color:#f4a0a0;"><?= $totalNc ?></strong></article>
        <article class="kpi"><small>Score Médio</small><strong style="color:var(--ore);"><?= $scoreMedio ?>%</strong></article>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select id="filtroTipo" class="form-select" style="width:130px;background:var(--steel);border:1px solid var(--line);color:var(--white);font-size:.85rem;">
                    <option value="">Todos</option>
                    <option value="APRD">APRD</option>
                    <option value="APRO">APRO</option>
                </select>
                <input type="text" id="filtroTexto" class="form-control" style="width:280px;" placeholder="Buscar serviço, operação, envolvido ou auditor...">
                <input type="date" id="filtroData" class="form-control" style="width:170px;">
            </div>
            <span class="small" style="color:var(--mist);" id="contadorLinhas"><?= $totalAprds ?> registro(s)</span>
        </div>

        <div class="table-responsive">
            <table class="aprd-table" id="tabelaAprd">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Data / Horário</th>
                        <th>Empresa / Serviço</th>
                        <th>Envolvidos</th>
                        <th>Auditor / Liberação</th>
                        <th>Score</th>
                        <th>Não Conf.</th>
                        <th>Mídia</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($registros): foreach ($registros as $item):
                        $row = $item['row'];
                        $a = $item['analise'];
                        $nc = $item['nc'];
                        $arqs = $item['arquivos'];
                        $id = (int)$row['id'];
                        $score = (int)($a['score'] ?? 0);
                        $scoreCls = $score >= 80 ? 'pill-ok' : ($score >= 50 ? 'pill-warn' : 'pill-nc');

                        $dataAprd = (string)($a['data'] ?? '');
                        $dataFmt = $dataAprd !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataAprd)
                            ? date('d/m/Y', strtotime($dataAprd))
                            : ($dataAprd ?: date('d/m/Y', strtotime($row['data_cadastro'])));
                        $dataIsoFiltro = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataAprd)
                            ? $dataAprd
                            : date('Y-m-d', strtotime($row['data_cadastro']));
                        $tipoDocRow = aprdNormalizarTipoDocumento($a['tipo_documento'] ?? 'APRD');
                        $resumoPesosRow = is_array($a['resumo_pesos'] ?? null) ? $a['resumo_pesos'] : [];
                        $criticidadeRow = (string)($resumoPesosRow['nivel_criticidade'] ?? '');
                        $pesoTotalRow = isset($resumoPesosRow['peso_total_operacional']) ? number_format((float)$resumoPesosRow['peso_total_operacional'], 1, ',', '.') : '';
                        $respNome = $a['liberacao']['nome_responsavel'] ?? $a['responsavel_nome'] ?? '';
                        $auditorNome = trim((string)($a['auditor']['nome'] ?? $row['autor_nome'] ?? ''));
                        $auditorMat = trim((string)($a['auditor']['matricula'] ?? ''));
                        $envolvidosLista = is_array($a['funcionarios_envolvidos'] ?? null) ? $a['funcionarios_envolvidos'] : [];
                        $envolvidosNomes = array_map(static fn($f) => trim((string)($f['nome'] ?? '')), $envolvidosLista);
                        $envolvidosTexto = implode(' ', array_map(static fn($f) => trim((string)($f['nome'] ?? '') . ' ' . (string)($f['matricula'] ?? '')), $envolvidosLista));
                        $buscaTexto = mb_strtolower(
                            $tipoDocRow . ' ' . ($a['empresa'] ?? '') . ' ' . ($a['operacao'] ?? '') . ' ' . ($a['servico'] ?? '') . ' ' . $respNome . ' ' . $auditorNome . ' ' . $auditorMat . ' ' . $envolvidosTexto,
                            'UTF-8'
                        );
                    ?>
                        <tr class="aprd-row" data-tipo="<?= aprdEscapar($tipoDocRow) ?>" data-date="<?= aprdEscapar($dataIsoFiltro) ?>" data-search="<?= aprdEscapar($buscaTexto) ?>">
                            <td>
                                <strong>#<?= $id ?></strong><br>
                                <span class="badge bg-warning bg-opacity-25 text-warning" style="font-size:.66rem;"><?= aprdEscapar($tipoDocRow) ?></span>
                            </td>
                            <td>
                                <strong><?= aprdEscapar($dataFmt) ?></strong><br>
                                <small style="color:var(--mist);"><?= aprdEscapar(($a['inicio'] ?? '--:--') ?: '--:--') ?> – <?= aprdEscapar(($a['termino'] ?? '--:--') ?: '--:--') ?></small>
                            </td>
                            <td>
                                <strong><?= aprdEscapar(($a['servico'] ?? '') ?: (($a['operacao'] ?? '') ? 'Operação ' . $a['operacao'] : 'Serviço não informado')) ?></strong><br>
                                <small style="color:var(--mist);"><?= aprdEscapar(($a['empresa'] ?? '') ?: 'Empresa N/I') ?><?= $pesoTotalRow !== '' ? ' · Peso ' . $pesoTotalRow . ' (' . aprdEscapar($criticidadeRow) . ')' : '' ?></small>
                            </td>
                            <td>
                                <?php if ($envolvidosLista): ?>
                                    <strong><?= count($envolvidosLista) ?> funcionário(s)</strong><br>
                                    <small style="color:var(--mist);"><?= aprdEscapar(implode(', ', array_slice(array_filter($envolvidosNomes), 0, 2)) . (count($envolvidosLista) > 2 ? ' +' . (count($envolvidosLista) - 2) : '')) ?></small>
                                <?php else: ?>
                                    <span class="small" style="color:var(--mist);">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= aprdEscapar($auditorNome ?: 'Não identificado') ?></strong><br>
                                <small style="color:var(--mist);">Lib.: <?= aprdEscapar($respNome ?: 'N/I') ?></small>
                            </td>
                            <td><span class="pill <?= $scoreCls ?>"><?= $score ?>%</span></td>
                            <td>
                                <?php if (count($nc) > 0): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="toggleDetail('nc-<?= $id ?>')">
                                        <?= count($nc) ?> NC <i class="bi bi-chevron-down ms-1"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="pill pill-ok">0 NC</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($arqs): foreach ($arqs as $idx => $arq):
                                    $rotuloArq = !empty($arq['lado']) ? $arq['lado'] : (string)((int)$idx + 1);
                                ?>
                                    <a href="ver_midia.php?id=<?= $id ?>&idx=<?= (int)$idx ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary py-0 px-2 mb-1" title="<?= aprdEscapar($arq['nome_original']) ?>">
                                        <i class="bi bi-paperclip"></i> <?= aprdEscapar($rotuloArq) ?>
                                    </a>
                                <?php endforeach; else: ?>
                                    <span class="small" style="color:var(--mist);">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="visualizar.php?id=<?= $id ?>" class="btn btn-sm btn-outline-warning py-1 px-2" title="Visualizar relatório">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($podeExcluir): ?>
                                        <form method="POST" onsubmit="return confirm('Excluir a APRD #<?= $id ?> permanentemente?');" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= aprdEscapar($csrfToken) ?>">
                                            <input type="hidden" name="acao" value="excluir">
                                            <input type="hidden" name="id" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Excluir APRD">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <tr id="nc-<?= $id ?>" class="d-none nc-detail-row">
                            <td colspan="9" class="p-0">
                                <div class="nc-box">
                                    <strong class="text-danger small d-block mb-1">Não conformidades apontadas na APRD #<?= $id ?>:</strong>
                                    <?php foreach ($nc as $itemNc): ?>
                                        <div class="small py-1" style="border-bottom:1px solid rgba(255,255,255,.05);">
                                            <span class="badge bg-secondary bg-opacity-25 me-1">Critério <?= (int)($itemNc['criterio'] ?? 0) ?></span>
                                            <strong><?= aprdEscapar($itemNc['verificacao'] ?? '') ?></strong>
                                            <?php if (!empty($itemNc['evidencia'])): ?>
                                                — <span style="color:var(--mist);"><?= aprdEscapar($itemNc['evidencia']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5" style="color:var(--mist);">
                                Nenhuma APRD analisada ainda. Clique em <strong>Nova Análise APRD</strong> para começar.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
function toggleDetail(id) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('d-none');
}

const filtroTipo = document.getElementById('filtroTipo');
const filtroTexto = document.getElementById('filtroTexto');
const filtroData = document.getElementById('filtroData');
const contadorLinhas = document.getElementById('contadorLinhas');

function aplicarFiltros() {
    const t = filtroTipo.value || '';
    const q = (filtroTexto.value || '').trim().toLowerCase();
    const d = filtroData.value || '';
    let visiveis = 0;

    document.querySelectorAll('#tabelaAprd tbody tr.aprd-row').forEach(tr => {
        const matchTipo = !t || (tr.dataset.tipo || '') === t;
        const matchTexto = !q || (tr.dataset.search || '').includes(q);
        const matchData = !d || (tr.dataset.date || '') === d;
        const mostrar = matchTipo && matchTexto && matchData;
        tr.classList.toggle('d-none', !mostrar);
        if (!mostrar) {
            const next = tr.nextElementSibling;
            if (next && next.classList.contains('nc-detail-row')) {
                next.classList.add('d-none');
            }
        } else {
            visiveis++;
        }
    });

    contadorLinhas.textContent = `${visiveis} registro(s)`;
}

filtroTipo.addEventListener('change', aplicarFiltros);
filtroTexto.addEventListener('input', aplicarFiltros);
filtroData.addEventListener('input', aplicarFiltros);
</script>
</body>
</html>
