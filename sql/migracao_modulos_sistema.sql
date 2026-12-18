-- Cadastro de módulos e permissões por cargo. Pode ser executada mais de uma vez.
CREATE TABLE IF NOT EXISTS modulos_sistema (
    id INT NOT NULL AUTO_INCREMENT,
    slug VARCHAR(60) NOT NULL,
    nome VARCHAR(100) NOT NULL,
    secao VARCHAR(80) NOT NULL,
    ordem INT NOT NULL DEFAULT 0,
    menu_visivel TINYINT(1) NOT NULL DEFAULT 1,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_modulos_sistema_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modulos_menu (
    id INT NOT NULL AUTO_INCREMENT,
    modulo_id INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    url VARCHAR(255) NOT NULL,
    icone VARCHAR(80) NOT NULL,
    target VARCHAR(10) NOT NULL DEFAULT '_self',
    ordem INT NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_modulos_menu_modulo_url (modulo_id, url),
    CONSTRAINT fk_modulos_menu_modulo
        FOREIGN KEY (modulo_id) REFERENCES modulos_sistema(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modulos_menu_disposicao (
    menu_id INT NOT NULL,
    secao VARCHAR(80) NOT NULL,
    ordem INT NOT NULL DEFAULT 10,
    PRIMARY KEY (menu_id),
    CONSTRAINT fk_modulos_menu_disposicao_menu
        FOREIGN KEY (menu_id) REFERENCES modulos_menu(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modulos_rotas (
    modulo_id INT NOT NULL,
    rota VARCHAR(255) NOT NULL,
    PRIMARY KEY (modulo_id, rota),
    CONSTRAINT fk_modulos_rotas_modulo
        FOREIGN KEY (modulo_id) REFERENCES modulos_sistema(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modulos_menu_grupos (
    menu_id INT NOT NULL,
    grupo_acesso VARCHAR(50) NOT NULL,
    PRIMARY KEY (menu_id, grupo_acesso),
    CONSTRAINT fk_modulos_menu_grupos_menu
        FOREIGN KEY (menu_id) REFERENCES modulos_menu(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modulos_grupos_acesso (
    modulo_id INT NOT NULL,
    grupo_acesso VARCHAR(50) NOT NULL,
    PRIMARY KEY (modulo_id, grupo_acesso),
    CONSTRAINT fk_modulos_grupos_acesso_modulo
        FOREIGN KEY (modulo_id) REFERENCES modulos_sistema(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO modulos_sistema
    (slug, nome, secao, ordem, menu_visivel, ativo)
VALUES
    ('almoxarifado', 'Almoxarifado', 'Suprimentos', 10, 1, 1),
    ('compras', 'Compras', 'Suprimentos', 20, 1, 1),
    ('dp', 'Departamento Pessoal', 'Recursos Humanos', 10, 1, 1),
    ('formularios', 'Formulários', 'Supervisão', 10, 1, 1),
    ('frotas', 'Frotas', 'Logística', 10, 1, 1),
    ('manutencao', 'Manutenção', 'Operacional', 30, 1, 1),
    ('producao', 'Produção', 'Operacional', 10, 1, 1),
    ('qualidade', 'Qualidade', 'Qualidade', 10, 1, 1),
    ('rdo', 'RDO', 'Operacional', 20, 1, 1),
    ('relatorio_diario', 'Relatório Diário', 'Supervisão', 20, 1, 1),
    ('relatorios', 'Relatórios', 'Relatórios', 10, 1, 1),
    ('seguranca', 'Segurança', 'Segurança', 10, 1, 1),
    ('treinamentos', 'Treinamentos', 'Recursos Humanos', 20, 1, 1),
    ('perfil', 'Perfil', 'Perfil', 10, 0, 1);

INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Almoxarifado', 'almoxarifado/almoxarifado_dashboard.php', 'bi bi-box-seam-fill', 10 FROM modulos_sistema WHERE slug = 'almoxarifado';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Facilities', 'Compras/facilities.php', 'bi bi-building', 10 FROM modulos_sistema WHERE slug = 'compras';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Gestão de Pessoal (DP)', 'dp/gestao_dp.php', 'bi bi-people-fill', 10 FROM modulos_sistema WHERE slug = 'dp';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Ponto Eletrônico', 'dp/ponto.php', 'bi bi-calendar3', 20 FROM modulos_sistema WHERE slug = 'dp';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Formulários e análises', 'formularios/index.php', 'bi bi-file-earmark-text', 10 FROM modulos_sistema WHERE slug = 'formularios';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Controle de Frotas', 'frotas/frota.php', 'bi bi-truck', 10 FROM modulos_sistema WHERE slug = 'frotas';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Solicitar Manutenção', 'manutencao/solicitar_servico.php', 'bi bi-tools', 10 FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Ordens de Serviço', 'manutencao/executar_os.php', 'bi bi-gear-wide-connected', 20 FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Gestão de Manutenção', 'manutencao/gerenciar_os.php', 'bi bi-wrench-adjustable', 30 FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Produção', 'producao/producao.php', 'bi bi-hammer', 10 FROM modulos_sistema WHERE slug = 'producao';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Qualidade', 'qualidade/dashboard_qualidade.php', 'bi bi-shield-check', 10 FROM modulos_sistema WHERE slug = 'qualidade';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'RDO Digital', 'rdo/listar_rdos.php', 'bi bi-journal-text', 10 FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Dashboard dos bicos de pato', 'rdo/dashboard_bicos_pato.php', 'bi bi-speedometer2', 20 FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Relatório Diário', 'RelatorioDiario/index.php', 'bi bi-clipboard-data', 10 FROM modulos_sistema WHERE slug = 'relatorio_diario';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Histórico Diário', 'RelatorioDiario/historico.php', 'bi bi-clock-history', 20 FROM modulos_sistema WHERE slug = 'relatorio_diario';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Relatórios BI', 'relatorios.php', 'bi bi-bar-chart-line', 10 FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Relatório Executivo', 'relatorios/relatorio_executivo.php', 'bi bi-graph-up', 20 FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Calendário', 'relatorios/calendario.php', 'bi bi-calendar3', 30 FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'SSMA', 'seguranca/seguranca_dashboard.php', 'bi bi-shield-shaded', 10 FROM modulos_sistema WHERE slug = 'seguranca';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, target, ordem)
SELECT id, 'Credencial Digital', 'seguranca/visualizar_credencial.php?matricula={matricula}', 'bi bi-person-badge', '_blank', 20 FROM modulos_sistema WHERE slug = 'seguranca';
INSERT IGNORE INTO modulos_menu (modulo_id, nome, url, icone, ordem)
SELECT id, 'Treinamentos', 'treinamentos/index.php', 'bi bi-mortarboard', 10 FROM modulos_sistema WHERE slug = 'treinamentos';

INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Suprimentos', 10 FROM modulos_menu WHERE url = 'almoxarifado/almoxarifado_dashboard.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Suprimentos', 20 FROM modulos_menu WHERE url = 'Compras/facilities.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Recursos Humanos', 10 FROM modulos_menu WHERE url = 'dp/gestao_dp.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Recursos Humanos', 20 FROM modulos_menu WHERE url = 'dp/ponto.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Liderança', 10 FROM modulos_menu WHERE url = 'formularios/index.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Logística', 10 FROM modulos_menu WHERE url = 'frotas/frota.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Manutenção', 10 FROM modulos_menu WHERE url = 'manutencao/solicitar_servico.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Manutenção', 20 FROM modulos_menu WHERE url = 'manutencao/executar_os.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Manutenção', 30 FROM modulos_menu WHERE url = 'manutencao/gerenciar_os.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Operacional', 10 FROM modulos_menu WHERE url = 'producao/producao.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Qualidade', 10 FROM modulos_menu WHERE url = 'qualidade/dashboard_qualidade.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Operacional', 20 FROM modulos_menu WHERE url = 'rdo/listar_rdos.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Liderança', 20 FROM modulos_menu WHERE url = 'rdo/dashboard_bicos_pato.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Liderança', 30 FROM modulos_menu WHERE url = 'RelatorioDiario/index.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Liderança', 40 FROM modulos_menu WHERE url = 'RelatorioDiario/historico.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Gerência', 10 FROM modulos_menu WHERE url = 'relatorios.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Gerência', 20 FROM modulos_menu WHERE url = 'relatorios/relatorio_executivo.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Gerência', 30 FROM modulos_menu WHERE url = 'relatorios/calendario.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Segurança', 10 FROM modulos_menu WHERE url = 'seguranca/seguranca_dashboard.php';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Segurança', 20 FROM modulos_menu WHERE url LIKE 'seguranca/visualizar_credencial.php%';
INSERT IGNORE INTO modulos_menu_disposicao (menu_id, secao, ordem)
SELECT id, 'Recursos Humanos', 30 FROM modulos_menu WHERE url = 'treinamentos/index.php';

INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'almoxarife' FROM modulos_menu WHERE url = 'almoxarifado/almoxarifado_dashboard.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'administrativo' FROM modulos_menu WHERE url = 'Compras/facilities.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'dp' FROM modulos_menu WHERE url IN ('dp/gestao_dp.php', 'dp/ponto.php');
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_menu WHERE url = 'formularios/index.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_menu WHERE url = 'frotas/frota.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'operacional' FROM modulos_menu WHERE url = 'manutencao/solicitar_servico.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_menu WHERE url = 'manutencao/solicitar_servico.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_menu WHERE url = 'manutencao/solicitar_servico.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_menu WHERE url = 'manutencao/solicitar_servico.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'tecnico' FROM modulos_menu WHERE url = 'manutencao/executar_os.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'mecanica' FROM modulos_menu WHERE url = 'manutencao/executar_os.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'eletrica' FROM modulos_menu WHERE url = 'manutencao/executar_os.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'tecnico' FROM modulos_menu WHERE url = 'manutencao/gerenciar_os.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'operacional' FROM modulos_menu WHERE url = 'producao/producao.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_menu WHERE url = 'producao/producao.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_menu WHERE url = 'producao/producao.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_menu WHERE url = 'producao/producao.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'qualidade' FROM modulos_menu WHERE url = 'qualidade/dashboard_qualidade.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'operacional' FROM modulos_menu WHERE url = 'rdo/listar_rdos.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_menu WHERE url = 'rdo/listar_rdos.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_menu WHERE url = 'rdo/listar_rdos.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_menu WHERE url = 'rdo/listar_rdos.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'lideranca' FROM modulos_menu WHERE url = 'rdo/dashboard_bicos_pato.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_menu WHERE url IN ('RelatorioDiario/index.php', 'RelatorioDiario/historico.php');
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_menu WHERE url IN ('RelatorioDiario/index.php', 'RelatorioDiario/historico.php');
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_menu WHERE url = 'relatorios.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_menu WHERE url = 'relatorios.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_menu WHERE url IN ('relatorios/relatorio_executivo.php', 'relatorios/calendario.php');
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'seguranca' FROM modulos_menu WHERE url = 'seguranca/seguranca_dashboard.php';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_menu WHERE url LIKE 'seguranca/visualizar_credencial.php%';
INSERT IGNORE INTO modulos_menu_grupos (menu_id, grupo_acesso)
SELECT id, 'treinamentos' FROM modulos_menu WHERE url = 'treinamentos/index.php';

INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'almoxarife' FROM modulos_sistema WHERE slug = 'almoxarifado';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'administrativo' FROM modulos_sistema WHERE slug = 'compras';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'dp' FROM modulos_sistema WHERE slug = 'dp';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_sistema WHERE slug = 'formularios';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_sistema WHERE slug = 'frotas';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'administrativo' FROM modulos_sistema WHERE slug = 'frotas';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_sistema WHERE slug = 'frotas';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'operacional' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'tecnico' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'mecanica' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'eletrica' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'operacional' FROM modulos_sistema WHERE slug = 'producao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_sistema WHERE slug = 'producao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_sistema WHERE slug = 'producao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_sistema WHERE slug = 'producao';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'qualidade' FROM modulos_sistema WHERE slug = 'qualidade';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'operacional' FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'lideranca' FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'operacional' FROM modulos_sistema WHERE slug = 'relatorio_diario';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_sistema WHERE slug = 'relatorio_diario';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_sistema WHERE slug = 'relatorio_diario';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_sistema WHERE slug = 'relatorio_diario';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'gerencial' FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'supervisao' FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'seguranca' FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'treinamentos' FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'seguranca' FROM modulos_sistema WHERE slug = 'seguranca';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'logistico' FROM modulos_sistema WHERE slug = 'seguranca';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'administrativo' FROM modulos_sistema WHERE slug = 'seguranca';
INSERT IGNORE INTO modulos_grupos_acesso (modulo_id, grupo_acesso)
SELECT id, 'treinamentos' FROM modulos_sistema WHERE slug = 'treinamentos';

INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'almoxarifado/' FROM modulos_sistema WHERE slug = 'almoxarifado';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'Compras/' FROM modulos_sistema WHERE slug = 'compras';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'dp/' FROM modulos_sistema WHERE slug = 'dp';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'formularios/' FROM modulos_sistema WHERE slug = 'formularios';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'frotas/' FROM modulos_sistema WHERE slug = 'frotas';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'manutencao/' FROM modulos_sistema WHERE slug = 'manutencao';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'producao/' FROM modulos_sistema WHERE slug = 'producao';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'qualidade/' FROM modulos_sistema WHERE slug = 'qualidade';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'rdo/' FROM modulos_sistema WHERE slug = 'rdo';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'RelatorioDiario/' FROM modulos_sistema WHERE slug = 'relatorio_diario';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'relatorios/' FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'relatorios.php' FROM modulos_sistema WHERE slug = 'relatorios';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'seguranca/' FROM modulos_sistema WHERE slug = 'seguranca';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'treinamentos/' FROM modulos_sistema WHERE slug = 'treinamentos';
INSERT IGNORE INTO modulos_rotas (modulo_id, rota)
SELECT id, 'perfil/' FROM modulos_sistema WHERE slug = 'perfil';
