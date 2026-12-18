<?php
header('Location: assinar_documento.php?id=' . (int)($_GET['id'] ?? 0));
exit;
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$aid = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$uid = (int)$_SESSION['usuario_id'];
$s = $conn->prepare("SELECT a.*,r.codigo,r.titulo,r.id formulario_id FROM formularios_assinaturas a JOIN formularios_registros r ON r.id=a.formulario_id WHERE a.id=? AND a.usuario_id=? AND a.status='pendente'");
$s->bind_param('ii', $aid, $uid);
$s->execute();
$item = $s->get_result()->fetch_assoc();
if (!$item) exit('Assinatura não encontrada ou já concluída.');
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) $erro = 'Sessão expirada.';
    else {
        $p = $conn->prepare('SELECT senha_assinatura FROM usuarios WHERE id=?');
        $p->bind_param('i', $uid);
        $p->execute();
        $u = $p->get_result()->fetch_assoc();
        if (!$u || empty($u['senha_assinatura']) || !password_verify((string)$_POST['pin'], $u['senha_assinatura'])) $erro = 'PIN incorreto ou não cadastrado no perfil.';
        else {
            $hash = hash('sha256', $item['formulario_id'] . '|' . $uid . '|' . date('c') . '|' . bin2hex(random_bytes(16)));
            $up = $conn->prepare("UPDATE formularios_assinaturas SET status='assinado',assinado_em=NOW(),ip_assinatura=?,hash_assinatura=? WHERE id=? AND status='pendente'");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $up->bind_param('ssi', $ip, $hash, $aid);
            $up->execute();
            $conn->query("UPDATE formularios_registros r SET status=IF(NOT EXISTS (SELECT 1 FROM formularios_assinaturas a WHERE a.formulario_id=r.id AND a.status='pendente'),'concluido','pendente_assinatura') WHERE r.id=" . (int)$item['formulario_id']);
            header('Location: assinaturas.php?assinado=1');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Assinar <?= formulariosEscape($item['codigo']) ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: #0d1117;
            color: #f0f4f8;
            font-family: Arial
        }

        .box {
            max-width: 520px;
            margin: 12vh auto;
            background: #1a2233;
            padding: 28px;
            border-radius: 14px;
            border: 1px solid rgba(200, 169, 110, .2)
        }

        input {
            width: 100%;
            padding: 13px;
            background: #0d1117;
            color: #fff;
            border: 1px solid #40506b;
            border-radius: 7px;
            margin: 10px 0 18px
        }

        .btn {
            background: #c8a96e;
            border: 0;
            padding: 12px 18px;
            border-radius: 7px;
            font-weight: bold
        }

        .err {
            color: #ff9898
        }
    </style>
</head>

<body>
    <main class="box">
        <h1>Confirmar assinatura</h1>
        <p><?= formulariosEscape($item['codigo']) ?> — <?= formulariosEscape($item['titulo']) ?></p>
        <p>Você está assinando como <b><?= formulariosEscape($item['papel']) ?></b>.</p><?php if ($erro): ?><p class="err"><?= formulariosEscape($erro) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?= formulariosEscape(generateCsrfToken()) ?>"><input type="hidden" name="id" value="<?= $aid ?>"><label>PIN de assinatura</label><input type="password" name="pin" required autofocus><button class="btn">Assinar documento</button></form>
    </main>
</body>

</html>