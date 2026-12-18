<?php

function secoesNavegacao(): array
{
    return [
        'Operacional' => 10,
        'Liderança' => 20,
        'Qualidade' => 30,
        'Manutenção' => 40,
        'Logística' => 50,
        'Suprimentos' => 60,
        'Segurança' => 70,
        'Recursos Humanos' => 80,
        'Gerência' => 90,
    ];
}

function encontrarModuloDaRequisicao(mysqli $conn, string $script): ?array
{
    $raizProjeto = realpath(__DIR__ . '/..');
    $arquivo = realpath($script);
    if ($raizProjeto === false || $arquivo === false) {
        return null;
    }

    $prefixoRaiz = rtrim($raizProjeto, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (strncasecmp($arquivo, $prefixoRaiz, strlen($prefixoRaiz)) !== 0) {
        return null;
    }

    $caminhoRelativo = str_replace('\\', '/', substr($arquivo, strlen($prefixoRaiz)));
    $stmt = $conn->prepare(
        "SELECT m.id, m.slug, m.ativo, r.rota
         FROM modulos_sistema m
         INNER JOIN modulos_rotas r ON r.modulo_id = m.id"
    );
    if (!$stmt || !$stmt->execute()) {
        throw new RuntimeException('Não foi possível verificar o acesso ao módulo.');
    }
    $rotas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    usort($rotas, static function (array $a, array $b): int {
        return strlen((string)$b['rota']) <=> strlen((string)$a['rota']);
    });

    foreach ($rotas as $rota) {
        $prefixoRota = str_replace('\\', '/', (string)$rota['rota']);
        $corresponde = substr($prefixoRota, -1) === '/'
            ? strncasecmp($caminhoRelativo, $prefixoRota, strlen($prefixoRota)) === 0
            : strcasecmp($caminhoRelativo, $prefixoRota) === 0;
        if ($corresponde) {
            return $rota;
        }
    }

    return null;
}

function cargoPodeAcessarModulo(
    mysqli $conn,
    int $moduloId,
    string $cargo,
    array $gruposCargo,
    bool $isMaster
): bool
{
    if ($isMaster) {
        return true;
    }

    $stmt = $conn->prepare(
        "SELECT m.slug, mga.grupo_acesso
         FROM modulos_sistema m
         INNER JOIN cargos c ON c.nome = ? AND c.ativo = 1
         LEFT JOIN modulos_grupos_acesso mga ON mga.modulo_id = m.id
         WHERE m.id = ?"
    );
    if (!$stmt) {
        throw new RuntimeException('Não foi possível verificar as permissões do módulo.');
    }
    $stmt->bind_param('si', $cargo, $moduloId);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Não foi possível verificar as permissões do módulo.');
    }
    $resultado = $stmt->get_result();
    $permitido = false;
    while ($permissao = $resultado->fetch_assoc()) {
        if (
            $permissao['slug'] === 'perfil'
            || in_array((string)$permissao['grupo_acesso'], $gruposCargo, true)
        ) {
            $permitido = true;
            break;
        }
    }
    $stmt->close();

    return $permitido;
}

function listarModulosMenu(
    mysqli $conn,
    string $cargo,
    bool $isMaster,
    array $gruposCargo,
    string $matricula
): array
{
    if ($isMaster) {
        $stmt = $conn->prepare(
            "SELECT m.id, m.slug, m.ordem AS ordem_modulo,
                    mi.nome, mi.url, mi.icone, mi.target,
                    COALESCE(md.secao, m.secao) AS secao,
                    COALESCE(md.ordem, mi.ordem) AS ordem_link
             FROM modulos_sistema m
             INNER JOIN modulos_menu mi ON mi.modulo_id = m.id
             LEFT JOIN modulos_menu_disposicao md ON md.menu_id = mi.id
             WHERE m.ativo = 1 AND m.menu_visivel = 1 AND mi.ativo = 1
             ORDER BY mi.nome"
        );
    } else {
        $stmt = $conn->prepare(
            "SELECT m.id, m.slug, m.ordem AS ordem_modulo,
                    mi.nome, mi.url, mi.icone, mi.target,
                    COALESCE(md.secao, m.secao) AS secao,
                    COALESCE(md.ordem, mi.ordem) AS ordem_link
             FROM modulos_sistema m
             INNER JOIN cargos c ON c.nome = ? AND c.ativo = 1
             INNER JOIN modulos_menu mi ON mi.modulo_id = m.id
             LEFT JOIN modulos_menu_disposicao md ON md.menu_id = mi.id
             WHERE m.ativo = 1 AND m.menu_visivel = 1
               AND mi.ativo = 1
             ORDER BY mi.nome"
        );
        if ($stmt) {
            $stmt->bind_param('s', $cargo);
        }
    }

    if (!$stmt || !$stmt->execute()) {
        throw new RuntimeException('Não foi possível carregar os módulos disponíveis.');
    }
    $modulos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $gruposModulo = [];
    $resultadoGruposModulo = $conn->query("SELECT modulo_id, grupo_acesso FROM modulos_grupos_acesso");
    if (!$resultadoGruposModulo) {
        throw new RuntimeException('Não foi possível carregar as permissões dos módulos.');
    }
    while ($grupoModulo = $resultadoGruposModulo->fetch_assoc()) {
        $gruposModulo[(int)$grupoModulo['modulo_id']][] = (string)$grupoModulo['grupo_acesso'];
    }

    $modulosVisiveis = [];
    $ordemSecoes = secoesNavegacao();
    foreach ($modulos as &$modulo) {
        if (!array_key_exists((string)$modulo['secao'], $ordemSecoes)) {
            $modulo['secao'] = 'Operacional';
        }

        $gruposNecessariosModulo = $gruposModulo[(int)$modulo['id']] ?? [];
        if (
            !$isMaster
            && (
                $gruposNecessariosModulo === []
                || array_intersect($gruposNecessariosModulo, $gruposCargo) === []
            )
        ) {
            continue;
        }

        $modulo['url'] = str_replace('{matricula}', rawurlencode($matricula), (string)$modulo['url']);
        $modulosVisiveis[] = $modulo;
    }
    unset($modulo);

    usort($modulosVisiveis, static function (array $a, array $b) use ($ordemSecoes): int {
        $ordemA = $ordemSecoes[(string)$a['secao']] ?? PHP_INT_MAX;
        $ordemB = $ordemSecoes[(string)$b['secao']] ?? PHP_INT_MAX;
        $comparacaoSecao = $ordemA <=> $ordemB;
        if ($comparacaoSecao !== 0) {
            return $comparacaoSecao;
        }

        $comparacaoLink = (int)$a['ordem_link'] <=> (int)$b['ordem_link'];
        if ($comparacaoLink !== 0) {
            return $comparacaoLink;
        }

        return strcmp((string)$a['nome'], (string)$b['nome']);
    });

    return $modulosVisiveis;
}
