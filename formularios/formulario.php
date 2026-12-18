<?php
require_once('../auth.php');
require_once('../helpers/formularios.php');
formulariosGarantirTabelas($conn);
$formularioId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (array_key_exists('id', $_GET) && ($formularioId === false || (int)$formularioId < 1)) {
    http_response_code(400);
    exit('Identificador de documento inválido.');
}
$formularioId = $formularioId === false ? 0 : (int)$formularioId;
$emEdicao = $formularioId > 0;
$registro = null;
$valores = [];
if ($emEdicao) {
    $stmt = $conn->prepare('SELECT id,tipo,codigo,titulo,dados_json,criado_por,criado_em FROM formularios_registros WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $formularioId);
    $stmt->execute();
    $registro = $stmt->get_result()->fetch_assoc();
    if (!$registro) {
        http_response_code(404);
        exit('Documento não encontrado.');
    }
    if (!formulariosPodeEditar($conn, $formularioId, (int)$_SESSION['usuario_id'])) {
        http_response_code(403);
        exit('Somente o criador ou um responsável por assinatura pode editar este documento.');
    }
    $valores = json_decode($registro['dados_json'], true);
    $valores = is_array($valores) ? $valores : [];
}
$tipo = $emEdicao ? (string)$registro['tipo'] : ((($_GET['tipo'] ?? 'moc') === 'falha') ? 'falha' : 'moc');
$modelo = formulariosModelo($tipo);
$funcionarios = $tipo === 'moc' ? formulariosFuncionariosAtivos($conn) : [];
$estoque = $tipo === 'moc' ? formulariosItensEstoque($conn) : [];
$usuario = formulariosUsuarioAtual($conn, $emEdicao ? (int)$registro['criado_por'] : (int)$_SESSION['usuario_id']);
$csrf = generateCsrfToken();
$mocs = [];
$mocAtualId = (int)($valores['moc_relacionado_id'] ?? 0);
if ($tipo === 'falha' && $emEdicao) {
    $stmt = $conn->prepare("SELECT r.id,r.codigo,r.titulo,r.status,u.nome_completo AS moc_criador FROM formularios_registros r LEFT JOIN usuarios u ON u.id=r.criado_por WHERE r.tipo='moc' AND (r.status<>'cancelado' OR r.id=?) ORDER BY r.id DESC");
    $stmt->bind_param('i', $mocAtualId);
    $stmt->execute();
    $mocs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
$anexos = $tipo === 'falha' && $emEdicao ? formulariosAnexos($conn, $formularioId) : [];
function formularioCampo(array $f, array $funcionarios = [], array $estoque = [], array $valores = [], array $mocs = [], bool $emEdicao = false): void
{
    [$key, $label] = $f;
    $type = $f[2] ?? 'textarea';
    $name = 'dados[' . $key . ']';
    $value = $valores[$key] ?? null;
    $fieldClass = in_array($type, ['textarea', 'table', 'stock_table', 'employees', 'moc_reference'], true)
        || ($type === 'checks' && count($f[3] ?? []) >= 5)
        ? 'full'
        : '';
    echo '<div class="form-field ' . $fieldClass . '"' . ($type === 'moc_reference' ? ' id="field-numero_moc"' : '') . '>';
    echo '<label class="field-label" for="f_' . formulariosEscape($key) . '">' . formulariosEscape($label) . '</label>';
    if ($type === 'checks') {
        echo '<div class="check-list">';
        foreach ($f[3] as $opt) {
            $checked = is_array($value) && in_array($opt, $value, true);
            echo '<label class="check-option"><input type="checkbox" name="dados[' . formulariosEscape($key) . '][]" value="' . formulariosEscape($opt) . '"' . ($checked ? ' checked' : '') . '> ' . formulariosEscape($opt) . '</label>';
        }
        echo '</div>';
    } elseif ($type === 'employees') {
        $pickerId = 'employee_options_' . $key;
        echo '<div class="employee-picker"><div class="employee-picker-control"><input class="form-control" id="f_' . formulariosEscape($key) . '" type="search" autocomplete="off" placeholder="Pesquisar colaborador..." aria-label="Pesquisar colaborador" aria-controls="' . formulariosEscape($pickerId) . '" oninput="filtrarFuncionarios(\'' . formulariosEscape($key) . '\')" onfocus="filtrarFuncionarios(\'' . formulariosEscape($key) . '\')"><button class="btn-add-item" type="button" aria-label="Adicionar colaborador selecionado" title="Adicionar colaborador" onclick="adicionarPrimeiroFuncionario(\'' . formulariosEscape($key) . '\')"><i class="bi bi-plus-lg"></i></button></div>';
        echo '<div class="employee-options" id="' . formulariosEscape($pickerId) . '" role="listbox" hidden>';
        foreach ($funcionarios as $employee) {
            $employeeSearch = $employee['nome_completo'] . ' ' . $employee['matricula'] . ' ' . $employee['setor'] . ' ' . $employee['funcao'];
            echo '<button class="employee-option" type="button" role="option" data-employee-option data-employee-id="' . (int)$employee['id'] . '" data-search="' . formulariosEscape($employeeSearch) . '" onclick="adicionarFuncionario(\'' . formulariosEscape($key) . '\',' . (int)$employee['id'] . ')">' . formulariosEscape($employee['nome_completo'] . ' · ' . $employee['matricula'] . ' · ' . $employee['setor']) . '</button>';
        }
        echo '<div class="picker-empty" data-picker-empty hidden>Nenhum colaborador encontrado.</div></div><div class="employee-selected" id="employee_selected_' . formulariosEscape($key) . '" aria-live="polite">';
        foreach ((array)$value as $person) {
            if (!is_array($person) || empty($person['id'])) continue;
            $personName = (string)($person['nome'] ?? 'Colaborador');
            echo '<span class="employee-chip" title="' . formulariosEscape($personName . ' · ' . ($person['matricula'] ?? '') . ' · ' . ($person['setor'] ?? '')) . '"><input type="hidden" name="dados[' . formulariosEscape($key) . '][]" value="' . (int)$person['id'] . '"><span>' . formulariosEscape($personName) . '</span><button class="employee-chip-remove" type="button" aria-label="Remover ' . formulariosEscape($personName) . '" onclick="this.closest(\'.employee-chip\').remove();filtrarFuncionarios(\'' . formulariosEscape($key) . '\')">×</button></span>';
        }
        echo '</div></div>';
    } elseif ($type === 'employee') {
        $required = in_array($key, ['implementado_por', 'monitorado_por'], true);
        echo '<select class="form-select" id="f_' . formulariosEscape($key) . '" name="' . $name . '"' . ($required ? ' required' : '') . '><option value="">Selecione um funcionário</option>';
        $selectedId = (int)(is_array($value) ? ($value['id'] ?? 0) : 0);
        $found = false;
        foreach ($funcionarios as $employee) {
            $selected = $selectedId === (int)$employee['id'];
            $found = $found || $selected;
            echo '<option value="' . (int)$employee['id'] . '"' . ($selected ? ' selected' : '') . '>' . formulariosEscape($employee['nome_completo'] . ' · ' . $employee['matricula'] . ' · ' . $employee['setor']) . '</option>';
        }
        if ($selectedId && !$found && is_array($value)) echo '<option value="' . $selectedId . '" selected>' . formulariosEscape(($value['nome'] ?? 'Funcionário') . ' · cadastro inativo') . '</option>';
        echo '</select>';
    } elseif ($type === 'moc_reference') {
        if (!$emEdicao) {
            echo '<p class="muted-text">Após salvar a análise, o responsável poderá vinculá-la a um MOC existente.</p>';
        } else {
            echo '<select class="form-select" id="f_' . formulariosEscape($key) . '" name="moc_relacionado_id"><option value="0">Aguardando vinculação do MOC</option>';
            foreach ($mocs as $moc) {
                echo '<option value="' . (int)$moc['id'] . '" data-responsavel="' . formulariosEscape($moc['moc_criador'] ?? '') . '"' . ((int)$moc['id'] === (int)($valores['moc_relacionado_id'] ?? 0) ? ' selected' : '') . '>' . formulariosEscape($moc['codigo'] . ' · ' . $moc['titulo'] . ($moc['status'] === 'cancelado' ? ' · cancelado' : '')) . '</option>';
            }
            echo '</select><small class="muted-text">Ao vincular, a retomada será atribuída ao criador do MOC selecionado.</small>';
            if (empty($valores['moc_relacionado_id']) && !empty($value)) echo '<small class="muted-text">Referência antiga informada: ' . formulariosEscape($value) . ' · selecione um MOC cadastrado para concluir o vínculo.</small>';
        }
    } elseif ($type === 'stock_table') {
        echo '<div class="stock-picker"><div class="stock-search-control"><i class="bi bi-search" aria-hidden="true"></i><input class="form-control" id="f_' . formulariosEscape($key) . '" type="search" autocomplete="off" placeholder="Digite nome, código, CA ou patrimônio..." aria-label="Pesquisar materiais" aria-controls="stock_options_' . formulariosEscape($key) . '" oninput="filtrarItensEstoque(\'' . formulariosEscape($key) . '\')" onfocus="filtrarItensEstoque(\'' . formulariosEscape($key) . '\')"></div>';
        echo '<div class="stock-search-results" id="stock_options_' . formulariosEscape($key) . '" role="listbox" hidden>';
        foreach ($estoque as $item) {
            if (!empty($item['codigo_ca']) && $item['codigo_ca'] !== 'N/A') {
                $stockCode = 'CA: ' . $item['codigo_ca'];
            } elseif (!empty($item['codigo_patrimonio']) && $item['codigo_patrimonio'] !== 'N/A') {
                $stockCode = 'PAT: ' . $item['codigo_patrimonio'];
            } elseif (!empty($item['codigo_produto'])) {
                $stockCode = 'Cód: ' . $item['codigo_produto'];
            } else {
                $stockCode = 'ID: ' . $item['produto_id'];
            }
            $stockLabel = $item['nome'] . (!empty($item['tamanho']) ? ' · ' . $item['tamanho'] : '');
            $stockSearch = $stockLabel . ' ' . $stockCode . ' ' . ($item['codigo_patrimonio'] ?? '') . ' ' . ($item['codigo_produto'] ?? '');
            echo '<button class="stock-search-option" type="button" role="option" data-stock-option data-stock-id="' . (int)$item['estoque_id'] . '" data-search="' . formulariosEscape($stockSearch) . '" data-code="' . formulariosEscape($stockCode) . '" data-label="' . formulariosEscape($stockLabel) . '" data-spec="' . formulariosEscape(trim(($item['descricao'] ?? '') . (!empty($item['local_setor']) ? ' · ' . $item['local_setor'] : ''))) . '" data-unit="' . formulariosEscape($item['unidade_medida'] ?? 'UN') . '" data-balance="' . (int)$item['quantidade'] . '" onclick="adicionarItemEstoque(\'' . formulariosEscape($key) . '\',' . (int)$item['estoque_id'] . ')"><span>' . formulariosEscape($stockLabel) . '</span><small>' . formulariosEscape($stockCode . ' · saldo ' . (int)$item['quantidade']) . '</small></button>';
        }
        echo '<div class="picker-empty" data-picker-empty hidden>Nenhum item encontrado.</div></div><div class="table-wrap"><table class="module-table stock-selected-table"><thead><tr><th>Código</th><th>Descrição</th><th>Qtd.</th><th class="row-action-heading"><span class="visually-hidden">Ações</span></th></tr></thead><tbody id="rows_' . formulariosEscape($key) . '">';
        foreach ((array)$value as $index => $row) {
            if (!is_array($row)) continue;
            $stockId = (int)($row[5] ?? 0);
            if (!$stockId || !isset($estoque[$stockId])) {
                echo '<tr><td colspan="4">' . formulariosEscape(($row[0] ?? '') . ' · ' . ($row[2] ?? '') . ' ' . ($row[3] ?? '')) . '<small class="stock-item-details">Registro anterior sem vínculo ao estoque; será preservado.</small></td></tr>';
                continue;
            }
            $item = $estoque[$stockId];
            $code = !empty($item['codigo_ca']) && $item['codigo_ca'] !== 'N/A' ? 'CA: ' . $item['codigo_ca'] : (!empty($item['codigo_patrimonio']) && $item['codigo_patrimonio'] !== 'N/A' ? 'PAT: ' . $item['codigo_patrimonio'] : (!empty($item['codigo_produto']) ? 'Cód: ' . $item['codigo_produto'] : 'ID: ' . $item['produto_id']));
            $spec = trim(($item['descricao'] ?? '') . (!empty($item['local_setor']) ? ' · ' . $item['local_setor'] : ''));
            $rowName = $name . '[' . (int)$index . ']';
            echo '<tr data-row-index="' . (int)$index . '" data-stock-id="' . $stockId . '"><td><span class="stock-code">' . formulariosEscape($code) . '</span><input type="hidden" name="' . $rowName . '[0]" value="' . $stockId . '"></td><td><strong>' . formulariosEscape($item['nome'] . (!empty($item['tamanho']) ? ' · ' . $item['tamanho'] : '')) . '</strong><small class="stock-item-details">' . formulariosEscape($spec ?: ('Un. ' . ($item['unidade_medida'] ?? 'UN') . ' · Saldo ' . (int)$item['quantidade'])) . '</small><input type="hidden" name="' . $rowName . '[1]" value="' . formulariosEscape($spec) . '"><input type="hidden" name="' . $rowName . '[3]" value="' . formulariosEscape($item['unidade_medida'] ?? 'UN') . '"><input type="hidden" name="' . $rowName . '[4]" value="' . (int)$item['quantidade'] . '"><input type="hidden" name="' . $rowName . '[5]" value="' . $stockId . '"></td><td><input class="form-control stock-quantity" type="number" min="1" step="1" required name="' . $rowName . '[2]" value="' . formulariosEscape($row[2] ?? '1') . '" aria-label="Quantidade solicitada"></td><td class="row-action-cell"><button class="btn-row-remove" type="button" aria-label="Excluir item" title="Excluir item" onclick="this.closest(\'tr\').remove();filtrarItensEstoque(\'' . formulariosEscape($key) . '\')"><i class="bi bi-trash3"></i></button></td></tr>';
        }
        echo '</tbody></table></div></div>';
    } elseif ($type === 'table') {
        echo '<div class="table-wrap"><table class="module-table"><thead><tr>';
        foreach ($f[3] as $col) echo '<th>' . formulariosEscape($col) . '</th>';
        echo '<th class="row-action-heading"><span class="visually-hidden">Ações</span></th></tr></thead><tbody id="rows_' . formulariosEscape($key) . '">';
        $existingRows = is_array($value) ? array_values($value) : [];
        $rowCount = max(1, count($existingRows));
        if (!$emEdicao && !$existingRows) $rowCount = 3;
        for ($i = 0; $i < $rowCount; $i++) {
            echo '<tr data-row-index="' . $i . '">';
            foreach ($f[3] as $j => $col) echo '<td><input class="form-control" data-column="' . $j . '" name="' . $name . '[' . $i . '][' . $j . ']" value="' . formulariosEscape($existingRows[$i][$j] ?? '') . '" aria-label="' . formulariosEscape($col) . '"' . ($col === 'Tipo' ? ' placeholder="Corretiva / Preventiva"' : '') . '></td>';
            echo '<td class="row-action-cell"><button class="btn-row-remove" type="button" aria-label="Excluir linha" title="Excluir linha" onclick="removeFormRow(this)"><i class="bi bi-trash3"></i></button></td></tr>';
        }
        echo '</tbody></table></div><button class="btn btn-secondary" type="button" style="margin-top:.65rem" onclick="addFormRow(\'' . formulariosEscape($key) . '\',' . (int)count($f[3]) . ')"><i class="bi bi-plus"></i> Adicionar linha</button>';
    } elseif ($type === 'textarea') {
        echo '<textarea class="form-control" id="f_' . formulariosEscape($key) . '" name="' . $name . '" rows="3">' . formulariosEscape($value ?? '') . '</textarea>';
    } else {
        echo '<input class="form-control" id="f_' . formulariosEscape($key) . '" type="' . formulariosEscape($type) . '" name="' . $name . '" value="' . formulariosEscape(is_scalar($value) ? $value : '') . '">';
    }
    echo '</div>';
}
formulariosLayoutInicio($emEdicao ? 'Editar documento ' . $registro['codigo'] : 'Preencher formulário', formulariosNomeTipo($tipo) . ' · Documento controlado TCM');
?><form method="post" action="salvar.php" enctype="multipart/form-data" class="screen-only"><input type="hidden" name="csrf_token" value="<?= formulariosEscape($csrf) ?>"><input type="hidden" name="tipo" value="<?= $tipo ?>"><?php if ($emEdicao): ?><input type="hidden" name="id" value="<?= $formularioId ?>"><?php endif; ?>
    <section class="card module-card" style="margin-bottom:1rem">
        <div class="card-header">
            <div class="card-title">Identificação do documento</div>
        </div>
        <div class="card-body form-grid">
            <div class="form-field"><label class="field-label">Nº do documento</label><input class="form-control" value="<?= formulariosEscape($emEdicao ? $registro['codigo'] : 'Gerado ao salvar') ?>" disabled></div>
            <div class="form-field"><label class="field-label">Data de abertura / registro</label><input class="form-control" value="<?= $emEdicao ? date('d/m/Y', strtotime($registro['criado_em'] ?? 'now')) : date('d/m/Y') ?>" disabled></div>
            <div class="form-field"><label class="field-label">Solicitante / Identificado por</label><input class="form-control" value="<?= formulariosEscape($usuario['nome_completo'] ?? '') ?> — <?= formulariosEscape($usuario['matricula'] ?? '') ?>" disabled></div>
            <div class="form-field"><label class="field-label">Área / setor</label><input class="form-control" value="<?= formulariosEscape($usuario['setor'] ?? '') ?>" disabled></div><?php if ($tipo === 'moc'): ?><div class="form-field full"><label class="field-label">Título da mudança *</label><input class="form-control" name="titulo" value="<?= formulariosEscape($registro['titulo'] ?? '') ?>" required maxlength="255"></div><?php else: ?><div class="form-field full"><label class="field-label">Resumo da falha *</label><input class="form-control" name="titulo" value="<?= formulariosEscape($registro['titulo'] ?? '') ?>" required maxlength="255"></div><?php endif; ?>
        </div>
    </section>
    <?php foreach ($modelo as [$n, $titulo, $campos]): ?><section class="card module-card" style="margin-bottom:1rem">
            <div class="card-header">
                <div class="card-title"><span class="section-number"><?= $n ?></span><?= formulariosEscape($titulo) ?></div>
            </div>
            <div class="card-body form-grid">
                <?php if ($tipo === 'moc' && $n === '8'): ?><div class="form-field full"><label class="field-label">Solicitante / gestor da área</label><input class="form-control" value="<?= formulariosEscape(($usuario['nome_completo'] ?? '') . ' · ' . ($usuario['funcao'] ?? '')) ?>" disabled></div><?php foreach (['responsavel_execucao' => 'Responsável pela execução', 'apoio_engenharia' => 'Apoio técnico (Engenharia)', 'apoio_sesmt' => 'SESMT / Segurança', 'responsavel_monitoramento' => 'Responsável pelo monitoramento'] as $key => $label): $selected = $valores['responsaveis'][$key] ?? []; ?><div class="form-field"><label class="field-label"><?= formulariosEscape($label) ?> *</label><select class="form-select" name="responsaveis[<?= $key ?>]" required>
                                <option value="">Selecione no cadastro</option><?php foreach ($funcionarios as $f): ?><option value="<?= (int)$f['id'] ?>" <?= (int)($selected['id'] ?? 0) === (int)$f['id'] ? 'selected' : '' ?>><?= formulariosEscape($f['nome_completo'] . ' · ' . $f['matricula'] . ' · ' . $f['setor']) ?></option><?php endforeach; ?><?php if (!empty($selected['id']) && !array_filter($funcionarios, static fn($f) => (int)$f['id'] === (int)$selected['id'])): ?><option value="<?= (int)$selected['id'] ?>" selected><?= formulariosEscape(($selected['nome'] ?? 'Funcionário') . ' · cadastro inativo') ?></option><?php endif; ?>
                            </select></div><?php endforeach; ?>
                <?php elseif ($tipo === 'moc' && $n === '9'): ?><div class="form-field"><label class="field-label">Validador do corpo técnico *</label><select class="form-select" name="responsaveis[validador]" required>
                            <option value="">Selecione no cadastro</option><?php $selected = $valores['responsaveis']['validador'] ?? []; foreach ($funcionarios as $f): ?><option value="<?= (int)$f['id'] ?>" <?= (int)($selected['id'] ?? 0) === (int)$f['id'] ? 'selected' : '' ?>><?= formulariosEscape($f['nome_completo'] . ' · ' . $f['matricula'] . ' · ' . $f['funcao']) ?></option><?php endforeach; ?><?php if (!empty($selected['id']) && !array_filter($funcionarios, static fn($f) => (int)$f['id'] === (int)$selected['id'])): ?><option value="<?= (int)$selected['id'] ?>" selected><?= formulariosEscape(($selected['nome'] ?? 'Funcionário') . ' · cadastro inativo') ?></option><?php endif; ?>
                        </select></div><?php foreach ($campos as $field) formularioCampo($field, $funcionarios, $estoque, $valores, $mocs, $emEdicao); ?><div class="form-field full">
                        <div class="muted-text">A validação será encaminhada ao PIN do validador selecionado na seção 9.</div>
                    </div>
                    <?php else: foreach ($campos as $field) formularioCampo($field, $funcionarios, $estoque, $valores, $mocs, $emEdicao);
                    if ($tipo === 'falha' && $n === '1'): ?><div class="form-field"><label class="field-label">Área / setor</label><input class="form-control" value="<?= formulariosEscape($usuario['setor'] ?? '') ?>" disabled></div>
                        <div class="form-field"><label class="field-label">Identificado por</label><input class="form-control" value="<?= formulariosEscape($usuario['nome_completo'] ?? '') ?>" disabled></div><?php endif;
                                                                                                                                                                                                            if ($tipo === 'falha' && $n === '6'): $retomada = $valores['responsaveis']['responsavel_retomada']['nome'] ?? ''; ?><div class="form-field"><label class="field-label" for="retomada-display">Responsável pela retomada da operação</label><input class="form-control" id="retomada-display" data-default="<?= formulariosEscape($usuario['nome_completo'] ?? '') ?>" value="<?= formulariosEscape($retomada !== '' ? $retomada : (($valores['moc_relacionado_id'] ?? null) ? 'Aguardando assinatura do MOC vinculado' : 'Será definido pelo criador do MOC vinculado')) ?>" disabled></div><?php endif;
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            endif; ?>
            </div>
        </section><?php endforeach; ?>
    <?php if ($tipo === 'falha'): ?><section class="card module-card" style="margin-bottom:1rem"><div class="card-header"><div class="card-title">Anexos da análise</div></div><div class="card-body"><?php if ($anexos): ?><ul><?php foreach ($anexos as $anexo): ?><li><?= formulariosEscape($anexo['nome_original']) ?> · <?= number_format((int)$anexo['tamanho_bytes'] / 1048576, 2, ',', '.') ?> MB</li><?php endforeach; ?></ul><?php endif; ?><label class="field-label" for="anexos">Adicionar imagem, vídeo ou PDF</label><input class="form-control" id="anexos" type="file" name="anexos[]" accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mov,.pdf" multiple data-existing-count="<?= count($anexos) ?>"><small class="muted-text">Máximo de 5 arquivos por análise, até 50 MB cada. Os anexos existentes são preservados.</small><div class="muted-text" id="anexos_feedback" aria-live="polite"></div></div></section><?php endif; ?>
    <?php if ($emEdicao): ?><section class="card module-card"><div class="card-header"><div class="card-title">Controle de edição</div></div><div class="card-body"><label class="field-label" for="motivo_edicao">Motivo da edição *</label><textarea class="form-control" id="motivo_edicao" name="motivo_edicao" maxlength="500" rows="3" required></textarea><p class="muted-text">A versão e as assinaturas atuais serão arquivadas. As assinaturas serão reiniciadas após salvar.</p></div></section><?php endif; ?>
    <div class="form-actions" style="justify-content:flex-end;margin:1.2rem 0 2rem"><a href="<?= $emEdicao ? 'documento.php?id=' . $formularioId : 'painel.php' ?>" class="btn btn-secondary">Cancelar</a><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> <?= $emEdicao ? 'Salvar edição e reiniciar assinaturas' : 'Salvar formulário' ?></button></div>
</form>
<script>
    function normalizarBusca(valor) {
        return valor.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
    }

    function filtrarFuncionarios(key) {
        const input = document.getElementById('f_' + key);
        const options = document.getElementById('employee_options_' + key);
        const selected = new Set(Array.from(document.querySelectorAll('#employee_selected_' + key + ' input')).map(item => item.value));
        const termo = normalizarBusca(input.value.trim());
        let encontrados = 0;

        options.querySelectorAll('[data-employee-option]').forEach(option => {
            const corresponde = !selected.has(option.dataset.employeeId)
                && normalizarBusca(option.dataset.search).includes(termo)
                && encontrados < 12;
            option.hidden = !corresponde;
            if (corresponde) encontrados++;
        });
        options.querySelector('[data-picker-empty]').hidden = encontrados > 0 || termo === '';
        options.hidden = encontrados === 0 && termo === '';
    }

    function adicionarPrimeiroFuncionario(key) {
        const options = document.getElementById('employee_options_' + key);
        const option = Array.from(options.querySelectorAll('[data-employee-option]')).find(item => !item.hidden);
        if (option) adicionarFuncionario(key, option.dataset.employeeId);
    }

    function adicionarFuncionario(key, id) {
        const options = document.getElementById('employee_options_' + key);
        const option = Array.from(options.querySelectorAll('[data-employee-option]'))
            .find(item => item.dataset.employeeId === String(id));
        const selected = document.getElementById('employee_selected_' + key);
        if (!option || selected.querySelector('input[value="' + id + '"]')) return;

        const nome = option.textContent.trim().split(' · ')[0];
        const chip = document.createElement('span');
        chip.className = 'employee-chip';
        chip.title = option.textContent.trim();

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'dados[' + key + '][]';
        hidden.value = id;
        chip.appendChild(hidden);

        const label = document.createElement('span');
        label.textContent = nome;
        chip.appendChild(label);

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'employee-chip-remove';
        remove.setAttribute('aria-label', 'Remover ' + nome);
        remove.textContent = '×';
        remove.addEventListener('click', () => {
            chip.remove();
            filtrarFuncionarios(key);
        });
        chip.appendChild(remove);
        selected.appendChild(chip);

        const input = document.getElementById('f_' + key);
        input.value = '';
        filtrarFuncionarios(key);
        input.focus();
    }

    function filtrarItensEstoque(key) {
        const input = document.getElementById('f_' + key);
        const results = document.getElementById('stock_options_' + key);
        const rows = document.getElementById('rows_' + key);
        const selected = new Set(Array.from(rows.rows).map(row => row.dataset.stockId));
        const termo = normalizarBusca(input.value.trim());
        let encontrados = 0;

        results.querySelectorAll('[data-stock-option]').forEach(option => {
            const corresponde = !selected.has(option.dataset.stockId)
                && normalizarBusca(option.dataset.search).includes(termo)
                && encontrados < 12;
            option.hidden = !corresponde;
            if (corresponde) encontrados++;
        });
        results.querySelector('[data-picker-empty]').hidden = encontrados > 0 || termo === '';
        results.hidden = encontrados === 0 && termo === '';
    }

    function adicionarItemEstoque(key, id) {
        const results = document.getElementById('stock_options_' + key);
        const option = Array.from(results.querySelectorAll('[data-stock-option]'))
            .find(item => item.dataset.stockId === String(id));
        const body = document.getElementById('rows_' + key);
        if (!option) return;

        const existente = Array.from(body.rows).find(row => row.dataset.stockId === String(id));
        if (existente) {
            existente.querySelector('input[type="number"]').focus();
            return;
        }

        const index = Array.from(body.rows).reduce((max, row) => Math.max(max, Number(row.dataset.rowIndex) || 0), -1) + 1;
        const row = body.insertRow();
        row.dataset.rowIndex = index;
        row.dataset.stockId = id;
        const name = 'dados[' + key + '][' + index + ']';

        const codeCell = row.insertCell();
        const code = document.createElement('span');
        code.className = 'stock-code';
        code.textContent = option.dataset.code;
        codeCell.appendChild(code);
        adicionarCampoOculto(codeCell, name + '[0]', id);

        const descriptionCell = row.insertCell();
        const description = document.createElement('strong');
        description.textContent = option.dataset.label;
        descriptionCell.appendChild(description);
        const details = document.createElement('small');
        details.className = 'stock-item-details';
        details.textContent = option.dataset.spec || ('Un. ' + option.dataset.unit + ' · Saldo ' + option.dataset.balance);
        descriptionCell.appendChild(details);
        adicionarCampoOculto(descriptionCell, name + '[1]', option.dataset.spec);
        adicionarCampoOculto(descriptionCell, name + '[3]', option.dataset.unit);
        adicionarCampoOculto(descriptionCell, name + '[4]', option.dataset.balance);

        const quantityCell = row.insertCell();
        const quantity = document.createElement('input');
        quantity.className = 'form-control stock-quantity';
        quantity.type = 'number';
        quantity.min = '1';
        quantity.step = '1';
        quantity.value = '1';
        quantity.required = true;
        quantity.name = name + '[2]';
        quantity.setAttribute('aria-label', 'Quantidade solicitada para ' + option.dataset.label);
        quantityCell.appendChild(quantity);

        const actionCell = row.insertCell();
        actionCell.className = 'row-action-cell';
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn-row-remove';
        remove.setAttribute('aria-label', 'Excluir ' + option.dataset.label);
        remove.title = 'Excluir item';
        remove.innerHTML = '<i class="bi bi-trash3"></i>';
        remove.addEventListener('click', () => {
            row.remove();
            filtrarItensEstoque(key);
        });
        actionCell.appendChild(remove);

        const input = document.getElementById('f_' + key);
        input.value = '';
        filtrarItensEstoque(key);
        input.focus();
    }

    function adicionarCampoOculto(container, name, value) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        container.appendChild(input);
    }

    function addFormRow(key, cols) {
        const body = document.getElementById('rows_' + key);
        const i = Array.from(body.rows).reduce((max, row) => Math.max(max, Number(row.dataset.rowIndex) || 0), -1) + 1;
        const row = body.insertRow();
        row.dataset.rowIndex = i;
        for (let j = 0; j < cols; j++) {
            const cell = row.insertCell(),
                input = document.createElement('input');
            input.className = 'form-control';
            input.dataset.column = j;
            input.name = 'dados[' + key + '][' + i + '][' + j + ']';
            const columnLabel = row.closest('table').querySelectorAll('thead th')[j].textContent.trim();
            if (columnLabel === 'Tipo') input.placeholder = 'Corretiva / Preventiva';
            input.setAttribute('aria-label', columnLabel);
            cell.appendChild(input);
        }
        const actionCell = row.insertCell();
        actionCell.className = 'row-action-cell';
        actionCell.innerHTML = '<button class="btn-row-remove" type="button" aria-label="Excluir linha" title="Excluir linha" onclick="removeFormRow(this)"><i class="bi bi-trash3"></i></button>';
    }

    function removeFormRow(button) {
        const body = button.closest('tbody');
        if (body.rows.length <= 1) return;
        button.closest('tr').remove();
    }

    function atualizarCampoMoc() {
        const field = document.getElementById('field-numero_moc');
        if (!field) return;
        const required = Array.from(document.querySelectorAll('input[name="dados[requer_moc][]"]'))
            .some(input => input.checked && input.value === 'Sim');
        field.hidden = !required;
        const select = field.querySelector('select');
        if (select) select.disabled = !required;
        const responsavel = document.getElementById('retomada-display');
        if (responsavel) {
            const opcao = select && select.selectedOptions[0];
            responsavel.value = required
                ? (opcao && opcao.value !== '0' ? (opcao.dataset.responsavel || 'Criador do MOC selecionado') : 'Aguardando vínculo do MOC')
                : responsavel.dataset.default;
        }
    }

    document.querySelectorAll('input[name="dados[requer_moc][]"]').forEach(input => {
        input.addEventListener('change', () => {
            if (input.checked) {
                document.querySelectorAll('input[name="dados[requer_moc][]"]').forEach(other => {
                    if (other !== input) other.checked = false;
                });
            }
            atualizarCampoMoc();
        });
    });
    const selecaoMoc = document.querySelector('select[name="moc_relacionado_id"]');
    if (selecaoMoc) selecaoMoc.addEventListener('change', atualizarCampoMoc);
    atualizarCampoMoc();

    const anexosInput = document.getElementById('anexos');
    if (anexosInput) {
        anexosInput.addEventListener('change', () => {
            const feedback = document.getElementById('anexos_feedback');
            const total = Number(anexosInput.dataset.existingCount) + anexosInput.files.length;
            const excedeTamanho = Array.from(anexosInput.files).some(file => file.size > 50 * 1024 * 1024);
            if (total > 5 || excedeTamanho) {
                feedback.textContent = total > 5
                    ? 'O limite total é de 5 anexos, incluindo os já salvos.'
                    : 'Cada arquivo deve ter no máximo 50 MB.';
                anexosInput.value = '';
                return;
            }
            feedback.textContent = '';
        });
    }

</script><?php formulariosLayoutFim();
