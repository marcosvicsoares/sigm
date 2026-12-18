<?php
header('Location: documento.php?id=' . (int)($_GET['id'] ?? 0));
exit;
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$id = (int)($_GET['id'] ?? 0);
$s = $conn->prepare("SELECT r.*,u.nome_completo solicitante FROM formularios_registros r LEFT JOIN usuarios u ON u.id=r.criado_por WHERE r.id=?");
$s->bind_param('i', $id);
$s->execute();
$r = $s->get_result()->fetch_assoc();
if (!$r) exit('Documento não encontrado.');
$dados = json_decode($r['dados_json'], true) ?: [];
$a = $conn->prepare("SELECT a.*,u.nome_completo,u.matricula FROM formularios_assinaturas a JOIN usuarios u ON u.id=a.usuario_id WHERE a.formulario_id=? ORDER BY a.id");
$a->bind_param('i', $id);
$a->execute();
$assinaturas = $a->get_result();
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= formulariosEscape($r['codigo']) ?> | SIGM</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: #0d1117;
            color: #f0f4f8;
            font-family: Arial
        }

        .wrap {
            max-width: 1050px;
            margin: auto;
            padding: 28px
        }

        .head,
        .box {
            background: #1a2233;
            border: 1px solid rgba(200, 169, 110, .2);
            border-radius: 14px;
            padding: 22px;
            margin: 16px 0
        }

        .head {
            display: flex;
            justify-content: space-between;
            gap: 20px
        }

        .muted {
            color: #8899aa
        }

        .tag {
            padding: 7px 10px;
            border-radius: 20px;
            background: #3c2d12;
            color: #e8a838;
            white-space: nowrap
        }

        .concluido {
            background: #153c28;
            color: #65d692
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px
        }

        .field {
            background: #0d1117;
            padding: 13px;
            border-radius: 8px
        }

        .field b {
            display: block;
            color: #c8a96e;
            font-size: .78rem;
            text-transform: uppercase;
            margin-bottom: 5px
        }

        .btn {
            display: inline-block;
            background: #c8a96e;
            color: #0d1117;
            border-radius: 7px;
            padding: 10px 14px;
            text-decoration: none;
            font-weight: bold
        }

        .ok {
            color: #65d692
        }

        .wait {
            color: #e8a838
        }

        @media(max-width:700px) {
            .head {
                display: block
            }

            .grid {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body>
    <main class="wrap"><a class="btn" href="index.php">← Formulários</a>
        <section class="head">
            <div><span class="muted">DOCUMENTO CONTROLADO</span>
                <h1><?= formulariosEscape($r['codigo']) ?></h1>
                <p><?= formulariosEscape(formulariosNomeTipo($r['tipo'])) ?> · <?= formulariosEscape($r['titulo']) ?></p>
                <p class="muted">Solicitante: <?= formulariosEscape($r['solicitante'] ?: '—') ?> · <?= date('d/m/Y H:i', strtotime($r['criado_em'])) ?></p>
            </div><span class="tag <?= $r['status'] === 'concluido' ? 'concluido' : '' ?>"><?= $r['status'] === 'concluido' ? 'Concluído' : ($r['status'] === 'aguardando_moc' ? 'Aguardando vínculo do MOC' : 'Pendente de assinatura') ?></span>
        </section>
        <section class="box">
            <h2>Dados preenchidos</h2>
            <div class="grid"><?php foreach ($dados as $key => $value): if ($key === 'tipo' || is_array($value) || $value === '') continue;
                                    $label = ucwords(str_replace('_', ' ', (string)$key)); ?><div class="field"><b><?= formulariosEscape($label) ?></b><?= nl2br(formulariosEscape($value)) ?></div><?php endforeach; ?></div>
        </section>
        <section class="box">
            <h2>Fluxo de assinaturas</h2>
            <div class="grid"><?php while ($sig = $assinaturas->fetch_assoc()): ?><div class="field"><b><?= formulariosEscape($sig['papel']) ?></b><?= formulariosEscape($sig['nome_completo']) ?> — <?= formulariosEscape($sig['matricula']) ?><br><span class="<?= $sig['status'] === 'assinado' ? 'ok' : 'wait' ?>"><?= $sig['status'] === 'assinado' ? 'Assinado em ' . date('d/m/Y H:i', strtotime($sig['assinado_em'])) : 'Pendente' ?></span><?php if ($sig['status'] === 'pendente' && (int)$sig['usuario_id'] === (int)$_SESSION['usuario_id']): ?><br><a class="btn" href="assinar.php?id=<?= (int)$sig['id'] ?>">Assinar agora</a><?php endif; ?></div><?php endwhile; ?></div>
        </section>
    </main>
</body>

</html>