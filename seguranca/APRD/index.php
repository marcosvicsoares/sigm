<?php
require_once(__DIR__ . '/../../auth.php');
require_once(__DIR__ . '/../../cfg/config.php');
require_once(__DIR__ . '/aprd_helpers.php');

garantirTabelaAprd($conn);

$catalogosPorTipo = [
    'APRD' => aprdCatalogoFormulario(),
    'APRO' => aproCatalogoFormulario(),
];
$criteriosPadrao = aprdCriteriosAuditoriaPadrao();
$auditorLogado = aprdObterAuditorLogado($conn);
$funcionariosAtivos = aprdListarFuncionariosAtivos($conn);
$csrfToken = generateCsrfToken();

$totalAprds = 0;
if ($resTotal = $conn->query('SELECT COUNT(*) FROM aprd_analises')) {
    $rowTotal = $resTotal->fetch_row();
    $totalAprds = (int)($rowTotal[0] ?? 0);
    $resTotal->free();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SESMT | APRD / APRO - Análise Preliminar de Risco</title>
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
            --success: #4CAF50;
            --danger: #D94F4F;
            --warn: #E0A84F;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--ink);
            color: var(--cloud);
            font-family: 'Barlow', sans-serif;
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                repeating-linear-gradient(0deg, transparent, transparent 59px, rgba(255,255,255,.018) 59px, rgba(255,255,255,.018) 60px),
                repeating-linear-gradient(90deg, transparent, transparent 59px, rgba(255,255,255,.018) 59px, rgba(255,255,255,.018) 60px);
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            padding: .8rem 2rem;
            background: var(--slate);
            border-bottom: 1px solid var(--line);
        }
        .brand { display: flex; align-items: center; gap: .7rem; }
        .brand strong { color: var(--ore); font: 700 1.55rem/1 'Barlow Condensed', sans-serif; letter-spacing: .08em; }
        .brand span {
            padding-left: .7rem;
            border-left: 1px solid var(--line);
            color: var(--mist);
            font: 600 .78rem 'Barlow Condensed', sans-serif;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        .nav-actions { display: flex; gap: .5rem; flex-wrap: wrap; }
        .btn-nav {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem .8rem;
            border: 1px solid var(--line);
            border-radius: 4px;
            color: var(--cloud);
            background: transparent;
            font: 600 .76rem 'Barlow Condensed', sans-serif;
            letter-spacing: .08em;
            text-decoration: none;
            text-transform: uppercase;
        }
        .btn-nav:hover { color: var(--ore); border-color: var(--ore); }
        .btn-nav.primary { color: var(--ink); background: var(--ore); border-color: var(--ore); }
        .btn-nav.primary:hover { background: var(--ore-dk); border-color: var(--ore-dk); color: var(--ink); }

        main {
            position: relative;
            z-index: 1;
            max-width: 1460px;
            margin: auto;
            padding: 1.6rem 2rem 3rem;
        }
        .eyebrow {
            color: var(--ore);
            font: 700 .7rem 'Barlow Condensed', sans-serif;
            letter-spacing: .2em;
            text-transform: uppercase;
        }
        h1 {
            margin: .2rem 0 0;
            color: var(--white);
            font: 700 2rem/1 'Barlow Condensed', sans-serif;
            text-transform: uppercase;
        }
        .hero-sub { margin: .4rem 0 0; color: var(--mist); font-size: .88rem; }

        .panel {
            background: var(--slate);
            border: 1px solid var(--line);
            border-radius: 8px;
            margin-bottom: 1.25rem;
        }
        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: .8rem;
            flex-wrap: wrap;
            padding: .85rem 1.15rem;
            border-bottom: 1px solid var(--line);
        }
        .panel-title {
            color: var(--white);
            font: 700 .88rem 'Barlow Condensed', sans-serif;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .panel-title i { margin-right: .45rem; color: var(--ore); }
        .panel-body { padding: 1.15rem; }

        .tipo-toggle {
            display: inline-flex;
            background: var(--ink);
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 3px;
            gap: 4px;
        }
        .tipo-btn {
            border: 0;
            background: transparent;
            color: var(--mist);
            padding: .45rem 1rem;
            border-radius: 4px;
            font: 700 .82rem 'Barlow Condensed', sans-serif;
            letter-spacing: .08em;
            text-transform: uppercase;
            cursor: pointer;
        }
        .tipo-btn.active {
            background: var(--ore);
            color: var(--ink);
        }

        .upload-slot {
            border: 2px dashed rgba(200, 169, 110, .35);
            border-radius: 8px;
            padding: 1.1rem;
            background: rgba(38, 50, 72, .35);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: .75rem;
        }
        .upload-slot.tem-arquivo {
            border-style: solid;
            border-color: rgba(76, 175, 80, .55);
            background: rgba(76, 175, 80, .06);
        }
        .slot-preview {
            border-radius: 6px;
            background: rgba(13, 17, 23, .65);
            border: 1px solid var(--line);
            padding: .65rem;
            display: flex;
            align-items: center;
            gap: .75rem;
        }
        .slot-preview img {
            width: 84px;
            height: 84px;
            object-fit: cover;
            border-radius: 4px;
            background: #0b0f17;
            flex-shrink: 0;
        }
        .slot-preview .pdf-badge {
            width: 84px;
            height: 84px;
            border-radius: 4px;
            background: rgba(217, 79, 79, .15);
            color: #f4a0a0;
            display: grid;
            place-items: center;
            font-size: 2rem;
            flex-shrink: 0;
        }

        .form-label {
            color: var(--mist);
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            margin-bottom: .3rem;
        }
        .form-control, .form-select {
            background-color: var(--steel);
            border: 1px solid rgba(200, 169, 110, .22);
            color: var(--white);
            font-size: .88rem;
        }
        .form-control:focus, .form-select:focus {
            background-color: var(--steel);
            border-color: var(--ore);
            color: var(--white);
            box-shadow: 0 0 0 .2rem rgba(200, 169, 110, .14);
        }
        .form-control::placeholder { color: var(--mist); }
        .form-select option { background: var(--slate); color: var(--white); }
        .form-check-input {
            background-color: var(--steel);
            border-color: var(--mist);
        }
        .form-check-input:checked {
            background-color: var(--ore);
            border-color: var(--ore);
        }

        .btn-ore {
            background: var(--ore);
            border: 1px solid var(--ore);
            color: var(--ink);
            font-weight: 700;
            text-transform: uppercase;
            font-family: 'Barlow Condensed', sans-serif;
            letter-spacing: .06em;
        }
        .btn-ore:hover, .btn-ore:focus { background: var(--ore-dk); border-color: var(--ore-dk); color: var(--ink); }
        .btn-ore:disabled { opacity: .55; }
        .btn-ghost {
            background: transparent;
            border: 1px solid rgba(200, 169, 110, .3);
            color: var(--cloud);
        }
        .btn-ghost:hover { border-color: var(--ore); color: var(--ore); }

        .summary-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .85rem;
            margin-bottom: 1.1rem;
        }
        .weights-strip {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: .7rem;
            margin-bottom: 1.1rem;
        }
        .stat-box {
            background: var(--steel);
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: .75rem .9rem;
        }
        .stat-box small {
            display: block;
            color: var(--mist);
            font-size: .66rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
        }
        .stat-box strong {
            display: block;
            margin-top: .2rem;
            font: 700 1.45rem/1 'Barlow Condensed', sans-serif;
            color: var(--white);
        }

        .audit-row-card {
            background: rgba(38, 50, 72, .45);
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: .8rem .95rem;
            margin-bottom: .65rem;
            transition: border-color .15s, background .15s;
        }
        .audit-row-card.conforme {
            border-color: rgba(76, 175, 80, .45);
            background: rgba(76, 175, 80, .06);
        }
        .audit-row-card.nao-conforme {
            border-color: rgba(217, 79, 79, .45);
            background: rgba(217, 79, 79, .06);
        }

        .nav-tabs {
            border-bottom: 1px solid var(--line);
            gap: .35rem;
        }
        .nav-tabs .nav-link {
            color: var(--mist);
            border: 1px solid transparent;
            border-bottom: 0;
            font: 600 .82rem 'Barlow Condensed', sans-serif;
            letter-spacing: .06em;
            text-transform: uppercase;
            padding: .6rem .95rem;
        }
        .nav-tabs .nav-link:hover { color: var(--ore); }
        .nav-tabs .nav-link.active {
            background: var(--steel);
            color: var(--ore);
            border-color: var(--line);
        }

        .epi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: .65rem;
        }
        .epi-card, .secao-card, .risco-card {
            background: rgba(38, 50, 72, .45);
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: .75rem .85rem;
        }
        .risco-card.risco-ativo {
            border-color: rgba(224, 168, 79, .65);
            background: rgba(224, 168, 79, .08);
        }
        .secao-grid, .risco-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: .85rem;
        }
        .checklist-item {
            display: flex;
            align-items: flex-start;
            gap: .5rem;
            padding: .24rem 0;
            font-size: .82rem;
            color: var(--cloud);
            cursor: pointer;
        }
        .peso-pill {
            font-size: .66rem;
            font-weight: 700;
            padding: .15rem .45rem;
            border-radius: 999px;
            background: rgba(200, 169, 110, .16);
            color: var(--ore);
            white-space: nowrap;
        }
        .table-dark-custom {
            width: 100%;
            border-collapse: collapse;
            font-size: .84rem;
        }
        .table-dark-custom th {
            padding: .55rem .65rem;
            color: var(--mist);
            border-bottom: 1px solid var(--line);
            font: 700 .68rem 'Barlow Condensed', sans-serif;
            letter-spacing: .1em;
            text-transform: uppercase;
        }
        .table-dark-custom td {
            padding: .55rem .65rem;
            border-bottom: 1px solid rgba(255,255,255,.05);
            vertical-align: middle;
        }
        .auditor-pill {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .45rem .85rem;
            background: rgba(200, 169, 110, .12);
            border: 1px solid rgba(200, 169, 110, .35);
            border-radius: 6px;
            color: var(--white);
            font-size: .84rem;
        }
        .auditor-pill i { color: var(--ore); }
        .func-sugestoes {
            max-height: 210px;
            overflow-y: auto;
            background: var(--steel);
            border: 1px solid rgba(200, 169, 110, .3);
            border-radius: 6px;
            margin-top: .35rem;
        }
        .func-sugestao-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: .75rem;
            width: 100%;
            padding: .5rem .75rem;
            border: 0;
            border-bottom: 1px solid rgba(255,255,255,.06);
            background: transparent;
            color: var(--cloud);
            text-align: left;
            cursor: pointer;
            font-size: .84rem;
        }
        .func-sugestao-item:last-child { border-bottom: 0; }
        .func-sugestao-item:hover { background: rgba(200, 169, 110, .14); color: var(--white); }

        @media (max-width: 1000px) {
            .summary-strip { grid-template-columns: repeat(2, 1fr); }
            .weights-strip { grid-template-columns: repeat(2, 1fr); }
            .secao-grid, .risco-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            main { padding: 1.1rem 1rem 2.2rem; }
            .topbar { padding: .8rem 1rem; }
            .brand span { display: none; }
            .summary-strip, .weights-strip { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand">
        <strong>SIGM</strong>
        <span>Segurança do Trabalho · APRD / APRO</span>
    </div>
    <nav class="nav-actions">
        <a href="historico.php" class="btn-nav"><i class="bi bi-clipboard-data"></i> Histórico (<?= $totalAprds ?>)</a>
        <a href="../seguranca_dashboard.php" class="btn-nav primary"><i class="bi bi-shield-shaded"></i> Dashboard Segurança</a>
        <a href="../../dashboard.php" class="btn-nav"><i class="bi bi-house-door"></i> Início</a>
    </nav>
</header>

<main>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <div class="eyebrow">Módulo SESMT · Registro e Conferência Manual com Pesos</div>
            <h1>Análise Preliminar de Risco (<span id="titulo-tipo-doc">APRD</span>)</h1>
            <p class="hero-sub">Escolha o modelo (APRD ou APRO), anexe frente e verso (JPG, PNG, WEBP ou PDF) e realize a conferência manual ponderada.</p>
        </div>
        <div class="auditor-pill" title="Auditor identificado pela sessão atual">
            <i class="bi bi-person-check-fill"></i>
            <div>
                <div class="small text-uppercase" style="color:var(--ore);font-size:.66rem;letter-spacing:.08em;font-weight:700;">Auditor (Usuário Logado)</div>
                <strong><?= aprdEscapar($auditorLogado['nome'] ?: 'Usuário #' . $auditorLogado['usuario_id']) ?></strong>
                <?php if ($auditorLogado['matricula'] !== '' || $auditorLogado['funcao'] !== ''): ?>
                    <span class="small" style="color:var(--mist);">
                        · <?= aprdEscapar(trim(($auditorLogado['matricula'] !== '' ? 'Mat. ' . $auditorLogado['matricula'] : '') . ($auditorLogado['funcao'] !== '' ? ' · ' . $auditorLogado['funcao'] : ''), ' ·')) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="global-alert" class="alert d-none" role="alert"></div>

    <input type="hidden" id="csrf_token" value="<?= aprdEscapar($csrfToken) ?>">

    <!-- 1. ANEXAR APRD / APRO FRENTE E VERSO + IDENTIFICAÇÃO -->
    <section class="panel">
        <div class="panel-head">
            <span class="panel-title"><i class="bi bi-file-earmark-medical"></i> 1. Tipo de Documento, Anexos (Frente e Verso) e Identificação</span>
            <div class="tipo-toggle" role="group" aria-label="Tipo de documento">
                <button type="button" class="tipo-btn active" data-tipo="APRD">APRD (Diário)</button>
                <button type="button" class="tipo-btn" data-tipo="APRO">APRO (Operação)</button>
            </div>
        </div>
        <div class="panel-body">
            <div class="row g-3 mb-4">
                <!-- FRENTE -->
                <div class="col-md-6">
                    <div class="upload-slot" id="slot-frente">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="text-white"><i class="bi bi-file-earmark-image me-1" style="color:var(--ore);"></i> <span class="lbl-tipo-doc">APRD</span> — Frente</strong>
                                <span class="badge bg-secondary bg-opacity-25 text-light">Página 1 / PDF completo</span>
                            </div>
                            <p class="small mb-2" style="color:var(--mist);">Envie a foto/scan da frente ou o PDF completo (ex.: APRO.pdf).</p>
                        </div>

                        <div id="preview-frente" class="slot-preview d-none"></div>

                        <div class="d-flex flex-wrap gap-2">
                            <label for="input-frente" class="btn btn-ghost btn-sm mb-0">
                                <i class="bi bi-upload me-1"></i> Selecionar Frente
                            </label>
                            <label for="camera-frente" class="btn btn-ghost btn-sm mb-0">
                                <i class="bi bi-camera me-1"></i> Fotografar
                            </label>
                            <button type="button" id="limpar-frente" class="btn btn-ghost btn-sm text-danger d-none">
                                <i class="bi bi-trash"></i> Remover
                            </button>
                        </div>
                        <input type="file" id="input-frente" class="d-none" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.bmp,.avif,image/*,application/pdf">
                        <input type="file" id="camera-frente" class="d-none" accept="image/*" capture="environment">
                    </div>
                </div>

                <!-- VERSO -->
                <div class="col-md-6">
                    <div class="upload-slot" id="slot-verso">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="text-white"><i class="bi bi-file-earmark-image me-1" style="color:var(--ore);"></i> <span class="lbl-tipo-doc">APRD</span> — Verso</strong>
                                <span class="badge bg-secondary bg-opacity-25 text-light">Página 2 (Opcional se PDF único)</span>
                            </div>
                            <p class="small mb-2" style="color:var(--mist);">Envie a foto/scan do verso (riscos, participantes e liberação).</p>
                        </div>

                        <div id="preview-verso" class="slot-preview d-none"></div>

                        <div class="d-flex flex-wrap gap-2">
                            <label for="input-verso" class="btn btn-ghost btn-sm mb-0">
                                <i class="bi bi-upload me-1"></i> Selecionar Verso
                            </label>
                            <label for="camera-verso" class="btn btn-ghost btn-sm mb-0">
                                <i class="bi bi-camera me-1"></i> Fotografar
                            </label>
                            <button type="button" id="limpar-verso" class="btn btn-ghost btn-sm text-danger d-none">
                                <i class="bi bi-trash"></i> Remover
                            </button>
                        </div>
                        <input type="file" id="input-verso" class="d-none" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.bmp,.avif,image/*,application/pdf">
                        <input type="file" id="camera-verso" class="d-none" accept="image/*" capture="environment">
                    </div>
                </div>
            </div>

            <!-- CAMPOS ESPECÍFICOS APRD -->
            <div class="row g-3" id="campos-aprd">
                <div class="col-md-4">
                    <label for="aprd-empresa" class="form-label">Nome da Empresa</label>
                    <input type="text" id="aprd-empresa" class="form-control" maxlength="120" value="PLUS MINERAL">
                </div>
                <div class="col-md-2">
                    <label for="aprd-data" class="form-label">Data</label>
                    <input type="date" id="aprd-data" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label for="aprd-inicio" class="form-label">Início (Horas)</label>
                    <input type="time" id="aprd-inicio" class="form-control">
                </div>
                <div class="col-md-2 col-6">
                    <label for="aprd-termino" class="form-label">Término (Horas)</label>
                    <input type="time" id="aprd-termino" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="aprd-num-func" class="form-label">Nº Funcionários</label>
                    <input type="number" id="aprd-num-func" class="form-control" min="0" step="1" value="0">
                </div>
                <div class="col-md-12">
                    <label for="aprd-servico" class="form-label">Descrição do Serviço a Ser Feito</label>
                    <input type="text" id="aprd-servico" class="form-control" maxlength="300" placeholder="Ex.: ABERTURA DE DRENO">
                </div>
            </div>

            <!-- CAMPOS ESPECÍFICOS APRO -->
            <div class="row g-3 d-none" id="campos-apro">
                <div class="col-md-3">
                    <label for="apro-operacao" class="form-label">Operação</label>
                    <input type="text" id="apro-operacao" class="form-control" maxlength="120" value="TCM">
                </div>
                <div class="col-md-3">
                    <label for="apro-clima" class="form-label">Condições Climáticas</label>
                    <input type="text" id="apro-clima" class="form-control" maxlength="120" placeholder="Ex.: Tempo bom / Chuva">
                </div>
                <div class="col-md-2">
                    <label for="apro-data" class="form-label">Data</label>
                    <input type="date" id="apro-data" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-2">
                    <label for="apro-turno" class="form-label">Turno</label>
                    <select id="apro-turno" class="form-select">
                        <option value="">Selecione</option>
                        <option value="A">Turno A</option>
                        <option value="B">Turno B</option>
                        <option value="C">Turno C</option>
                        <option value="D">Turno D</option>
                        <option value="Administrativo">Administrativo</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="apro-dds" class="form-label">DDS</label>
                    <input type="text" id="apro-dds" class="form-control" maxlength="120" placeholder="Tema do DDS">
                </div>
                <div class="col-md-12">
                    <label for="apro-mudancas" class="form-label">Mudanças / Descrição da Operação</label>
                    <input type="text" id="apro-mudancas" class="form-control" maxlength="300" placeholder="Descreva mudanças ou atividade da operação...">
                </div>
            </div>

            <!-- RESPONSÁVEL PELA LIBERAÇÃO (SELEÇÃO DO BANCO DE DADOS) -->
            <div class="mt-4 pt-3" style="border-top:1px solid var(--line);">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label for="select-liberacao-db" class="form-label">Responsável pela Liberação (Banco de Dados)</label>
                        <select id="select-liberacao-db" class="form-select">
                            <option value="">Selecione o responsável cadastrado...</option>
                            <?php foreach ($funcionariosAtivos as $func): ?>
                                <option value="<?= (int)$func['id'] ?>"
                                        data-nome="<?= aprdEscapar($func['nome']) ?>"
                                        data-matricula="<?= aprdEscapar($func['matricula']) ?>"
                                        data-setor="<?= aprdEscapar(trim($func['funcao'] . ($func['setor'] !== '' ? ' / ' . $func['setor'] : ''))) ?>">
                                    <?= aprdEscapar($func['nome'] . ($func['matricula'] !== '' ? ' (Mat. ' . $func['matricula'] . ')' : '') . ($func['funcao'] !== '' ? ' — ' . $func['funcao'] : '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="lib-responsavel" class="form-label">Nome Selecionado</label>
                        <input type="text" id="lib-responsavel" class="form-control" maxlength="120" placeholder="Selecione acima ou informe o nome" readonly>
                    </div>
                    <div class="col-md-3">
                        <label for="lib-setor" class="form-label">Setor / Função</label>
                        <input type="text" id="lib-setor" class="form-control" maxlength="100" placeholder="Preenchido automaticamente" readonly>
                    </div>
                </div>
                <div class="mt-2">
                    <label class="form-check d-inline-flex align-items-center gap-2" style="cursor:pointer;">
                        <input type="checkbox" id="lib-assinado" class="form-check-input">
                        <span class="small">Responsável assinou a Liberação da Análise de Riscos / Permissão para Trabalho</span>
                    </label>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. FUNCIONÁRIOS ENVOLVIDOS (BANCO DE DADOS) -->
    <section class="panel" id="painel-funcionarios-envolvidos">
        <div class="panel-head">
            <span class="panel-title"><i class="bi bi-people"></i> 2. Funcionários Envolvidos (<span class="lbl-tipo-doc">APRD</span>)</span>
            <span class="badge bg-secondary bg-opacity-25 text-light" id="badge-total-envolvidos">0 funcionário(s) selecionado(s)</span>
        </div>
        <div class="panel-body">
            <div class="row g-2 align-items-end mb-3">
                <div class="col-md-5">
                    <label for="busca-funcionario-aprd" class="form-label">Buscar Funcionário no Banco de Dados</label>
                    <input type="text" id="busca-funcionario-aprd" class="form-control" autocomplete="off" placeholder="Digite nome, matrícula, função ou setor...">
                </div>
                <div class="col-md-5">
                    <label for="select-funcionario-aprd" class="form-label">Selecionar Funcionário (<?= count($funcionariosAtivos) ?> ativo(s))</label>
                    <select id="select-funcionario-aprd" class="form-select">
                        <option value="">Selecione um funcionário...</option>
                        <?php foreach ($funcionariosAtivos as $func): ?>
                            <option value="<?= (int)$func['id'] ?>">
                                <?= aprdEscapar($func['nome'] . ($func['matricula'] !== '' ? ' (Mat. ' . $func['matricula'] . ')' : '') . ($func['funcao'] !== '' ? ' — ' . $func['funcao'] : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="button" id="btn-add-funcionario-db" class="btn btn-ore">
                        <i class="bi bi-person-plus me-1"></i> Adicionar
                    </button>
                </div>
            </div>

            <div id="func-sugestoes" class="func-sugestoes d-none mb-3"></div>

            <div class="table-responsive">
                <table class="table-dark-custom">
                    <thead>
                        <tr>
                            <th style="width:130px;">Matrícula</th>
                            <th>Nome Completo</th>
                            <th>Função / Setor</th>
                            <th style="width:140px;">Assinou?</th>
                            <th style="width:80px;">Remover</th>
                        </tr>
                    </thead>
                    <tbody id="envolvidos-tbody">
                        <tr id="envolvidos-vazio">
                            <td colspan="5" class="text-center py-3" style="color:var(--mist);">
                                Nenhum funcionário envolvido adicionado ainda. Busque acima e adicione 1 ou mais funcionários.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- 3. CONFERÊNCIA MANUAL POR CHECKBOX COM SISTEMA DE PESOS -->
    <section class="panel">
        <div class="panel-head">
            <span class="panel-title"><i class="bi bi-check2-square"></i> 3. Conferência Manual por Checkbox e Sistema de Pesos</span>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" id="btn-marcar-auditoria-todos" class="btn btn-ghost btn-sm">
                    <i class="bi bi-check-all me-1"></i> Marcar todos como Conforme
                </button>
                <button type="button" id="btn-desmarcar-auditoria-todos" class="btn btn-ghost btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Desmarcar todos
                </button>
            </div>
        </div>
        <div class="panel-body">
            <div class="summary-strip">
                <div class="stat-box">
                    <small>Score Ponderado de Auditoria</small>
                    <strong id="kpi-score">0%</strong>
                </div>
                <div class="stat-box">
                    <small>Não Conformidades</small>
                    <strong id="kpi-nc">5</strong>
                </div>
                <div class="stat-box">
                    <small>EPIs Marcados (SIM)</small>
                    <strong id="kpi-epis">0</strong>
                </div>
                <div class="stat-box">
                    <small>Riscos Ativos (SIM)</small>
                    <strong id="kpi-riscos">0</strong>
                </div>
            </div>

            <!-- RESUMO DE PESOS POR CATEGORIA (EPI, RISCOS, TIPOS DE TRABALHO, EQUIPAMENTOS) -->
            <div class="weights-strip">
                <div class="stat-box">
                    <small>Peso EPIs</small>
                    <strong id="peso-epis">0,0 pts</strong>
                </div>
                <div class="stat-box">
                    <small>Peso Riscos</small>
                    <strong id="peso-riscos">0,0 pts</strong>
                </div>
                <div class="stat-box">
                    <small>Peso Tipos de Trabalho</small>
                    <strong id="peso-trabalho">0,0 pts</strong>
                </div>
                <div class="stat-box">
                    <small>Peso Equipamentos</small>
                    <strong id="peso-equip">0,0 pts</strong>
                </div>
                <div class="stat-box">
                    <small>Criticidade Total</small>
                    <strong id="peso-total-criticidade" style="color:var(--ore);">0,0 · Baixo</strong>
                </div>
            </div>

            <div id="auditoria-checkbox-lista">
                <?php foreach ($criteriosPadrao as $crit): ?>
                    <div class="audit-row-card nao-conforme"
                         data-criterio="<?= (int)$crit['criterio'] ?>"
                         data-categoria="<?= aprdEscapar($crit['categoria']) ?>"
                         data-peso="<?= aprdEscapar((string)$crit['peso']) ?>">
                        <div class="row g-2 align-items-center">
                            <div class="col-lg-5">
                                <label class="form-check d-flex align-items-start gap-2 m-0" style="cursor:pointer;">
                                    <input type="checkbox" class="form-check-input mt-1 aud-check-conforme">
                                    <div>
                                        <div class="fw-bold text-white small">
                                            Critério <?= (int)$crit['criterio'] ?> — <?= aprdEscapar($crit['categoria']) ?>
                                        </div>
                                        <div class="small aud-verificacao-texto" style="color:var(--mist);">
                                            <?= aprdEscapar($crit['verificacao']) ?>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-lg-1">
                                <span class="peso-pill">Peso <?= number_format((float)$crit['peso'], 1, ',', '.') ?></span>
                            </div>
                            <div class="col-lg-2">
                                <span class="badge aud-status-badge bg-danger bg-opacity-25 text-danger">Não conforme</span>
                            </div>
                            <div class="col-lg-4">
                                <input type="text" class="form-control form-control-sm aud-evidencia-input" maxlength="500" placeholder="Observação / evidência (opcional)">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-3">
                <label for="audit-observacoes" class="form-label">Parecer Geral da Conferência / Observações</label>
                <textarea id="audit-observacoes" class="form-control" rows="2" maxlength="1500" placeholder="Anotações gerais da conferência manual..."></textarea>
            </div>
        </div>
    </section>

    <!-- 4. CHECKLIST COMPLETO DO FORMULÁRIO (COM PESOS POR ITEM) -->
    <section class="panel">
        <div class="panel-head">
            <span class="panel-title"><i class="bi bi-list-check"></i> 4. Conferência Detalhada do Formulário (<span class="lbl-tipo-doc">APRD</span>)</span>
            <span class="small" style="color:var(--mist);">Marque via checkbox os itens e visualize os pesos de cada EPI, Risco, Tipo de Trabalho e Equipamento</span>
        </div>
        <div class="panel-body">
            <ul class="nav nav-tabs mb-3" id="aprdTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-equip-epis" type="button" role="tab">Equipamentos &amp; EPIs</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-precaucoes" type="button" role="tab">Tipos de Trabalho / Precauções</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-riscos" type="button" role="tab">Riscos &amp; Prevenções</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-participantes" type="button" role="tab">Participantes Adicionais &amp; Obs.</button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-equip-epis" role="tabpanel">
                    <div class="mb-4">
                        <label class="form-label d-block mb-2">Equipamentos Utilizados</label>
                        <div class="d-flex flex-wrap gap-3" id="equipamentos-container"></div>
                        <div class="mt-2" style="max-width:420px;">
                            <input type="text" id="aprd-equip-outros" class="form-control form-control-sm" maxlength="120" placeholder="Se 'Outros', especifique o equipamento...">
                        </div>
                    </div>

                    <label class="form-label d-block mb-2">EPIs Obrigatórios Marcados (SIM)</label>
                    <div class="epi-grid" id="epi-grid"></div>
                </div>

                <div class="tab-pane fade" id="tab-precaucoes" role="tabpanel">
                    <div class="secao-grid" id="secoes-grid"></div>
                </div>

                <div class="tab-pane fade" id="tab-riscos" role="tabpanel">
                    <div class="risco-grid" id="riscos-grid"></div>
                </div>

                <div class="tab-pane fade" id="tab-participantes" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label m-0">Participantes Adicionais / Terceiros (Opcional)</label>
                        <button type="button" id="btn-add-participante" class="btn btn-ghost btn-sm">
                            <i class="bi bi-plus-lg me-1"></i> Adicionar Participante
                        </button>
                    </div>
                    <div class="table-responsive mb-4">
                        <table class="table-dark-custom">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Função</th>
                                    <th style="width:120px;">Assinado?</th>
                                    <th style="width:70px;">Ação</th>
                                </tr>
                            </thead>
                            <tbody id="participantes-tbody"></tbody>
                        </table>
                    </div>

                    <div>
                        <label for="aprd-observacoes" class="form-label">Observações do Formulário</label>
                        <textarea id="aprd-observacoes" class="form-control" rows="3" maxlength="1000"></textarea>
                    </div>
                </div>
            </div>

            <hr style="border-color:var(--line);margin:1.35rem 0;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="small" style="color:var(--mist);">
                    Os arquivos (frente e verso), funcionários envolvidos, responsável pela liberação e pesos serão armazenados no SIGM.
                </div>
                <button type="button" id="btn-salvar-aprd" class="btn btn-ore px-4 py-2">
                    <i class="bi bi-save me-1"></i> Salvar <span class="lbl-tipo-doc">APRD</span> no Sistema
                </button>
            </div>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const CATALOGOS = <?= json_encode($catalogosPorTipo, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const FUNCIONARIOS_DB = <?= json_encode($funcionariosAtivos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const csrfToken = document.getElementById('csrf_token').value;
    const globalAlert = document.getElementById('global-alert');
    const btnSalvar = document.getElementById('btn-salvar-aprd');

    let tipoDocumento = 'APRD';
    const arquivosLados = { frente: null, verso: null };
    const previewUrls = { frente: null, verso: null };

    function escapeText(v) {
        const d = document.createElement('div');
        d.textContent = String(v ?? '');
        return d.innerHTML;
    }

    function showGlobalAlert(html, tipo) {
        globalAlert.className = `alert alert-${tipo}`;
        globalAlert.innerHTML = html;
        globalAlert.classList.remove('d-none');
    }

    function fmtPeso(num) {
        return Number(num || 0).toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    }

    // Troca entre APRD e APRO
    function renderizarCatalogoPorTipo() {
        const cat = CATALOGOS[tipoDocumento];

        document.getElementById('titulo-tipo-doc').textContent = tipoDocumento;
        document.querySelectorAll('.lbl-tipo-doc').forEach(el => {
            el.textContent = tipoDocumento;
        });

        document.getElementById('campos-aprd').classList.toggle('d-none', tipoDocumento !== 'APRD');
        document.getElementById('campos-apro').classList.toggle('d-none', tipoDocumento !== 'APRO');

        // Equipamentos
        const equipContainer = document.getElementById('equipamentos-container');
        equipContainer.innerHTML = '';
        cat.equipamentos.forEach(eq => {
            const lbl = document.createElement('label');
            lbl.className = 'form-check form-check-inline d-flex align-items-center gap-2 m-0';
            lbl.style.cursor = 'pointer';
            lbl.innerHTML = `
                <input class="form-check-input aprd-equip-check" type="checkbox" value="${escapeText(eq.id)}" data-peso="${Number(eq.peso || 1)}">
                <span>${escapeText(eq.label)}</span>
                <span class="peso-pill">P ${fmtPeso(eq.peso)}</span>
            `;
            lbl.querySelector('input').addEventListener('change', atualizarContadores);
            equipContainer.appendChild(lbl);
        });

        // EPIs
        const epiGrid = document.getElementById('epi-grid');
        epiGrid.innerHTML = '';
        cat.epis.forEach(epi => {
            const card = document.createElement('div');
            card.className = 'epi-card';
            const temDetalhe = ['blusao_calca_avental', 'outros_1', 'outros_2'].includes(epi.id);
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <label class="form-check d-flex align-items-center gap-2 m-0" style="cursor:pointer;">
                        <input type="checkbox" class="form-check-input aprd-epi-check" data-epi-id="${escapeText(epi.id)}" data-peso="${Number(epi.peso || 1)}">
                        <span class="fw-semibold small">${escapeText(epi.label)}</span>
                    </label>
                    <span class="peso-pill">P ${fmtPeso(epi.peso)}</span>
                </div>
                ${temDetalhe ? `<input type="text" class="form-control form-control-sm mt-2 aprd-epi-detalhe" data-epi-id="${escapeText(epi.id)}" maxlength="120" placeholder="Especificação...">` : ''}
            `;
            card.querySelector('.aprd-epi-check').addEventListener('change', atualizarContadores);
            epiGrid.appendChild(card);
        });

        // Seções de Precauções (Tipos de Trabalho)
        const secoesGrid = document.getElementById('secoes-grid');
        secoesGrid.innerHTML = '';
        cat.secoes.forEach(sec => {
            const card = document.createElement('div');
            card.className = 'secao-card';
            card.dataset.secaoId = sec.id;
            card.dataset.peso = String(sec.peso || 1);
            const naHtml = sec.tem_na
                ? `<label class="form-check form-check-inline m-0 d-flex align-items-center gap-1 small" style="cursor:pointer;">
                       <input type="checkbox" class="form-check-input aprd-secao-na" data-secao-id="${escapeText(sec.id)}">
                       <span>N/A</span>
                   </label>`
                : `<span class="badge bg-secondary bg-opacity-25 text-light" style="font-size:.66rem;">Obrigatória</span>`;

            let itensHtml = '';
            sec.itens.forEach((itemTexto, idx) => {
                itensHtml += `
                    <label class="checklist-item">
                        <input type="checkbox" class="form-check-input flex-shrink-0 aprd-secao-item" data-secao-id="${escapeText(sec.id)}" data-item-index="${idx}">
                        <span>${escapeText(itemTexto)}</span>
                    </label>
                `;
            });

            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2 pb-2" style="border-bottom:1px solid var(--line);">
                    <div class="d-flex align-items-center gap-2">
                        <strong class="small text-uppercase" style="color:var(--ore);letter-spacing:.05em;">${escapeText(sec.nome)}</strong>
                        <span class="peso-pill">P ${fmtPeso(sec.peso)}</span>
                    </div>
                    ${naHtml}
                </div>
                ${itensHtml}
            `;
            card.querySelectorAll('.aprd-secao-na, .aprd-secao-item').forEach(el => {
                el.addEventListener('change', atualizarContadores);
            });
            secoesGrid.appendChild(card);
        });

        // Riscos
        const riscosGrid = document.getElementById('riscos-grid');
        riscosGrid.innerHTML = '';
        cat.riscos.forEach(risco => {
            const card = document.createElement('div');
            card.className = 'risco-card';
            card.dataset.riscoId = risco.id;
            const prevHtml = risco.prevencoes.length
                ? risco.prevencoes.map((prevTexto, idx) => `
                    <label class="checklist-item">
                        <input type="checkbox" class="form-check-input flex-shrink-0 aprd-risco-prev" data-risco-id="${escapeText(risco.id)}" data-prev-index="${idx}">
                        <span>${escapeText(prevTexto)}</span>
                    </label>
                `).join('')
                : `<div class="small" style="color:var(--mist);">Sem checkboxes de prevenção impressos neste bloco do formulário.</div>`;

            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-2 pb-2 mb-2" style="border-bottom:1px solid var(--line);">
                    <label class="form-check d-flex align-items-center gap-2 m-0" style="cursor:pointer;">
                        <input type="checkbox" class="form-check-input aprd-risco-check" data-risco-id="${escapeText(risco.id)}" data-peso="${Number(risco.peso || 1.5)}">
                        <strong class="small" style="color:var(--white);">${escapeText(risco.risco)}</strong>
                    </label>
                    <div class="d-flex align-items-center gap-1">
                        <span class="peso-pill">P ${fmtPeso(risco.peso)}</span>
                        <span class="badge bg-secondary bg-opacity-25 text-light aprd-risco-badge" style="font-size:.66rem;">NÃO</span>
                    </div>
                </div>
                ${risco.id === 'outro_risco' ? `<input type="text" class="form-control form-control-sm mb-2 aprd-risco-detalhe" data-risco-id="outro_risco" maxlength="120" placeholder="Descreva outro risco...">` : ''}
                ${prevHtml}
            `;
            card.querySelector('.aprd-risco-check').addEventListener('change', atualizarContadores);
            riscosGrid.appendChild(card);
        });

        atualizarContadores();
    }

    document.querySelectorAll('.tipo-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tipo-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            tipoDocumento = btn.dataset.tipo === 'APRO' ? 'APRO' : 'APRD';
            renderizarCatalogoPorTipo();
        });
    });

    // Upload Frente e Verso
    function definirArquivoLado(lado, file) {
        if (previewUrls[lado]) {
            URL.revokeObjectURL(previewUrls[lado]);
            previewUrls[lado] = null;
        }
        arquivosLados[lado] = file || null;

        const slot = document.getElementById(`slot-${lado}`);
        const preview = document.getElementById(`preview-${lado}`);
        const btnLimpar = document.getElementById(`limpar-${lado}`);

        if (!file) {
            slot.classList.remove('tem-arquivo');
            preview.classList.add('d-none');
            preview.innerHTML = '';
            btnLimpar.classList.add('d-none');
            return;
        }

        slot.classList.add('tem-arquivo');
        btnLimpar.classList.remove('d-none');
        preview.classList.remove('d-none');
        preview.innerHTML = '';

        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
        if (isPdf) {
            const badge = document.createElement('div');
            badge.className = 'pdf-badge';
            badge.innerHTML = '<i class="bi bi-file-earmark-pdf"></i>';
            preview.appendChild(badge);
        } else {
            const url = URL.createObjectURL(file);
            previewUrls[lado] = url;
            const img = document.createElement('img');
            img.src = url;
            img.alt = `${tipoDocumento} ${lado}`;
            preview.appendChild(img);
        }

        const info = document.createElement('div');
        info.className = 'small overflow-hidden';
        const nomeEl = document.createElement('div');
        nomeEl.className = 'fw-semibold text-white text-truncate';
        nomeEl.textContent = file.name;
        const tamEl = document.createElement('div');
        tamEl.style.color = '#8899AA';
        tamEl.textContent = `${(file.size / (1024 * 1024)).toFixed(2)} MB`;
        info.appendChild(nomeEl);
        info.appendChild(tamEl);
        preview.appendChild(info);
    }

    ['frente', 'verso'].forEach((lado) => {
        const inp = document.getElementById(`input-${lado}`);
        const cam = document.getElementById(`camera-${lado}`);
        const limpar = document.getElementById(`limpar-${lado}`);

        inp.addEventListener('change', () => {
            if (inp.files && inp.files[0]) definirArquivoLado(lado, inp.files[0]);
        });
        cam.addEventListener('change', () => {
            if (cam.files && cam.files[0]) definirArquivoLado(lado, cam.files[0]);
        });
        limpar.addEventListener('click', () => {
            inp.value = '';
            cam.value = '';
            definirArquivoLado(lado, null);
        });
    });

    // Seleção do Responsável pela Liberação pelo Banco de Dados
    const selectLiberacaoDb = document.getElementById('select-liberacao-db');
    const libResponsavelInput = document.getElementById('lib-responsavel');
    const libSetorInput = document.getElementById('lib-setor');

    selectLiberacaoDb.addEventListener('change', () => {
        const opt = selectLiberacaoDb.options[selectLiberacaoDb.selectedIndex];
        if (!opt || !selectLiberacaoDb.value) {
            libResponsavelInput.value = '';
            libSetorInput.value = '';
            return;
        }
        libResponsavelInput.value = opt.dataset.nome || '';
        libSetorInput.value = opt.dataset.setor || '';
    });

    // Funcionários envolvidos (buscados do banco de dados)
    const mapaFuncionarios = new Map(FUNCIONARIOS_DB.map(f => [Number(f.id), f]));
    const envolvidosSelecionados = new Map();
    const buscaFuncInput = document.getElementById('busca-funcionario-aprd');
    const selectFunc = document.getElementById('select-funcionario-aprd');
    const sugestoesFunc = document.getElementById('func-sugestoes');
    const envolvidosTbody = document.getElementById('envolvidos-tbody');
    const badgeTotalEnvolvidos = document.getElementById('badge-total-envolvidos');
    const numFuncInput = document.getElementById('aprd-num-func');
    let numFuncEditadoManual = false;

    numFuncInput.addEventListener('input', () => {
        numFuncEditadoManual = true;
    });

    function renderizarEnvolvidos() {
        envolvidosTbody.innerHTML = '';
        if (envolvidosSelecionados.size === 0) {
            const tr = document.createElement('tr');
            tr.id = 'envolvidos-vazio';
            tr.innerHTML = '<td colspan="5" class="text-center py-3" style="color:var(--mist);">Nenhum funcionário envolvido adicionado ainda. Busque acima e adicione 1 ou mais funcionários.</td>';
            envolvidosTbody.appendChild(tr);
        } else {
            envolvidosSelecionados.forEach((f, id) => {
                const tr = document.createElement('tr');
                const tdMat = document.createElement('td');
                tdMat.textContent = f.matricula || '—';

                const tdNome = document.createElement('td');
                const strong = document.createElement('strong');
                strong.textContent = f.nome;
                tdNome.appendChild(strong);

                const tdFuncao = document.createElement('td');
                tdFuncao.textContent = [f.funcao, f.setor].filter(Boolean).join(' · ') || '—';

                const tdAss = document.createElement('td');
                const lbl = document.createElement('label');
                lbl.className = 'form-check d-flex align-items-center gap-2 m-0';
                lbl.style.cursor = 'pointer';
                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.className = 'form-check-input';
                cb.checked = !!f.assinado;
                cb.addEventListener('change', () => {
                    f.assinado = cb.checked;
                });
                const spanAss = document.createElement('span');
                spanAss.className = 'small';
                spanAss.textContent = 'Assinado';
                lbl.appendChild(cb);
                lbl.appendChild(spanAss);
                tdAss.appendChild(lbl);

                const tdRem = document.createElement('td');
                const btnRem = document.createElement('button');
                btnRem.type = 'button';
                btnRem.className = 'btn btn-ghost btn-sm text-danger';
                btnRem.innerHTML = '<i class="bi bi-trash"></i>';
                btnRem.title = 'Remover funcionário';
                btnRem.addEventListener('click', () => {
                    envolvidosSelecionados.delete(id);
                    renderizarEnvolvidos();
                });
                tdRem.appendChild(btnRem);

                tr.appendChild(tdMat);
                tr.appendChild(tdNome);
                tr.appendChild(tdFuncao);
                tr.appendChild(tdAss);
                tr.appendChild(tdRem);
                envolvidosTbody.appendChild(tr);
            });
        }

        badgeTotalEnvolvidos.textContent = `${envolvidosSelecionados.size} funcionário(s) selecionado(s)`;
        if (!numFuncEditadoManual) {
            numFuncInput.value = String(envolvidosSelecionados.size);
        }
    }

    function adicionarFuncionarioPorId(id) {
        const uid = Number(id);
        const func = mapaFuncionarios.get(uid);
        if (!func) return;
        if (!envolvidosSelecionados.has(uid)) {
            envolvidosSelecionados.set(uid, { ...func, assinado: true });
            renderizarEnvolvidos();
        }
        buscaFuncInput.value = '';
        selectFunc.value = '';
        sugestoesFunc.classList.add('d-none');
        sugestoesFunc.innerHTML = '';
    }

    function atualizarSugestoesFuncionarios() {
        const termo = (buscaFuncInput.value || '').trim().toLowerCase();
        sugestoesFunc.innerHTML = '';
        if (!termo) {
            sugestoesFunc.classList.add('d-none');
            return;
        }

        const matches = FUNCIONARIOS_DB.filter(f => {
            if (envolvidosSelecionados.has(Number(f.id))) return false;
            const alvo = `${f.nome} ${f.matricula} ${f.funcao} ${f.setor}`.toLowerCase();
            return alvo.includes(termo);
        }).slice(0, 15);

        if (!matches.length) {
            const vazio = document.createElement('div');
            vazio.className = 'p-2 small';
            vazio.style.color = '#8899AA';
            vazio.textContent = 'Nenhum funcionário disponível encontrado para esta busca.';
            sugestoesFunc.appendChild(vazio);
            sugestoesFunc.classList.remove('d-none');
            return;
        }

        matches.forEach(f => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'func-sugestao-item';
            const left = document.createElement('span');
            left.innerHTML = `<strong>${escapeText(f.nome)}</strong> <span style="color:#8899AA;">(${escapeText(f.matricula || 'S/Mat')})</span>`;
            const right = document.createElement('span');
            right.className = 'small';
            right.style.color = '#C8A96E';
            right.textContent = [f.funcao, f.setor].filter(Boolean).join(' · ') || 'Adicionar';
            btn.appendChild(left);
            btn.appendChild(right);
            btn.addEventListener('click', () => adicionarFuncionarioPorId(f.id));
            sugestoesFunc.appendChild(btn);
        });
        sugestoesFunc.classList.remove('d-none');
    }

    buscaFuncInput.addEventListener('input', atualizarSugestoesFuncionarios);
    document.getElementById('btn-add-funcionario-db').addEventListener('click', () => {
        if (selectFunc.value) {
            adicionarFuncionarioPorId(selectFunc.value);
        } else {
            const firstMatch = FUNCIONARIOS_DB.find(f => {
                const termo = (buscaFuncInput.value || '').trim().toLowerCase();
                if (!termo || envolvidosSelecionados.has(Number(f.id))) return false;
                return `${f.nome} ${f.matricula} ${f.funcao} ${f.setor}`.toLowerCase().includes(termo);
            });
            if (firstMatch) adicionarFuncionarioPorId(firstMatch.id);
        }
    });

    // Participantes adicionais
    const participantesTbody = document.getElementById('participantes-tbody');
    function adicionarLinhaParticipante(p = { nome: '', funcao: '', assinado: false }) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" class="form-control form-control-sm part-nome" maxlength="120" placeholder="Nome do participante"></td>
            <td><input type="text" class="form-control form-control-sm part-funcao" maxlength="100" placeholder="Função"></td>
            <td>
                <label class="form-check d-flex align-items-center gap-2 m-0" style="cursor:pointer;">
                    <input type="checkbox" class="form-check-input part-assinado">
                    <span class="small">Assinado</span>
                </label>
            </td>
            <td><button type="button" class="btn btn-ghost btn-sm btn-rem-row"><i class="bi bi-trash"></i></button></td>
        `;
        tr.querySelector('.part-nome').value = p.nome || '';
        tr.querySelector('.part-funcao').value = p.funcao || '';
        tr.querySelector('.part-assinado').checked = !!p.assinado;
        tr.querySelector('.btn-rem-row').addEventListener('click', () => tr.remove());
        participantesTbody.appendChild(tr);
    }

    function atualizarContadores() {
        const cat = CATALOGOS[tipoDocumento];

        // 1. Score ponderado de auditoria
        const auditCards = document.querySelectorAll('#auditoria-checkbox-lista .audit-row-card');
        let somaPesosTotal = 0;
        let somaPesosConformes = 0;
        let naoConformes = 0;

        auditCards.forEach((card) => {
            const peso = Number(card.dataset.peso || 1);
            const cb = card.querySelector('.aud-check-conforme');
            const badge = card.querySelector('.aud-status-badge');
            const ok = !!(cb && cb.checked);
            somaPesosTotal += peso;
            if (ok) {
                somaPesosConformes += peso;
            } else {
                naoConformes++;
            }

            card.classList.toggle('conforme', ok);
            card.classList.toggle('nao-conforme', !ok);
            if (badge) {
                badge.textContent = ok ? 'Conforme' : 'Não conforme';
                badge.className = ok
                    ? 'badge aud-status-badge bg-success bg-opacity-25 text-success'
                    : 'badge aud-status-badge bg-danger bg-opacity-25 text-danger';
            }
        });

        const score = somaPesosTotal > 0 ? Math.round((somaPesosConformes / somaPesosTotal) * 100) : 0;
        const kpiScore = document.getElementById('kpi-score');
        kpiScore.textContent = `${score}%`;
        kpiScore.style.color = score >= 80 ? '#8fd493' : (score >= 50 ? '#f0c874' : '#f4a0a0');
        document.getElementById('kpi-nc').textContent = String(naoConformes);

        // 2. Pesos operacionais: Equipamentos, EPIs, Tipos de Trabalho, Riscos
        let pesoEquip = 0;
        document.querySelectorAll('.aprd-equip-check:checked').forEach(cb => {
            pesoEquip += Number(cb.dataset.peso || 1);
        });

        let episSim = 0;
        let pesoEpis = 0;
        document.querySelectorAll('.aprd-epi-check').forEach(cb => {
            if (cb.checked) {
                episSim++;
                pesoEpis += Number(cb.dataset.peso || 1);
            }
        });
        document.getElementById('kpi-epis').textContent = `${episSim} / ${cat.epis.length}`;

        let pesoTrabalho = 0;
        document.querySelectorAll('#secoes-grid .secao-card').forEach(card => {
            const naCb = card.querySelector('.aprd-secao-na');
            const naMarcado = !!(naCb && naCb.checked);
            const temItem = card.querySelectorAll('.aprd-secao-item:checked').length > 0;
            if (temItem && !naMarcado) {
                pesoTrabalho += Number(card.dataset.peso || 1);
            }
        });

        let riscosSim = 0;
        let pesoRiscos = 0;
        document.querySelectorAll('.aprd-risco-check').forEach(cb => {
            const ativo = cb.checked;
            if (ativo) {
                riscosSim++;
                pesoRiscos += Number(cb.dataset.peso || 1.5);
            }
            const card = cb.closest('.risco-card');
            if (card) {
                card.classList.toggle('risco-ativo', ativo);
                const badge = card.querySelector('.aprd-risco-badge');
                if (badge) {
                    badge.textContent = ativo ? 'SIM' : 'NÃO';
                    badge.className = ativo
                        ? 'badge bg-warning bg-opacity-25 text-warning aprd-risco-badge'
                        : 'badge bg-secondary bg-opacity-25 text-light aprd-risco-badge';
                }
            }
        });
        document.getElementById('kpi-riscos').textContent = `${riscosSim} / ${cat.riscos.length}`;

        const pesoTotal = pesoEquip + pesoEpis + pesoTrabalho + pesoRiscos;
        let criticidade = 'Baixo';
        if (pesoTotal >= 35) criticidade = 'Crítico';
        else if (pesoTotal >= 20) criticidade = 'Alto';
        else if (pesoTotal >= 10) criticidade = 'Moderado';

        document.getElementById('peso-epis').textContent = `${fmtPeso(pesoEpis)} pts`;
        document.getElementById('peso-riscos').textContent = `${fmtPeso(pesoRiscos)} pts`;
        document.getElementById('peso-trabalho').textContent = `${fmtPeso(pesoTrabalho)} pts`;
        document.getElementById('peso-equip').textContent = `${fmtPeso(pesoEquip)} pts`;
        document.getElementById('peso-total-criticidade').textContent = `${fmtPeso(pesoTotal)} · ${criticidade}`;
    }

    function coletarFormulario() {
        const cat = CATALOGOS[tipoDocumento];

        const equipamentos = [];
        document.querySelectorAll('.aprd-equip-check:checked').forEach(cb => equipamentos.push(cb.value));

        const epis = cat.epis.map(e => {
            const cb = document.querySelector(`.aprd-epi-check[data-epi-id="${e.id}"]`);
            const detEl = document.querySelector(`.aprd-epi-detalhe[data-epi-id="${e.id}"]`);
            return {
                id: e.id,
                nome: e.label,
                status: (cb && cb.checked) ? 'SIM' : 'NAO',
                detalhe: detEl ? detEl.value.trim() : ''
            };
        });

        const secoes = cat.secoes.map(sec => {
            const naEl = document.querySelector(`.aprd-secao-na[data-secao-id="${sec.id}"]`);
            const itens = sec.itens.map((texto, idx) => {
                const cb = document.querySelector(`.aprd-secao-item[data-secao-id="${sec.id}"][data-item-index="${idx}"]`);
                return { texto, marcado: !!(cb && cb.checked) };
            });
            return {
                id: sec.id,
                nome: sec.nome,
                tem_na: sec.tem_na,
                marcado_na: !!(naEl && naEl.checked),
                itens
            };
        });

        const riscos = cat.riscos.map(r => {
            const cbRisco = document.querySelector(`.aprd-risco-check[data-risco-id="${r.id}"]`);
            const detEl = document.querySelector(`.aprd-risco-detalhe[data-risco-id="${r.id}"]`);
            const prevencoes = r.prevencoes.map((texto, idx) => {
                const cb = document.querySelector(`.aprd-risco-prev[data-risco-id="${r.id}"][data-prev-index="${idx}"]`);
                return { texto, marcado: !!(cb && cb.checked) };
            });
            return {
                id: r.id,
                risco: r.risco,
                detalhe: detEl ? detEl.value.trim() : '',
                sim_nao: (cbRisco && cbRisco.checked) ? 'SIM' : 'NAO',
                prevencoes
            };
        });

        const funcionariosEnvolvidos = Array.from(envolvidosSelecionados.values()).map(f => ({
            usuario_id: Number(f.id),
            matricula: f.matricula,
            nome: f.nome,
            funcao: f.funcao,
            setor: f.setor,
            assinado: !!f.assinado
        }));

        const participantes = [];
        participantesTbody.querySelectorAll('tr').forEach(tr => {
            const nome = tr.querySelector('.part-nome').value.trim();
            const funcao = tr.querySelector('.part-funcao').value.trim();
            const assinado = tr.querySelector('.part-assinado').checked;
            if (nome || funcao || assinado) {
                participantes.push({ nome, funcao, assinado });
            }
        });

        const itensAuditoria = [];
        let somaPesosTotal = 0;
        let somaPesosConformes = 0;
        document.querySelectorAll('#auditoria-checkbox-lista .audit-row-card').forEach(card => {
            const criterio = Number(card.dataset.criterio || 1);
            const categoria = card.dataset.categoria || `Critério ${criterio}`;
            const peso = Number(card.dataset.peso || 1);
            const verificacao = card.querySelector('.aud-verificacao-texto').textContent.trim();
            const conforme = !!card.querySelector('.aud-check-conforme').checked;
            const evidencia = card.querySelector('.aud-evidencia-input').value.trim();
            somaPesosTotal += peso;
            if (conforme) somaPesosConformes += peso;
            itensAuditoria.push({
                criterio,
                categoria,
                peso,
                verificacao,
                conforme,
                evidencia
            });
        });

        const score = somaPesosTotal > 0 ? Math.round((somaPesosConformes / somaPesosTotal) * 100) : 0;

        return {
            tipo_documento: tipoDocumento,
            empresa: tipoDocumento === 'APRO' ? 'PLUS MINERAL' : document.getElementById('aprd-empresa').value.trim(),
            operacao: document.getElementById('apro-operacao').value.trim(),
            condicoes_climaticas: document.getElementById('apro-clima').value.trim(),
            mudancas: document.getElementById('apro-mudancas').value.trim(),
            dds: document.getElementById('apro-dds').value.trim(),
            turno: document.getElementById('apro-turno').value,
            data: tipoDocumento === 'APRO' ? document.getElementById('apro-data').value : document.getElementById('aprd-data').value,
            inicio: document.getElementById('aprd-inicio').value,
            termino: document.getElementById('aprd-termino').value,
            num_funcionarios: Number(document.getElementById('aprd-num-func').value || 0),
            servico: tipoDocumento === 'APRO' ? document.getElementById('apro-mudancas').value.trim() : document.getElementById('aprd-servico').value.trim(),
            equipamentos,
            equipamento_outros: document.getElementById('aprd-equip-outros').value.trim(),
            epis,
            secoes,
            riscos,
            observacoes_aprd: document.getElementById('aprd-observacoes').value.trim(),
            funcionarios_envolvidos: funcionariosEnvolvidos,
            participantes,
            liberacao: {
                usuario_id: Number(selectLiberacaoDb.value || 0),
                nome_responsavel: libResponsavelInput.value.trim(),
                setor_funcao: libSetorInput.value.trim(),
                assinado: document.getElementById('lib-assinado').checked
            },
            score,
            itens_auditoria: itensAuditoria,
            observacoes_auditoria: document.getElementById('audit-observacoes').value.trim()
        };
    }

    async function salvarAprd() {
        if (!arquivosLados.frente && !arquivosLados.verso) {
            showGlobalAlert(`Anexe pelo menos o arquivo da frente da ${tipoDocumento} (ou o PDF completo) antes de salvar.`, 'warning');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        const dados = coletarFormulario();
        if (!dados.liberacao.usuario_id) {
            showGlobalAlert('Selecione o responsável pela liberação pelo banco de dados antes de salvar.', 'warning');
            selectLiberacaoDb.focus();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }
        if (!dados.funcionarios_envolvidos.length) {
            showGlobalAlert(`Selecione ao menos 1 funcionário envolvido na ${tipoDocumento} (seção 2) antes de salvar.`, 'warning');
            buscaFuncInput.focus();
            document.getElementById('painel-funcionarios-envolvidos').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        btnSalvar.disabled = true;
        const textoOriginal = btnSalvar.innerHTML;
        btnSalvar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Salvando...';

        try {
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('dados_json', JSON.stringify(dados));
            if (arquivosLados.frente) {
                fd.append('arquivo_frente', arquivosLados.frente, arquivosLados.frente.name);
            }
            if (arquivosLados.verso) {
                fd.append('arquivo_verso', arquivosLados.verso, arquivosLados.verso.name);
            }

            const resp = await fetch('salvar_aprd.php', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            });
            let json;
            try {
                json = await resp.json();
            } catch {
                throw new Error('O servidor retornou uma resposta inválida ao salvar.');
            }
            if (!resp.ok || !json.ok) {
                throw new Error(json.erro || `Falha ao salvar ${tipoDocumento}.`);
            }

            showGlobalAlert(
                `${tipoDocumento} registrada com sucesso! <a href="visualizar.php?id=${Number(json.id)}" class="alert-link ms-2">Visualizar Relatório</a> · <a href="historico.php" class="alert-link ms-1">Ir para Histórico</a>`,
                'success'
            );
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (err) {
            showGlobalAlert(err.message || `Erro ao salvar ${tipoDocumento}.`, 'danger');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
            btnSalvar.disabled = false;
            btnSalvar.innerHTML = textoOriginal;
        }
    }

    document.getElementById('btn-marcar-auditoria-todos').addEventListener('click', () => {
        document.querySelectorAll('.aud-check-conforme').forEach(cb => { cb.checked = true; });
        atualizarContadores();
    });
    document.getElementById('btn-desmarcar-auditoria-todos').addEventListener('click', () => {
        document.querySelectorAll('.aud-check-conforme').forEach(cb => { cb.checked = false; });
        atualizarContadores();
    });

    document.querySelectorAll('.aud-check-conforme').forEach(el => {
        el.addEventListener('change', atualizarContadores);
    });

    document.getElementById('btn-add-participante').addEventListener('click', () => adicionarLinhaParticipante());
    btnSalvar.addEventListener('click', salvarAprd);

    renderizarCatalogoPorTipo();
    adicionarLinhaParticipante();
    atualizarContadores();
})();
</script>
</body>
</html>
