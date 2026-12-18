<?php
header('Location: pendencias.php');
exit;
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$uid = (int)$_SESSION['usuario_id'];
$stmt = $conn->prepare("SELECT a.*,r.codigo,r.tipo,r.titulo FROM formularios_assinaturas a JOIN formularios_registros r ON r.id=a.formulario_id WHERE a.usuario_id=? AND a.status='pendente' ORDER BY a.solicitado_em DESC");
$stmt->bind_param('i', $uid);
$stmt->execute();
$itens = $stmt->get_result();
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Assinaturas pendentes</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: #0d1117;
            color: #f0f4f8;
            font-family: Arial
        }

        .wrap {
            max-width: 1000px;
            margin: auto;
            padding: 30px
        }

        .panel {
            background: #1a2233;
            border: 1px solid rgba(200, 169, 110, .2);
            border-radius: 14px;
            padding: 22px;
            margin-top: 20px
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        td,
        th {
            padding: 12px;
            border-bottom: 1px solid #33405a;
            text-align: left
        }

        th {
            color: #c8a96e
        }

        .btn {
            background: #c8a96e;
            color: #0d1117;
            border: 0;
            border-radius: 7px;
            padding: 9px 13px;
            font-weight: bold;
            text-decoration: none
        }

        .muted {
            color: #8899aa
        }
    </style>
</head>

<body>
    <main class="wrap"><a class="btn" href="index.php">← Formulários</a>
        <h1>Minhas assinaturas pendentes</h1>
        <p class="muted">Confirme o documento usando seu PIN de assinatura.</p>
        <section class="panel">
            <table>
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Tipo</th>
                        <th>Papel</th>
                        <th>Solicitado em</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody><?php if ($itens->num_rows === 0): ?><tr>
                            <td colspan="5">Nenhuma assinatura pendente.</td>
                        </tr><?php endif;
                            while ($r = $itens->fetch_assoc()): ?><tr>
                            <td><b><?= formulariosEscape($r['codigo']) ?></b><br><?= formulariosEscape($r['titulo']) ?></td>
                            <td><?= formulariosEscape(formulariosNomeTipo($r['tipo'])) ?></td>
                            <td><?= formulariosEscape($r['papel']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($r['solicitado_em'])) ?></td>
                            <td><a class="btn" href="assinar.php?id=<?= (int)$r['id'] ?>">Assinar</a></td>
                        </tr><?php endwhile; ?></tbody>
            </table>
        </section>
    </main>
</body>

</html>