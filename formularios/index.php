<?php
header('Location: painel.php');
exit;
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$resumo = formulariosResumo($conn);
$recentes = $conn->query("SELECT r.*, u.nome_completo FROM formularios_registros r LEFT JOIN usuarios u ON u.id=r.criado_por ORDER BY r.id DESC LIMIT 30");
function badgeStatus(string $s): string
{
    return ['concluido' => 'Concluído', 'pendente_assinatura' => 'Pendente de assinatura', 'aguardando_moc' => 'Aguardando vínculo do MOC', 'rascunho' => 'Rascunho', 'cancelado' => 'Cancelado'][$s] ?? $s;
}
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Formulários | SIGM</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #0d1117;
            color: #f0f4f8;
            font-family: Arial, sans-serif
        }

        .wrap {
            max-width: 1280px;
            margin: auto;
            padding: 28px
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 28px
        }

        .muted {
            color: #8899aa
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px
        }

        .card,
        .panel {
            background: #1a2233;
            border: 1px solid rgba(200, 169, 110, .18);
            border-radius: 14px;
            padding: 20px
        }

        .metric strong {
            display: block;
            font-size: 2rem;
            color: #c8a96e
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin: 20px 0
        }

        .btn {
            display: inline-block;
            background: #c8a96e;
            color: #0d1117;
            padding: 11px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold
        }

        .btn.alt {
            background: #263248;
            color: #f0f4f8
        }

        .panel {
            margin-top: 18px;
            overflow: auto
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th,
        td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, .07)
        }

        th {
            color: #c8a96e;
            font-size: .78rem;
            text-transform: uppercase
        }

        .status {
            color: #e8a838
        }

        .status.concluido {
            color: #3dab6a
        }

        .status.cancelado {
            color: #d94f4f
        }

        .chart {
            display: flex;
            align-items: end;
            gap: 12px;
            height: 150px;
            padding-top: 22px
        }

        .bar {
            flex: 1;
            text-align: center;
            font-size: .7rem;
            color: #8899aa
        }

        .bar i {
            display: block;
            background: #c8a96e;
            border-radius: 5px 5px 0 0;
            min-height: 4px;
            margin-bottom: 6px
        }

        @media(max-width:800px) {
            .grid {
                grid-template-columns: repeat(2, 1fr)
            }

            .top {
                align-items: flex-start;
                flex-direction: column
            }
        }
    </style>
</head>

<body>
    <main class="wrap">
        <div class="top">
            <div><span class="muted">SIGM / CONTROLE DOCUMENTAL</span>
                <h1>Formulários corporativos</h1>
                <p class="muted">Preenchimento, rastreabilidade, assinatura por PIN e análises.</p>
            </div><a class="btn alt" href="../dashboard.php"><i class="bi bi-arrow-left"></i> Dashboard</a>
        </div>
        <div class="actions"><a class="btn" href="preencher.php?tipo=moc"><i class="bi bi-arrow-repeat"></i> Novo MOC</a><a class="btn" href="preencher.php?tipo=falha"><i class="bi bi-search"></i> Nova análise de falha</a><a class="btn alt" href="assinaturas.php"><i class="bi bi-pen"></i> Minhas assinaturas</a></div>
        <section class="grid">
            <div class="card metric"><span class="muted">Total</span><strong><?= $resumo['total'] ?></strong><small>registros</small></div>
            <div class="card metric"><span class="muted">MOCs</span><strong><?= $resumo['moc'] ?></strong><small>mudanças controladas</small></div>
            <div class="card metric"><span class="muted">Análises de falha</span><strong><?= $resumo['falha'] ?></strong><small>investigações</small></div>
            <div class="card metric"><span class="muted">Pendentes</span><strong><?= $resumo['pendentes'] ?></strong><small>aguardando assinatura</small></div>
        </section>
        <section class="panel">
            <h2>Evolução dos registros</h2>
            <div class="chart"><?php $max = max(1, ...array_values($resumo['por_mes'] ?: [1]));
                                foreach ($resumo['por_mes'] as $mes => $total): ?><div class="bar"><i style="height:<?= max(4, round($total / $max * 110)) ?>px"></i><?= formulariosEscape(date('m/Y', strtotime($mes . '-01'))) ?><br><b><?= $total ?></b></div><?php endforeach; ?></div>
        </section>
        <section class="panel">
            <h2>Registros recentes</h2>
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Tipo</th>
                        <th>Título</th>
                        <th>Solicitante</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody><?php while ($r = $recentes->fetch_assoc()): ?><tr>
                            <td><b><?= formulariosEscape($r['codigo']) ?></b></td>
                            <td><?= formulariosEscape(formulariosNomeTipo($r['tipo'])) ?></td>
                            <td><?= formulariosEscape($r['titulo']) ?></td>
                            <td><?= formulariosEscape($r['nome_completo'] ?: '—') ?></td>
                            <td class="status <?= formulariosEscape($r['status']) ?>"><?= badgeStatus($r['status']) ?></td>
                            <td><a class="btn alt" href="visualizar.php?id=<?= (int)$r['id'] ?>">Abrir</a></td>
                        </tr><?php endwhile; ?></tbody>
            </table>
        </section>
    </main>
</body>

</html>