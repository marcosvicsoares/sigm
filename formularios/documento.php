<?php
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$id = $id === false ? 0 : (int)$id;
$versaoSolicitada = filter_var($_GET['versao'] ?? null, FILTER_VALIDATE_INT);
$versaoSolicitada = $versaoSolicitada === false ? 0 : (int)$versaoSolicitada;
$s = $conn->prepare('SELECT r.*,u.nome_completo solicitante_nome,u.matricula solicitante_matricula,u.funcao solicitante_funcao,u.setor solicitante_setor FROM formularios_registros r LEFT JOIN usuarios u ON u.id=r.criado_por WHERE r.id=?');
$s->bind_param('i', $id);
$s->execute();
$documentoAtual = $s->get_result()->fetch_assoc();
if (!$documentoAtual || $id < 1) {
    http_response_code(404);
    exit('Documento não encontrado.');
}
$historico = formulariosHistorico($conn, $id);
$versaoAtual = count($historico) + 1;
$somenteHistorico = $versaoSolicitada > 0;
if ($somenteHistorico) {
    $snapshotStmt = $conn->prepare('SELECT snapshot_json FROM formularios_historico WHERE formulario_id=? AND versao=? LIMIT 1');
    $snapshotStmt->bind_param('ii', $id, $versaoSolicitada);
    $snapshotStmt->execute();
    $snapshotRow = $snapshotStmt->get_result()->fetch_assoc();
    $snapshot = $snapshotRow ? json_decode($snapshotRow['snapshot_json'], true) : null;
    if (!is_array($snapshot) || !is_array($snapshot['documento'] ?? null)) {
        http_response_code(404);
        exit('Versão histórica não encontrada.');
    }
    $doc = $snapshot['documento'];
    $assinaturas = $snapshot['assinaturas'] ?? [];
    $anexos = $snapshot['anexos'] ?? [];
} else {
    $doc = $documentoAtual;
    $as = $conn->prepare('SELECT a.*,u.nome_completo,u.matricula FROM formularios_assinaturas a LEFT JOIN usuarios u ON u.id=a.usuario_id WHERE a.formulario_id=? ORDER BY a.id');
    $as->bind_param('i', $id);
    $as->execute();
    $assinaturas = $as->get_result()->fetch_all(MYSQLI_ASSOC);
    $anexos = formulariosAnexos($conn, $id);
}
if (!$doc) {
    http_response_code(404);
    exit('Documento não encontrado.');
}
$dados = json_decode($doc['dados_json'], true) ?: [];
$signatures = [];
foreach ($assinaturas as $row) {
    $signatures[$row['papel']] = $row;
}
$podeEditar = !$somenteHistorico && formulariosPodeEditar($conn, $id, (int)$_SESSION['usuario_id']);
function documentoAssinatura(array $signatures, string $papel, bool $aguardandoMoc = false, bool $somenteHistorico = false): void
{
    $s = $signatures[$papel] ?? null;
    echo '<div class="signature-block">';
    if ($s && $s['status'] === 'assinado') {
        $img = formulariosImagemAssinatura($s['assinatura_imagem'] ?? '');
        if ($img !== '') echo '<img class="signature-img" src="' . formulariosEscape($img) . '" alt="Assinatura digital de ' . formulariosEscape($s['nome_completo']) . '">';
        echo '<strong>' . formulariosEscape($s['nome_completo'] ?? '') . '</strong><br><small>Assinado digitalmente em ' . date('d/m/Y H:i', strtotime($s['assinado_em'])) . '</small><br><small>Hash: ' . formulariosEscape(substr((string)$s['hash_assinatura'], 0, 20)) . '…</small>';
    } elseif (!$s && $aguardandoMoc) {
        echo '<span class="signature-pending">Aguardando vínculo do MOC</span><br><small>As assinaturas serão solicitadas após a vinculação.</small>';
    } else {
        echo '<span class="signature-pending">' . formulariosEscape($s['nome_completo'] ?? 'Aguardando responsável') . '</span><br><small>Assinatura pendente</small>';
        if (!$somenteHistorico && $s && (int)$s['usuario_id'] === (int)$_SESSION['usuario_id']) echo '<br><a class="screen-only" href="assinar.php?id=' . (int)$s['id'] . '">Assinar com PIN</a>';
    }
    echo '<hr style="border:0;border-top:1px solid #697887;margin:.8rem 0 .4rem"><small>' . formulariosEscape($papel) . '</small></div>';
}
function documentoValor(array $field, array $dados): string
{
    $key = $field[0];
    $type = $field[2] ?? 'textarea';
    $v = $dados[$key] ?? '';
    if ($type === 'checks' && is_array($v)) return $v ? ('☒ ' . implode('   ☒ ', $v)) : '☐';
    if ($type === 'employee' && is_array($v)) return formulariosEscape(($v['nome'] ?? '') . ' · ' . ($v['matricula'] ?? '') . ' · ' . ($v['setor'] ?? ''));
    if ($type === 'employees' && is_array($v)) return implode('<br>', array_map(static fn($p) => formulariosEscape(($p['nome'] ?? '') . ' · ' . ($p['matricula'] ?? '') . ' · ' . ($p['setor'] ?? '')), $v));
    if (is_scalar($v) && $v !== '' && in_array($type, ['date', 'datetime-local'], true)) {
        $timestamp = strtotime((string)$v);
        if ($timestamp !== false) $v = date($type === 'date' ? 'd/m/Y' : 'd/m/Y H:i', $timestamp);
    }
    return is_scalar($v) ? nl2br(formulariosEscape($v)) : '';
}
$moc = $doc['tipo'] === 'moc';
$statusLabels = ['aguardando_moc' => 'Aguardando vínculo do MOC', 'pendente_assinatura' => 'Pendente de assinatura', 'concluido' => 'Concluído', 'rascunho' => 'Rascunho', 'cancelado' => 'Cancelado'];
$statusClasses = ['aguardando_moc' => 'warning', 'pendente_assinatura' => 'warning', 'concluido' => 'success', 'rascunho' => 'neutral', 'cancelado' => 'danger'];
formulariosLayoutInicio(($somenteHistorico ? 'Versão ' . $versaoSolicitada . ' · ' : 'Documento ') . $doc['codigo'], formulariosNomeTipo($doc['tipo']) . ' · versão controlada');
?><div class="form-actions screen-only" style="justify-content:space-between;margin-bottom:1rem"><a href="painel.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Voltar ao painel</a>
    <div class="form-actions"><?php if ($somenteHistorico): ?><a class="btn btn-secondary" href="documento.php?id=<?= $id ?>">Versão atual</a><?php endif; ?><?php if ($podeEditar): ?><a class="btn btn-secondary" href="formulario.php?id=<?= $id ?>"><i class="bi bi-pencil-square"></i> Editar documento</a><?php endif; ?><span class="badge <?= formulariosEscape($statusClasses[$doc['status']] ?? 'neutral') ?>"><?= formulariosEscape($statusLabels[$doc['status']] ?? $doc['status']) ?><?= $somenteHistorico ? ' · versão ' . $versaoSolicitada : '' ?></span><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir / salvar PDF</button></div>
</div>
<?php if (!$somenteHistorico && $doc['status'] === 'aguardando_moc'): ?><div class="alert-box warning screen-only" role="status">Esta análise permanece aberta até o responsável vincular um MOC existente. As assinaturas serão iniciadas depois do vínculo.</div><?php endif; ?>
<article class="document-paper">
    <header class="document-title">
        <img src="../img/logo_plus.png" alt="Plus Mineral">
        <div class="document-title-copy">
            <h1><?= $moc ? 'FORMULÁRIO DE GESTÃO DE MUDANÇAS — MOC' : 'ANÁLISE DE FALHA DE PROCEDIMENTO' ?></h1>
            <p>Operação TCM · <?= $moc ? 'Solicitação, validação e acompanhamento de mudança' : 'Registro, causa raiz e tratativa' ?></p>
        </div>
        <span aria-hidden="true"></span>
    </header>
    <table class="doc-meta">
        <tr>
            <td><b>DOCUMENTO</b><br><?= $moc ? 'Formulário MOC – TCM' : 'Análise de Falha – TCM' ?></td>
            <td><b>REVISÃO</b><br><?= str_pad((string)($somenteHistorico ? $versaoSolicitada : $versaoAtual), 2, '0', STR_PAD_LEFT) ?></td>
            <td><b>Nº DO <?= $moc ? 'MOC' : 'RELATÓRIO' ?></b><br><?= formulariosEscape($doc['codigo']) ?></td>
            <td><b>DATA <?= $moc ? 'DE ABERTURA' : 'DO REGISTRO' ?></b><br><?= date('d/m/Y', strtotime($doc['criado_em'])) ?></td>
        </tr>
    </table>
    <p style="font-size:11px;margin-bottom:12px"><?= $moc ? 'Preencher sempre que uma mudança necessária for identificada, antes da sua implementação. Mudanças emergenciais devem ser formalizadas retroativamente em até 24 horas.' : 'Preencher sempre que uma falha de procedimento for identificada. Registre os fatos sem atribuir culpa: o foco é a causa e a prevenção de recorrência.' ?></p>
    <?php foreach (formulariosModelo($doc['tipo']) as [$num, $sectionTitle, $fields]): ?><section class="doc-section">
            <h2><?= formulariosEscape($num) ?> &nbsp; <?= formulariosEscape(mb_strtoupper($sectionTitle, 'UTF-8')) ?></h2>
            <div class="doc-grid">
                <?php if ($moc && $num === '1'): ?><div class="doc-value"><b>Título da mudança</b><?= formulariosEscape($dados['titulo_documento'] ?? $doc['titulo']) ?></div>
                    <div class="doc-value"><b>Solicitante</b><?= formulariosEscape($doc['solicitante_nome'] ?? '—') ?></div>
                    <div class="doc-value"><b>Cargo / função</b><?= formulariosEscape($doc['solicitante_funcao'] ?? '—') ?></div>
                    <div class="doc-value"><b>Área / setor</b><?= formulariosEscape($doc['solicitante_setor'] ?? '—') ?></div>
                    <div class="doc-value"><b>Equipamento / local</b><?= formulariosEscape($dados['equipamento_local'] ?? '—') ?></div>
                <?php elseif (!$moc && $num === '1'): ?><div class="doc-value"><b>Resumo da falha</b><?= formulariosEscape($dados['titulo_documento'] ?? $doc['titulo']) ?></div>
                    <div class="doc-value"><b>Data / hora da ocorrência</b><?= formulariosEscape($dados['data_hora_ocorrencia'] ?? '—') ?></div>
                    <div class="doc-value"><b>Data / hora da identificação</b><?= formulariosEscape($dados['data_hora_identificacao'] ?? '—') ?></div>
                    <div class="doc-value"><b>Área / setor</b><?= formulariosEscape($doc['solicitante_setor'] ?? '—') ?></div>
                    <div class="doc-value"><b>Equipamento / local</b><?= formulariosEscape($dados['equipamento_local'] ?? '—') ?></div>
                    <div class="doc-value"><b>Procedimento envolvido</b><?= formulariosEscape($dados['procedimento'] ?? '—') ?></div>
                    <div class="doc-value"><b>Turno / equipe</b><?= formulariosEscape($dados['turno_equipe'] ?? '—') ?></div>
                    <div class="doc-value"><b>Identificado por</b><?= formulariosEscape($doc['solicitante_nome'] ?? '—') ?></div>
                    <div class="doc-value"><b>Cargo / função</b><?= formulariosEscape($doc['solicitante_funcao'] ?? '—') ?></div>
                <?php elseif ($moc && $num === '8'): ?><div class="doc-value"><b>Função</b>Solicitante / Gestor da Área</div>
                    <div class="doc-value"><b>Nome · setor / contato</b><?= formulariosEscape($doc['solicitante_nome'] . ' · ' . $doc['solicitante_setor']) ?></div>
                    <?php foreach (['Responsável pela execução' => 'responsavel_execucao', 'Apoio técnico (Engenharia)' => 'apoio_engenharia', 'SESMT / Segurança' => 'apoio_sesmt', 'Responsável pelo monitoramento' => 'responsavel_monitoramento'] as $label => $key): $r = $dados['responsaveis'][$key] ?? []; ?><div class="doc-value"><b>Função</b><?= formulariosEscape($label) ?></div>
                        <div class="doc-value"><b>Nome · setor / contato</b><?= formulariosEscape(($r['nome'] ?? '—') . ' · ' . ($r['setor'] ?? '')) ?></div><?php endforeach; ?>
            </div>
            <div class="doc-signatures"><?php documentoAssinatura($signatures, 'Solicitante / Gestor da área', false, $somenteHistorico);
                                        documentoAssinatura($signatures, 'Responsável pela execução', false, $somenteHistorico);
                                        documentoAssinatura($signatures, 'Apoio técnico (Engenharia)', false, $somenteHistorico);
                                        documentoAssinatura($signatures, 'SESMT / Segurança', false, $somenteHistorico);
                                        documentoAssinatura($signatures, 'Responsável pelo monitoramento', false, $somenteHistorico); ?></div>
            <?php else: foreach ($fields as $field): $type = $field[2] ?? 'textarea';
                        $value = $dados[$field[0]] ?? '';
                        if (in_array($type, ['table', 'stock_table'], true)): ?><div class="doc-value" style="grid-column:1/-1;padding:0">
                        <table class="doc-table">
                            <thead>
                                <tr><?php foreach ($field[3] as $col): ?><th><?= formulariosEscape($col) ?></th><?php endforeach; ?></tr>
                            </thead>
                            <tbody><?php foreach ((array)$value as $row): if (!is_array($row)) continue; ?><tr><?php foreach ($field[3] as $i => $col): ?><td><?= formulariosEscape($row[$i] ?? '') ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
                        </table>
                    </div><?php else: ?><div class="doc-value"><b><?= formulariosEscape($field[1]) ?></b><?= documentoValor($field, $dados) ?></div><?php endif;
                                                                                                                                            endforeach;
                                                                                                                                            if ($moc && $num === '9') {
                                                                                                                                                $r = $dados['responsaveis']['validador'] ?? [];
                                                                                                                                                $dataValidacao = $signatures['Validador do corpo técnico']['assinado_em'] ?? null; ?><div class="doc-value"><b>Validado por (nome / função)</b><?= formulariosEscape(($r['nome'] ?? '—') . ' · ' . ($r['setor'] ?? '')) ?></div>
                <div class="doc-value"><b>Data</b><?= $dataValidacao ? date('d/m/Y', strtotime($dataValidacao)) : '—' ?></div>
                </div>
                <div class="doc-signatures"><?php documentoAssinatura($signatures, 'Validador do corpo técnico', false, $somenteHistorico); ?></div><?php } elseif (!$moc && $num === '1') { ?></div>
                <div class="doc-signatures"><?php documentoAssinatura($signatures, 'Identificado por', $doc['status'] === 'aguardando_moc', $somenteHistorico); ?></div><?php } elseif (!$moc && $num === '6') {
                                                                                                                                                                        $r = $dados['responsaveis']['responsavel_retomada'] ?? []; ?><div class="doc-value"><b>Responsável pela retomada da operação</b><?= formulariosEscape($r['nome'] ?? '—') ?></div>
                </div>
                <div class="doc-signatures"><?php documentoAssinatura($signatures, 'Responsável pela retomada', $doc['status'] === 'aguardando_moc', $somenteHistorico); ?></div><?php } else { ?></div><?php }
                                                                                                                                                                                                endif; ?>
        </section><?php endforeach; ?><footer style="border-top:1px solid #7b8794;padding-top:8px;font-size:10px">SIGM · <?= formulariosEscape($doc['codigo']) ?> · Versão <?= $somenteHistorico ? $versaoSolicitada : $versaoAtual ?> · Documento gerado em <?= date('d/m/Y H:i') ?></footer>
</article>
<?php if (!$moc): ?><section class="card module-card screen-only" style="margin-top:1rem">
        <div class="card-header">
            <div class="card-title">Arquivos anexados à análise</div>
        </div>
        <div class="card-body"><?php if (!$anexos): ?><p class="muted-text">Nenhum arquivo anexado.</p><?php else: ?><ul><?php foreach ($anexos as $anexo): ?><li><a href="baixar_anexo.php?id=<?= (int)$anexo['id'] ?>"><?= formulariosEscape($anexo['nome_original']) ?></a> · <?= number_format((int)$anexo['tamanho_bytes'] / 1048576, 2, ',', '.') ?> MB<?= !empty($anexo['enviado_por_nome']) ? ' · ' . formulariosEscape($anexo['enviado_por_nome']) : '' ?></li><?php endforeach; ?></ul><?php endif; ?></div>
    </section><?php endif; ?>
<?php if ($historico): ?><section class="card module-card screen-only" style="margin-top:1rem">
        <div class="card-header">
            <div class="card-title">Histórico de versões e assinaturas</div>
        </div>
        <div class="card-body table-wrap">
            <table class="module-table">
                <thead>
                    <tr>
                        <th>Versão</th>
                        <th>Editado por</th>
                        <th>Data</th>
                        <th>Motivo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody><?php foreach ($historico as $versao): ?><tr>
                            <td><?= str_pad((string)$versao['versao'], 2, '0', STR_PAD_LEFT) ?></td>
                            <td><?= formulariosEscape($versao['editor_nome'] ?? 'Usuário removido') ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($versao['criado_em'])) ?></td>
                            <td><?= formulariosEscape($versao['motivo']) ?></td>
                            <td><a class="btn btn-secondary" href="documento.php?id=<?= $id ?>&amp;versao=<?= (int)$versao['versao'] ?>">Visualizar versão arquivada</a></td>
                        </tr><?php endforeach; ?></tbody>
            </table>
        </div>
    </section><?php endif; ?>
<?php formulariosLayoutFim();
