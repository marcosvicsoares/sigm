<?php
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$uid = (int)$_SESSION['usuario_id'];
$aid = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$csrf = generateCsrfToken();
$stmt = $conn->prepare("SELECT a.id,a.papel,a.usuario_id,r.id formulario_id,r.codigo,r.titulo,r.dados_json FROM formularios_assinaturas a JOIN formularios_registros r ON r.id=a.formulario_id WHERE a.id=? AND a.usuario_id=? AND a.status='pendente'");
$stmt->bind_param('ii', $aid, $uid);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
if (!$item) {
    http_response_code(404);
    exit('Assinatura pendente não encontrada.');
}
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) $erro = 'Sessão expirada. Atualize a página.';
    else {
        $u = $conn->prepare('SELECT senha_assinatura,assinatura_imagem FROM usuarios WHERE id=? LIMIT 1');
        $u->bind_param('i', $uid);
        $u->execute();
        $user = $u->get_result()->fetch_assoc();
        $imagem = formulariosImagemAssinatura($user['assinatura_imagem'] ?? '');
        $pin = (string)($_POST['pin_assinatura'] ?? '');
        if (!$user || empty($user['senha_assinatura']) || !password_verify($pin, $user['senha_assinatura'])) $erro = 'PIN incorreto ou ainda não cadastrado no perfil.';
        elseif ($imagem === '') $erro = 'Cadastre uma assinatura manuscrita no perfil antes de assinar.';
        else {
            $now = date('Y-m-d H:i:s');
            $hash = hash('sha256', $item['codigo'] . "\n" . $item['dados_json'] . "\n" . hash('sha256', $imagem) . "\n" . $item['papel'] . "\n" . $uid . "\n" . $now);
            $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $conn->begin_transaction();
            try {
                $idDoc = (int)$item['formulario_id'];
                $lock = $conn->prepare('SELECT id FROM formularios_registros WHERE id=? FOR UPDATE');
                $lock->bind_param('i', $idDoc);
                $lock->execute();
                if (!$lock->get_result()->fetch_row()) throw new RuntimeException('Documento não encontrado.');
                $up = $conn->prepare("UPDATE formularios_assinaturas SET status='assinado',assinado_em=?,ip_assinatura=?,hash_assinatura=?,assinatura_imagem=? WHERE id=? AND usuario_id=? AND status='pendente'");
                $up->bind_param('ssssii', $now, $ip, $hash, $imagem, $aid, $uid);
                $up->execute();
                if ($up->affected_rows !== 1) throw new RuntimeException('Esta assinatura já foi processada.');
                $state = $conn->prepare("UPDATE formularios_registros r SET status=IF(NOT EXISTS(SELECT 1 FROM formularios_assinaturas a WHERE a.formulario_id=r.id AND a.status='pendente'),'concluido','pendente_assinatura') WHERE r.id=?");
                $state->bind_param('i', $idDoc);
                $state->execute();
                $conn->commit();
                header('Location: documento.php?id=' . $idDoc . '&assinado=1');
                exit;
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('Falha ao registrar assinatura de formulário: ' . $e->getMessage());
                $erro = 'Não foi possível concluir a assinatura. Atualize e tente novamente.';
            }
        }
    }
}
formulariosLayoutInicio('Assinar documento', $item['codigo'] . ' · ' . $item['titulo']);
?><section class="card module-card" style="max-width:650px;margin:0 auto">
    <div class="card-header">
        <div class="card-title"><i class="bi bi-shield-check me-2" style="color:var(--ore)"></i>Confirmação de identidade</div>
    </div>
    <div class="card-body">
        <p>Você está assinando como <strong><?= formulariosEscape($item['papel']) ?></strong>.</p>
        <p class="muted-text">Revise o documento antes de confirmar. A assinatura registrará a versão atual e seu usuário, data/hora e IP.</p><?php if ($erro): ?><div class="alert-box danger" role="alert"><?= formulariosEscape($erro) ?></div><?php endif; ?><form method="post"><input type="hidden" name="id" value="<?= $aid ?>"><input type="hidden" name="csrf_token" value="<?= formulariosEscape($csrf) ?>"><label class="field-label" for="pin_assinatura">PIN pessoal de assinatura</label><input class="form-control" id="pin_assinatura" type="password" name="pin_assinatura" inputmode="numeric" autocomplete="current-password" maxlength="20" required>
            <div class="form-actions" style="margin-top:1rem"><a class="btn btn-secondary" href="documento.php?id=<?= (int)$item['formulario_id'] ?>">Revisar documento</a><button class="btn btn-primary"><i class="bi bi-pen"></i> Confirmar assinatura</button></div>
        </form>
    </div>
</section><?php formulariosLayoutFim();
