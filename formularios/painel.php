<?php
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$resumo = formulariosResumo($conn);
$where = [];
$usuarioId = (int)$_SESSION['usuario_id'];
$params = [$usuarioId, $usuarioId];
$types = 'ii';
$tipoFiltro = $_GET['tipo'] ?? '';
$statusFiltro = $_GET['status'] ?? '';
$busca = trim((string)($_GET['q'] ?? ''));
if (in_array($tipoFiltro, ['moc', 'falha'], true)) {
    $where[] = 'r.tipo=?';
    $params[] = $tipoFiltro;
    $types .= 's';
}
if (in_array($statusFiltro, ['aguardando_moc', 'pendente_assinatura', 'concluido', 'rascunho', 'cancelado'], true)) {
    $where[] = 'r.status=?';
    $params[] = $statusFiltro;
    $types .= 's';
}
if ($busca !== '') {
    $where[] = '(r.codigo LIKE ? OR r.titulo LIKE ? OR u.nome_completo LIKE ?)';
    $like = '%' . $busca . '%';
    array_push($params, $like, $like, $like);
    $types .= 'sss';
}
$sql = 'SELECT r.*,u.nome_completo,(r.criado_por=? OR EXISTS(SELECT 1 FROM formularios_assinaturas a WHERE a.formulario_id=r.id AND a.usuario_id=?)) AS pode_editar FROM formularios_registros r LEFT JOIN usuarios u ON u.id=r.criado_por' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY r.id DESC LIMIT 100';
$st = $conn->prepare($sql);
if ($params) $st->bind_param($types, ...$params);
$st->execute();
$lista = $st->get_result();
$causas = [];
$forms = $conn->query("SELECT dados_json FROM formularios_registros WHERE tipo='falha' ORDER BY id DESC LIMIT 500");
while ($row = $forms->fetch_assoc()) {
    $d = json_decode($row['dados_json'], true) ?: [];
    $c = trim((string)($d['causa_raiz'] ?? ''));
    if ($c !== '') $causas[$c] = ($causas[$c] ?? 0) + 1;
}
arsort($causas);
$meses = $resumo['por_mes'];
$chavesMes = array_values(array_unique(array_merge(array_keys($meses['moc'] ?? []), array_keys($meses['falha'] ?? []))));
sort($chavesMes);
$rotulosMes = array_map(static fn($mes) => date('m/Y', strtotime($mes . '-01')), $chavesMes);
$serieMoc = array_map(static fn($mes) => $meses['moc'][$mes] ?? 0, $chavesMes);
$serieFalha = array_map(static fn($mes) => $meses['falha'][$mes] ?? 0, $chavesMes);
$statusLabels = [
    'aguardando_moc' => 'Aguardando vínculo do MOC',
    'pendente_assinatura' => 'Pendente de assinatura',
    'concluido' => 'Concluído',
    'rascunho' => 'Rascunho',
    'cancelado' => 'Cancelado',
];
$statusClasses = [
    'aguardando_moc' => 'warning',
    'pendente_assinatura' => 'warning',
    'concluido' => 'success',
    'rascunho' => 'neutral',
    'cancelado' => 'danger',
];
formulariosLayoutInicio('Formulários e análises', 'Painel de documentos · Operação TCM');
?><div class="form-actions" style="margin-bottom:1.2rem"><a class="btn btn-primary" href="formulario.php?tipo=moc"><i class="bi bi-plus-lg"></i> Novo MOC</a><a class="btn btn-primary" href="formulario.php?tipo=falha"><i class="bi bi-plus-lg"></i> Nova análise de falha</a><a class="btn btn-secondary" href="assinaturas.php"><i class="bi bi-pen"></i> Minhas assinaturas</a></div>
<div class="grid-4" style="margin-bottom:1rem">
    <div class="card">
        <div class="card-body">
            <div class="muted-text">DOCUMENTOS REGISTRADOS</div>
            <div class="kpi-value ore"><?= $resumo['total'] ?></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="muted-text">MOC</div>
            <div class="kpi-value ore"><?= $resumo['moc'] ?></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="muted-text">ANÁLISE DE FALHA</div>
            <div class="kpi-value ore"><?= $resumo['falha'] ?></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="muted-text">PENDENTES DE ASSINATURA</div>
            <div class="kpi-value warning"><?= $resumo['pendentes'] ?></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="muted-text">AGUARDANDO VÍNCULO DE MOC</div>
            <div class="kpi-value warning"><?= $resumo['aguardando_moc'] ?></div>
        </div>
    </div>
</div>
<div class="grid-2" style="margin-bottom:1rem">
    <section class="card">
        <div class="card-header">
            <div class="card-title"><i class="bi bi-graph-up me-2" style="color:var(--ore)"></i>Volume de documentos · últimos 12 meses</div>
        </div>
        <div class="card-body">
            <div style="height:210px"><canvas id="chartForms"></canvas></div>
        </div>
    </section>
    <section class="card">
        <div class="card-header">
            <div class="card-title"><i class="bi bi-diagram-3 me-2" style="color:var(--ore)"></i>Causas raiz mais registradas</div>
        </div>
        <div class="card-body"><?php if (!$causas): ?><div class="muted-text">As causas serão analisadas conforme as investigações forem preenchidas.</div><?php else: ?><ol style="padding-left:1.3rem"><?php foreach (array_slice($causas, 0, 5, true) as $cause => $count): ?><li style="margin:.55rem 0"><?= formulariosEscape($cause) ?> <span class="muted-text">(<?= $count ?>)</span></li><?php endforeach; ?></ol><?php endif; ?></div>
    </section>
</div>
<section class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
        <div class="card-title">Registros de formulários</div>
        <form method="get" class="form-actions"><input class="form-control" name="q" value="<?= formulariosEscape($busca) ?>" placeholder="Buscar código, título ou solicitante" style="width:250px"><select class="form-select" name="tipo">
                <option value="">Todos os tipos</option>
                <option value="moc" <?= $tipoFiltro === 'moc' ? 'selected' : '' ?>>MOC</option>
                <option value="falha" <?= $tipoFiltro === 'falha' ? 'selected' : '' ?>>Análise de falha</option>
            </select><select class="form-select" name="status">
                <option value="">Todos os status</option>
                <option value="aguardando_moc" <?= $statusFiltro === 'aguardando_moc' ? 'selected' : '' ?>>Aguardando vínculo do MOC</option>
                <option value="pendente_assinatura" <?= $statusFiltro === 'pendente_assinatura' ? 'selected' : '' ?>>Pendente</option>
                <option value="concluido" <?= $statusFiltro === 'concluido' ? 'selected' : '' ?>>Concluído</option>
                <option value="rascunho" <?= $statusFiltro === 'rascunho' ? 'selected' : '' ?>>Rascunho</option>
                <option value="cancelado" <?= $statusFiltro === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
            </select><button class="btn btn-secondary">Filtrar</button></form>
    </div>
    <div class="card-body table-wrap">
        <table class="module-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Documento</th>
                    <th>Título</th>
                    <th>Solicitante</th>
                    <th>Data</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody><?php if (!$lista->num_rows): ?><tr>
                        <td colspan="7" class="muted-text">Nenhum formulário encontrado.</td>
                    </tr><?php endif;
                        while ($r = $lista->fetch_assoc()): ?><tr>
                        <td><?= formulariosEscape($r['codigo']) ?></td>
                        <td><?= formulariosEscape(formulariosNomeTipo($r['tipo'])) ?></td>
                        <td><?= formulariosEscape($r['titulo']) ?></td>
                        <td><?= formulariosEscape($r['nome_completo'] ?? '—') ?></td>
                        <td><?= date('d/m/Y', strtotime($r['criado_em'])) ?></td>
                        <td><span class="badge <?= formulariosEscape($statusClasses[$r['status']] ?? 'neutral') ?>"><?= formulariosEscape($statusLabels[$r['status']] ?? $r['status']) ?></span></td>
                        <td><a class="btn btn-secondary" href="documento.php?id=<?= (int)$r['id'] ?>">Abrir</a><?php if ((int)$r['pode_editar'] === 1): ?> <a class="btn btn-secondary" href="formulario.php?id=<?= (int)$r['id'] ?>">Editar</a><?php endif; ?></td>
                    </tr><?php endwhile; ?></tbody>
        </table>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('chartForms'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($rotulosMes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [{
                label: 'MOC',
                data: <?= json_encode($serieMoc) ?>,
                backgroundColor: 'rgba(200,169,110,.78)',
                borderRadius: 5
            }, {
                label: 'Análise de falha',
                data: <?= json_encode($serieFalha) ?>,
                backgroundColor: 'rgba(74,144,217,.72)',
                borderRadius: 5
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    labels: { color: '#cdd5e0' }
                },
                tooltip: {
                    enabled: true
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: '#8899aa'
                    },
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: '#8899aa'
                    },
                    grid: {
                        color: 'rgba(255,255,255,.06)'
                    }
                }
            }
        }
    });
</script>
<?php formulariosLayoutFim();
