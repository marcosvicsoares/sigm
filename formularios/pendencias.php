<?php
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$uid = (int)$_SESSION['usuario_id'];
$stmt = $conn->prepare("SELECT a.id,a.papel,a.solicitado_em,r.codigo,r.tipo,r.titulo FROM formularios_assinaturas a JOIN formularios_registros r ON r.id=a.formulario_id WHERE a.usuario_id=? AND a.status='pendente' ORDER BY a.solicitado_em DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$itens = $stmt->get_result();
formulariosLayoutInicio('Assinaturas pendentes', 'Documentos que aguardam sua validação por PIN');
?><section class="card">
    <div class="card-header">
        <div class="card-title"><i class="bi bi-pen me-2" style="color:var(--ore)"></i>Fila de assinaturas</div>
    </div>
    <div class="card-body table-wrap">
        <table class="module-table">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Tipo</th>
                    <th>Responsabilidade</th>
                    <th>Solicitado em</th>
                    <th></th>
                </tr>
            </thead>
            <tbody><?php if (!$itens->num_rows): ?><tr>
                        <td colspan="5" class="muted-text">Nenhuma assinatura pendente.</td>
                    </tr><?php endif;
                        while ($item = $itens->fetch_assoc()): ?><tr>
                        <td><strong><?= formulariosEscape($item['codigo']) ?></strong><br><?= formulariosEscape($item['titulo']) ?></td>
                        <td><?= formulariosEscape(formulariosNomeTipo($item['tipo'])) ?></td>
                        <td><?= formulariosEscape($item['papel']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($item['solicitado_em'])) ?></td>
                        <td>
                            <div class="form-actions"><a class="btn btn-secondary" href="documento.php?id=<?= (int)$item['id'] ?>">Revisar</a><a class="btn btn-primary" href="assinar_documento.php?id=<?= (int)$item['id'] ?>">Assinar com PIN</a></div>
                        </td>
                    </tr><?php endwhile; ?></tbody>
        </table>
    </div>
</section><?php formulariosLayoutFim();
