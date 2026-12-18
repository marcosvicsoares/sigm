<?php
header('Location: formulario.php?tipo=' . (($_GET['tipo'] ?? 'moc') === 'falha' ? 'falha' : 'moc'));
exit;
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$tipo = ($_GET['tipo'] ?? 'moc') === 'falha' ? 'falha' : 'moc';
$funcionarios = formulariosFuncionariosAtivos($conn);
$usuario = formulariosUsuarioAtual($conn, (int)$_SESSION['usuario_id']);
$csrf = generateCsrfToken();
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Novo <?= formulariosEscape(formulariosNomeTipo($tipo)) ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: #0d1117;
            color: #f0f4f8;
            font-family: Arial, sans-serif
        }

        .wrap {
            max-width: 1050px;
            margin: auto;
            padding: 28px
        }

        .box {
            background: #1a2233;
            border: 1px solid rgba(200, 169, 110, .2);
            border-radius: 14px;
            padding: 24px;
            margin: 16px 0
        }

        h1,
        h2 {
            color: #c8a96e
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px
        }

        .full {
            grid-column: 1/-1
        }

        label {
            display: block;
            color: #cdd5e0;
            font-size: .86rem;
            margin-bottom: 6px
        }

        input,
        select,
        textarea {
            width: 100%;
            background: #0d1117;
            color: #f0f4f8;
            border: 1px solid #40506b;
            border-radius: 7px;
            padding: 11px
        }

        textarea {
            min-height: 100px;
            resize: vertical
        }

        .hint {
            color: #8899aa;
            font-size: .8rem
        }

        .buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end
        }

        .btn {
            background: #c8a96e;
            color: #0d1117;
            border: 0;
            border-radius: 8px;
            padding: 12px 18px;
            font-weight: bold;
            text-decoration: none
        }

        .btn.alt {
            background: #263248;
            color: #f0f4f8
        }

        @media(max-width:700px) {
            .grid {
                grid-template-columns: 1fr
            }

            .full {
                grid-column: auto
            }
        }
    </style>
</head>

<body>
    <main class="wrap"><a class="btn alt" href="index.php">← Voltar</a>
        <h1>Novo <?= formulariosEscape(formulariosNomeTipo($tipo)) ?></h1>
        <p class="hint">O solicitante é preenchido automaticamente com o usuário logado. Após salvar, os responsáveis recebem uma pendência de assinatura.</p>
        <form method="post" action="salvar.php"><input type="hidden" name="csrf_token" value="<?= formulariosEscape($csrf) ?>"><input type="hidden" name="tipo" value="<?= $tipo ?>">
            <section class="box">
                <h2>1. Identificação</h2>
                <div class="grid">
                    <div><label>Título / assunto *</label><input name="titulo" required maxlength="255" placeholder="Descreva o documento"></div>
                    <div><label>Data do registro *</label><input type="date" name="data_registro" value="<?= date('Y-m-d') ?>" required></div>
                    <div><label>Solicitante (usuário logado)</label><input value="<?= formulariosEscape($usuario['nome_completo'] ?? '') ?> — <?= formulariosEscape($usuario['matricula'] ?? '') ?>" disabled></div>
                    <div><label>Setor / área</label><input name="area" value="<?= formulariosEscape($usuario['setor'] ?? '') ?>"></div>
                </div>
            </section>
            <?php if ($tipo === 'moc'): ?><section class="box">
                    <h2>2. Mudança e avaliação</h2>
                    <div class="grid">
                        <div class="full"><label>Descrição da mudança *</label><textarea name="descricao_mudanca" required></textarea></div>
                        <div><label>Motivo / justificativa *</label><textarea name="justificativa" required></textarea></div>
                        <div><label>Impactos e riscos identificados *</label><textarea name="impactos_riscos" required></textarea></div>
                        <div><label>Medidas de controle</label><textarea name="medidas_controle"></textarea></div>
                        <div><label>Plano de implementação / etapas</label><textarea name="plano_implementacao"></textarea></div>
                        <div><label>Data prevista de execução</label><input type="date" name="data_execucao"></div>
                        <div><label>Data prevista de encerramento</label><input type="date" name="data_encerramento"></div>
                    </div>
                </section>
                <section class="box">
                    <h2>3. Seção 8 — Responsáveis</h2>
                    <div class="grid"><?php foreach (['responsavel_execucao' => 'Responsável pela execução *', 'apoio_tecnico' => 'Apoio técnico SESMT *', 'responsavel_monitoramento' => 'Responsável pelo monitoramento *', 'validador' => 'Validador da seção 9 *'] as $name => $label): ?><div><label><?= $label ?></label><select name="<?= $name ?>" required>
                                    <option value="">Selecione...</option><?php foreach ($funcionarios as $f): ?><option value="<?= (int)$f['id'] ?>"><?= formulariosEscape($f['nome_completo'] . ' — ' . $f['matricula'] . ' | ' . $f['setor']) ?></option><?php endforeach; ?>
                                </select></div><?php endforeach; ?></div>
                    <p class="hint">A seção 9 ficará pendente para o validador assinar com o PIN pessoal cadastrado no perfil.</p>
                </section>
            <?php else: ?><section class="box">
                    <h2>2. Análise do evento</h2>
                    <div class="grid">
                        <div><label>Data e local da ocorrência *</label><input name="local_data" required></div>
                        <div><label>Classificação / severidade</label><select name="severidade">
                                <option>Baixa</option>
                                <option selected>Moderada</option>
                                <option>Alta</option>
                                <option>Crítica</option>
                            </select></div>
                        <div class="full"><label>Descrição do problema / evento *</label><textarea name="descricao_evento" required></textarea></div>
                        <div><label>Causa imediata *</label><textarea name="causa_imediata" required></textarea></div>
                        <div><label>Causa raiz / método dos 5 porquês *</label><textarea name="causa_raiz" required></textarea></div>
                        <div><label>Ações corretivas e preventivas *</label><textarea name="acoes" required></textarea></div>
                        <div><label>Evidências / observações</label><textarea name="evidencias"></textarea></div>
                        <div><label>Prazo para conclusão</label><input type="date" name="prazo"></div>
                        <div><label>Quem fará a retomada</label><input value="<?= formulariosEscape($usuario['nome_completo'] ?? '') ?> — <?= formulariosEscape($usuario['matricula'] ?? '') ?> (quem está preenchendo)" disabled><input type="hidden" name="responsavel_retomada" value="<?= (int)$_SESSION['usuario_id'] ?>"></div>
                    </div>
                </section><?php endif; ?>
            <div class="buttons"><a class="btn alt" href="index.php">Cancelar</a><button class="btn" type="submit">Salvar e gerar pendências</button></div>
        </form>
    </main>
</body>

</html>