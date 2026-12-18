<?php
require_once(__DIR__ . '/../../auth.php');
require_once(__DIR__ . '/../../cfg/config.php');
require_once(__DIR__ . '/aprd_helpers.php');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderSalvarAprd(int $status, array $dados): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderSalvarAprd(405, ['ok' => false, 'erro' => 'Método não permitido.']);
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || !validateCsrfToken($csrfToken)) {
    responderSalvarAprd(400, ['ok' => false, 'erro' => 'Requisição inválida. Atualize a página.']);
}

$dadosRawJson = $_POST['dados_json'] ?? '';
if (!is_string($dadosRawJson) || trim($dadosRawJson) === '') {
    responderSalvarAprd(400, ['ok' => false, 'erro' => 'Dados da APRD não informados.']);
}

$decodificado = json_decode($dadosRawJson, true);
if (!is_array($decodificado)) {
    responderSalvarAprd(400, ['ok' => false, 'erro' => 'Estrutura JSON da APRD inválida.']);
}

$arquivosArmazenados = [];
try {
    garantirTabelaAprd($conn);

    $analise = normalizarDadosAprd($decodificado);
    $auditor = aprdObterAuditorLogado($conn);
    $analise['auditor'] = $auditor;

    $envolvidosResolvidos = aprdResolverFuncionariosEnvolvidos(
        $conn,
        is_array($decodificado['funcionarios_envolvidos'] ?? null)
            ? $decodificado['funcionarios_envolvidos']
            : []
    );
    if (!$envolvidosResolvidos) {
        throw new DomainException('Selecione ao menos 1 funcionário envolvido na ' . $analise['tipo_documento'] . '.');
    }
    $analise['funcionarios_envolvidos'] = $envolvidosResolvidos;
    $analise['assinaturas_participantes'] = count(array_filter($envolvidosResolvidos, static fn($f) => !empty($f['assinado'])))
        + count(array_filter($analise['participantes'] ?? [], static fn($p) => !empty($p['assinado'])));

    $liberacaoId = (int)($decodificado['liberacao']['usuario_id'] ?? 0);
    $liberacaoResolvida = aprdResolverResponsavelLiberacao(
        $conn,
        $liberacaoId,
        (string)($analise['liberacao']['nome_responsavel'] ?? ''),
        (string)($analise['liberacao']['setor_funcao'] ?? '')
    );
    if ($liberacaoResolvida['usuario_id'] <= 0) {
        throw new DomainException('Selecione o responsável pela liberação pelo banco de dados.');
    }
    $analise['liberacao'] = [
        'usuario_id' => $liberacaoResolvida['usuario_id'],
        'matricula' => $liberacaoResolvida['matricula'],
        'nome_responsavel' => $liberacaoResolvida['nome_responsavel'],
        'setor_funcao' => $liberacaoResolvida['setor_funcao'],
        'assinado' => !empty($analise['liberacao']['assinado']),
    ];
    $analise['responsavel_nome'] = $liberacaoResolvida['nome_responsavel'];
    $analise['responsavel_assinou'] = $analise['liberacao']['assinado'];
    $analise['resumo_pesos'] = aprdCalcularResumoPesos($analise);

    $analiseJson = json_encode($analise, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($analiseJson)) {
        throw new RuntimeException('Não foi possível serializar os dados da APRD.');
    }

    $relatorioHtml = gerarRelatorioAprdHtml($analise);

    $arquivosParaSalvar = [];
    $rotulosArquivos = [];
    if (isset($_FILES['arquivo_frente']) && ($_FILES['arquivo_frente']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $arquivosParaSalvar[] = $_FILES['arquivo_frente'];
        $rotulosArquivos[] = 'Frente';
    }
    if (isset($_FILES['arquivo_verso']) && ($_FILES['arquivo_verso']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $arquivosParaSalvar[] = $_FILES['arquivo_verso'];
        $rotulosArquivos[] = 'Verso';
    }
    if (!$arquivosParaSalvar && isset($_FILES['arquivos'])) {
        $arquivosParaSalvar = normalizarFilesMultiplos($_FILES['arquivos']);
    } elseif (!$arquivosParaSalvar && isset($_FILES['arquivo'])) {
        $arquivosParaSalvar = normalizarFilesMultiplos($_FILES['arquivo']);
    }

    if ($arquivosParaSalvar) {
        $arquivosArmazenados = armazenarMidiasAprd($arquivosParaSalvar, $rotulosArquivos);
    }

    $arquivoPathColuna = $arquivosArmazenados
        ? json_encode($arquivosArmazenados, JSON_UNESCAPED_UNICODE)
        : null;

    $usuarioId = (int)($_SESSION['usuario_id'] ?? $_SESSION['id'] ?? 0);
    $criadoPor = $usuarioId > 0 ? $usuarioId : null;

    $stmt = $conn->prepare(
        'INSERT INTO aprd_analises (analise_json, relatorio_html, arquivo_path, criado_por) VALUES (?, ?, ?, ?)'
    );
    if (!$stmt) {
        throw new RuntimeException('Falha ao preparar gravação da APRD: ' . $conn->error);
    }
    $stmt->bind_param('sssi', $analiseJson, $relatorioHtml, $arquivoPathColuna, $criadoPor);
    if (!$stmt->execute()) {
        $erroSql = $stmt->error;
        $stmt->close();
        throw new RuntimeException('Falha ao salvar APRD: ' . $erroSql);
    }
    $novoId = (int)$conn->insert_id;
    $stmt->close();

    registrarLog(
        $conn,
        'Registrou análise de ' . $analise['tipo_documento'] . ' #' . $novoId,
        'seguranca',
        'Serviço/Operação: ' . ($analise['servico'] ?: ($analise['operacao'] ?: 'N/I')) . '; Score: ' . (int)$analise['score'] . '%'
    );

    responderSalvarAprd(200, [
        'ok' => true,
        'id' => $novoId,
    ]);
} catch (DomainException $e) {
    removerArquivosAprd($arquivosArmazenados);
    responderSalvarAprd(422, ['ok' => false, 'erro' => $e->getMessage()]);
} catch (Throwable $e) {
    removerArquivosAprd($arquivosArmazenados);
    error_log('Erro ao salvar APRD: ' . $e->getMessage());
    responderSalvarAprd(500, ['ok' => false, 'erro' => 'Não foi possível salvar a APRD no banco de dados.']);
}
