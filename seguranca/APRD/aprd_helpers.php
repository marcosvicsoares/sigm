<?php

/**
 * Catálogo oficial baseado no formulário APRD - Análise Preliminar de Risco Diário (Plus Mineral).
 */
function aprdCatalogoFormulario(): array
{
    return [
        'equipamentos' => [
            ['id' => 'munck', 'label' => 'Munck', 'peso' => 2.5],
            ['id' => 'guindaste', 'label' => 'Guindaste', 'peso' => 3.0],
            ['id' => 'ponte_rolante', 'label' => 'Ponte Rolante', 'peso' => 2.5],
            ['id' => 'plataforma_elevatoria', 'label' => 'Plataforma Elevatória', 'peso' => 3.0],
            ['id' => 'outros', 'label' => 'Outros', 'peso' => 1.5],
            ['id' => 'nao_aplicavel', 'label' => 'Não Aplicável', 'peso' => 1.0],
        ],
        'epis' => [
            ['id' => 'capacete_seguranca', 'label' => 'Capacete de Segurança', 'peso' => 2.0],
            ['id' => 'botina_seguranca', 'label' => 'Botina de Segurança', 'peso' => 2.0],
            ['id' => 'oculos_seguranca', 'label' => 'Óculos de Segurança', 'peso' => 2.0],
            ['id' => 'protetor_auricular', 'label' => 'Protetor Auricular Plug / Abafador Concha', 'peso' => 2.0],
            ['id' => 'luva_raspa_vaqueta', 'label' => 'Luva de Raspa / Vaqueta', 'peso' => 2.0],
            ['id' => 'luva_pvc_nitrilica', 'label' => 'Luva de PVC / Nitrílica', 'peso' => 2.0],
            ['id' => 'blusao_calca_avental', 'label' => 'Blusão / Calça / Avental', 'peso' => 2.0],
            ['id' => 'mascara_solda', 'label' => 'Máscara de Solda', 'peso' => 2.5],
            ['id' => 'respirador_pff2', 'label' => 'Respirador PFF2', 'peso' => 2.5],
            ['id' => 'perneira_raspa', 'label' => 'Perneira de Raspa', 'peso' => 2.0],
            ['id' => 'creme_protecao_maos', 'label' => 'Creme de Proteção para as Mãos', 'peso' => 1.5],
            ['id' => 'mascara_vapores', 'label' => 'Máscara para Vapores', 'peso' => 2.5],
            ['id' => 'protetor_facial', 'label' => 'Protetor Facial', 'peso' => 2.0],
            ['id' => 'macacao_tyvek', 'label' => 'Macacão Impermeável - Tyvek', 'peso' => 2.0],
            ['id' => 'cinturao_paraquedista', 'label' => 'Cinturão Paraquedista com Talabarte Duplo', 'peso' => 3.0],
            ['id' => 'bota_borracha', 'label' => 'Bota de Borracha', 'peso' => 1.5],
            ['id' => 'protetor_solar', 'label' => 'Protetor Solar', 'peso' => 1.0],
            ['id' => 'luva_malha_aco', 'label' => 'Luva de Malha de Aço', 'peso' => 2.5],
            ['id' => 'outros_1', 'label' => 'Outros (1)', 'peso' => 1.0],
            ['id' => 'outros_2', 'label' => 'Outros (2)', 'peso' => 1.0],
        ],
        'secoes' => [
            [
                'id' => 'trabalho_mecanica',
                'nome' => 'Trabalho em Mecânica',
                'peso' => 2.5,
                'tem_na' => true,
                'itens' => [
                    'Estar apto para tarefa.',
                    'Utilizar ferramentas adequadas.',
                    'Equipamento bloqueado conforme procedimento de bloqueio.',
                    'Bloqueio (elétrico, mecânico, gravidade, pneumático) individual.',
                    "Utilizar EPI's específicos para cada tarefa.",
                    'Não executar manutenção em equipamento em funcionamento.',
                ],
            ],
            [
                'id' => 'trabalho_altura',
                'nome' => 'Trabalho em Altura',
                'peso' => 3.0,
                'tem_na' => true,
                'itens' => [
                    'Funcionário apto e capacitado para atividade.',
                    "Utilizar os EPI's adequados para tarefa.",
                    'Utilizar talabarte duplo sempre atracado em ponto de ancoragem adequado.',
                    'Utilizar sistema trava-quedas.',
                    'Funcionário capacitado para utilização de plataforma elevatória.',
                    'Utilizar técnica de rapel, quando aplicável.',
                ],
            ],
            [
                'id' => 'trabalho_quente',
                'nome' => 'Trabalho Quente',
                'peso' => 3.0,
                'tem_na' => true,
                'itens' => [
                    'Funcionário apto para realização da atividade.',
                    'Não soldar em materiais inflamáveis, explosivos e combustíveis.',
                    'Isolar e sinalizar área sujeita a projeção de fagulhas.',
                    'Proteger cabos e/ou mangueiras.',
                    'Equipamento de solda em boas condições e aterrado.',
                    'Cuidados com radiação, fumos metálicos, choque elétrico, incêndio.',
                    'Manter extintor de incêndio próximo.',
                    'Área de trabalho adequada para atividade de solda.',
                    'Manter conjunto oxicorte longe de óleos/graxas/projeção de fagulhas e fonte de calor.',
                    'Válvulas corta-chamas no maçarico e na saída do cilindro.',
                    'Não cortar com maçarico em materiais inflamáveis, explosivos e combustíveis.',
                    'Não fumar e não gerar faíscas ou chamas próximos aos cilindros.',
                    'Utilizar isqueiro adequado.',
                    'Transportar os cilindros em carrinho adequado.',
                    'Utilizar lixadeira com proteção própria e adequada.',
                    'Utilizar disco compatível com lixadeira.',
                ],
            ],
            [
                'id' => 'icamento_cargas',
                'nome' => 'Içamento de Cargas',
                'peso' => 3.0,
                'tem_na' => true,
                'itens' => [
                    'Operador do equipamento de içar capacitado para tarefa.',
                    'Inspeção dos acessórios utilizados para içamento de carga.',
                    'Utilizar acessórios de içamento adequados e compatíveis com a carga.',
                    'Não passar ou permanecer sob carga suspensa.',
                    'Sinalizar área de içamento de carga.',
                    'Local livre de redes elétricas.',
                    'Condições climáticas favoráveis.',
                ],
            ],
            [
                'id' => 'conducao_veiculos',
                'nome' => 'Condução de Veículos',
                'peso' => 2.0,
                'tem_na' => true,
                'itens' => [
                    'Possuir habilitação compatível com o veículo.',
                    'Ocupantes do veículo utilizar cinto de segurança.',
                    'Não utilizar o telefone enquanto dirigir.',
                    'Manutenção adequada e periódica do veículo.',
                    'Respeitar as sinalizações de trânsito da empresa.',
                    'Respeitar a movimentação de pedestre.',
                    'Respeitar o limite máximo de velocidade: 40KM/H.',
                    'Praticar direção defensiva.',
                ],
            ],
            [
                'id' => 'producao',
                'nome' => 'Produção',
                'peso' => 2.0,
                'tem_na' => true,
                'itens' => [
                    'Funcionários devidamente treinados para a tarefa.',
                    'Não desengaiolar mataco em cima da proteção da polia.',
                    'Não subir em equipamento vibratório.',
                    'Não improvisar ferramentas.',
                    'Não subir em guarda-corpos.',
                    'Manter as proteções de segurança das polias, eixos, cardan, engrenagens, entre outros, nos devidos locais.',
                    'Manter a organização do local de trabalho.',
                    'Realizar bloqueio individual de equipamentos.',
                    'Não "pedalar" correias.',
                    'Não colocar membros superiores e/ou inferiores em partes rotativas.',
                    'Manter as proteções das correias nos locais adequados.',
                    'Não realizar tarefa sem treinamento ou instrução adequada.',
                    'Não realizar tarefas que exponham sua integridade física.',
                    'Respeitar o trânsito e movimentação de veículos.',
                    'Manter as proteções de segurança, tais como os guarda-corpos, linha de vida, corrimãos, entre outros, nos devidos locais.',
                    'Respeitar as normas de segurança da empresa.',
                    'Não se posicionar em local onde houver risco de esmagamento sem o devido bloqueio.',
                ],
            ],
            [
                'id' => 'acoes_gerais',
                'nome' => 'Ações Gerais',
                'peso' => 1.5,
                'tem_na' => false,
                'itens' => [
                    'Equipamentos devidamente bloqueados, quando necessário e conforme procedimento interno de bloqueio.',
                    'Utilizar roupa impermeável para realização de limpeza.',
                    'Não utilizar adornos que possam causar pontos de agarramento.',
                    'Utilizar equipamentos elétricos com plugs adequados.',
                    'Evitar brincadeiras inadequadas no local de trabalho.',
                ],
            ],
            [
                'id' => 'protecao_maos',
                'nome' => 'Proteção das Mãos',
                'peso' => 2.0,
                'tem_na' => false,
                'itens' => [
                    'Não colocar as mãos em locais onde houver risco de esmagamento.',
                    'Utilizar luvas adequadas para cada tipo de atividade.',
                    'Cuidados ao utilizar marretas, não colocar a(s) mão(s) na zona de risco.',
                    'Utilizar creme protetor para as mãos.',
                    'Não colocar as mãos em equipamentos em funcionamento.',
                    'Não colocar as mãos sob carga suspensa.',
                ],
            ],
        ],
        'riscos' => [
            [
                'id' => 'queda_pessoas',
                'risco' => 'Queda de Pessoas / Trabalho em Altura',
                'peso' => 3.0,
                'prevencoes' => [
                    'Utilizar acessos seguros.',
                    'Usar cinto de segurança com talabarte duplo atracado.',
                    'Utilizar trava quedas.',
                    'Utilizar procedimento de rapel.',
                ],
            ],
            [
                'id' => 'lesao_corte',
                'risco' => 'Lesão / Corte',
                'peso' => 1.5,
                'prevencoes' => [
                    'Utilizar ferramentas adequadas e permitidas pela empresa.',
                    'Utilizar EPIs adequados.',
                    'Não improvisar ferramentas.',
                    'Eliminar situação de risco.',
                    'Atenção ao utilizar ferramentas perfurocortantes.',
                ],
            ],
            [
                'id' => 'queda_material',
                'risco' => 'Queda de Material / Equipamento',
                'peso' => 2.0,
                'prevencoes' => [
                    'Acondicionar as ferramentas adequadamente.',
                    'Não colocar ferramentas e/ou peças em locais indevidos.',
                    'Utilizar capacete de segurança.',
                ],
            ],
            [
                'id' => 'queimadura',
                'risco' => 'Queimadura por Chama ou Produto Químico',
                'peso' => 2.0,
                'prevencoes' => [
                    'Utilizar EPIs adequados.',
                    'Evitar contato direto com partes quentes e/ou produtos químicos.',
                    'Cuidados ao manusear produto químico.',
                    'Não permanecer próximo à chama do maçarico, atenção ao manuseá-lo.',
                ],
            ],
            [
                'id' => 'vazamento_derramamento',
                'risco' => 'Vazamento / Derramamento',
                'peso' => 2.0,
                'prevencoes' => [
                    'Utilizar bacia de contenção.',
                    'Substituir mangueiras e conexões.',
                    "Utilizar EPI's adequados.",
                    'Limpeza do local.',
                ],
            ],
            [
                'id' => 'choque_eletrico',
                'risco' => 'Choque Elétrico',
                'peso' => 3.0,
                'prevencoes' => [
                    'Utilizar botina de segurança.',
                    'Utilizar equipamentos com plugues adequados.',
                    'Cuidados com cabos e extensões elétricas.',
                    'Não passar cabos elétricos em locais com água ou condutor elétrico.',
                ],
            ],
            [
                'id' => 'intoxicacao',
                'risco' => 'Intoxicação',
                'peso' => 2.0,
                'prevencoes' => [
                    "Utilizar EPI's adequados.",
                    'Utilizar creme de proteção para a pele.',
                    'Evitar contato direto com produto químico.',
                ],
            ],
            [
                'id' => 'funcionar_equipamento',
                'risco' => 'Funcionar Equipamento',
                'peso' => 2.5,
                'prevencoes' => [
                    'Realizar bloqueio elétrico.',
                    'Realizar bloqueio mecânico.',
                    'Realizar bloqueio pneumático.',
                    'Realizar bloqueio hidráulico.',
                    'Conferir bloqueio – testar ligamento do equipamento bloqueado.',
                ],
            ],
            [
                'id' => 'projecao_fagulhas',
                'risco' => 'Projeção de Fagulhas',
                'peso' => 2.0,
                'prevencoes' => [
                    "Utilizar EPI's adequados.",
                    'Isolar o local da tarefa.',
                    'Sinalizar o local.',
                    'Manter materiais combustíveis afastados.',
                ],
            ],
            [
                'id' => 'torcao',
                'risco' => 'Torção',
                'peso' => 1.5,
                'prevencoes' => [],
            ],
            [
                'id' => 'esmagamento',
                'risco' => 'Esmagamento',
                'peso' => 3.0,
                'prevencoes' => [
                    'Efetuar bloqueio do equipamento.',
                    'Não se posicionar em local onde haja risco de esmagamento.',
                    'Não permanecer sob carga suspensa.',
                ],
            ],
            [
                'id' => 'atropelamento_tombamento',
                'risco' => 'Atropelamento / Tombamento',
                'peso' => 3.0,
                'prevencoes' => [
                    'Respeitar o trânsito de máquinas e equipamentos.',
                    'Comunicar ao motorista/operador a sua intenção.',
                    'Utilizar acessos seguros.',
                    'Manter distância segura de veículos em manobra.',
                    'Respeitar trânsito de pedestres.',
                    'Dirigir em velocidade compatível com a via ou área de circulação.',
                    'Atenção ao dirigir.',
                    'Atenção ao trafegar em locais onde houver máquinas e equipamentos.',
                    'Não utilizar celular enquanto dirigir ou estiver trafegando próximo a veículos.',
                ],
            ],
            [
                'id' => 'esforco_excessivo',
                'risco' => 'Esforço Excessivo',
                'peso' => 1.5,
                'prevencoes' => [
                    'Utilizar equipamento de apoio para levantar pesos.',
                    'Realizar atividade em dupla, minimamente.',
                ],
            ],
            [
                'id' => 'agarramento_prensamento',
                'risco' => 'Agarramento / Prensamento',
                'peso' => 3.0,
                'prevencoes' => [
                    'Não utilizar adornos nos locais de trabalho.',
                    'Manter as proteções de partes rotativas nos locais adequados.',
                    'Bloquear equipamentos.',
                ],
            ],
            [
                'id' => 'colisao',
                'risco' => 'Colisão',
                'peso' => 2.5,
                'prevencoes' => [
                    'Trafegar na faixa correta de direção.',
                    'Ultrapassar somente em locais permitidos e seguros.',
                    'Não utilizar celular enquanto dirigir.',
                ],
            ],
            [
                'id' => 'explosao_incendio',
                'risco' => 'Explosão / Incêndio',
                'peso' => 3.0,
                'prevencoes' => [
                    'Manter extintor próximo ao local da tarefa.',
                    'Não gerar faíscas / chamas próximo a produtos inflamáveis.',
                    'Não fumar.',
                    'Proteger material inflamável.',
                    'Utilizar válvulas corta-chamas.',
                ],
            ],
            [
                'id' => 'batida_contra',
                'risco' => 'Batida Contra',
                'peso' => 1.5,
                'prevencoes' => [
                    'Atenção ao andar nas instalações.',
                    'Utilizar capacete de segurança.',
                    'Utilizar acessos seguros.',
                ],
            ],
            [
                'id' => 'ruido',
                'risco' => 'Ruído',
                'peso' => 1.5,
                'prevencoes' => [
                    'Utilizar protetor auricular do tipo plug.',
                    'Utilizar abafador de concha.',
                ],
            ],
            [
                'id' => 'outro_risco',
                'risco' => 'Outro',
                'peso' => 1.5,
                'prevencoes' => [],
            ],
        ],
    ];
}

/**
 * Catálogo oficial baseado no formulário APRO - Análise Preliminar de Risco Operação (Plus Mineral).
 */
function aproCatalogoFormulario(): array
{
    return [
        'equipamentos' => [
            ['id' => 'escada', 'label' => 'Escada Inspecionada', 'peso' => 2.5],
            ['id' => 'pta', 'label' => 'Plataforma / PTA', 'peso' => 3.0],
            ['id' => 'veiculo_operacional', 'label' => 'Veículo Operacional', 'peso' => 2.0],
            ['id' => 'equipamento_rotativo', 'label' => 'Equipamento Rotativo / Correia', 'peso' => 2.5],
            ['id' => 'sistema_tagout', 'label' => 'Sistema Tagout / Bloqueio', 'peso' => 2.5],
            ['id' => 'nao_aplicavel', 'label' => 'Não Aplicável', 'peso' => 1.0],
        ],
        'epis' => [
            ['id' => 'capacete_jugular', 'label' => 'Capacete com Jugular (Obrigatório)', 'peso' => 2.0],
            ['id' => 'oculos_seguranca', 'label' => 'Óculos de Segurança (Obrigatório)', 'peso' => 2.0],
            ['id' => 'protetor_auricular', 'label' => 'Protetor Auricular (Obrigatório)', 'peso' => 2.0],
            ['id' => 'faixa_refletiva', 'label' => 'Faixa Refletiva (Obrigatório)', 'peso' => 1.5],
            ['id' => 'botina_seguranca', 'label' => 'Botina de Segurança (Obrigatório)', 'peso' => 2.0],
            ['id' => 'luvas_anti_corte', 'label' => 'Luvas Anti Corte (Obrigatório)', 'peso' => 2.0],
            ['id' => 'luva_pvc_nitrilica', 'label' => 'Luva de PVC / Nitrílica', 'peso' => 2.0],
            ['id' => 'bota_borracha', 'label' => 'Bota de Borracha', 'peso' => 1.5],
            ['id' => 'macacao_tyvek', 'label' => 'Macacão Impermeável - Tyvek', 'peso' => 2.0],
            ['id' => 'respirador_pff2', 'label' => 'Respirador PFF2', 'peso' => 2.5],
            ['id' => 'cinturao_talabarte', 'label' => 'Cinto de Segurança c/ Talabarte', 'peso' => 3.0],
        ],
        'secoes' => [
            [
                'id' => 'acoes_gerais_operacao',
                'nome' => 'Ações Gerais (Operação)',
                'peso' => 1.5,
                'tem_na' => false,
                'itens' => [
                    'Equipamentos devidamente bloqueados, quando necessário e conforme procedimento interno de bloqueio.',
                    'Utilizar roupa impermeável para realização de limpeza.',
                    'Não utilizar adornos que possam causar pontos de agarramento.',
                    'Utilizar equipamentos elétricos com plugs adequados.',
                    'Evitar brincadeiras inadequadas no local de trabalho.',
                ],
            ],
            [
                'id' => 'conducao_veiculos',
                'nome' => 'Condução de Veículos',
                'peso' => 2.0,
                'tem_na' => true,
                'itens' => [
                    'Somente condutor habilitação compatível com o veículo.',
                    'Está portando credencial para condução e na validade.',
                    'Check list do veículo feito e aprovado pelo condutor.',
                    'Respeitar regras do PC-15 Política de Trânsito Itaminas.',
                ],
            ],
            [
                'id' => 'producao',
                'nome' => 'Produção',
                'peso' => 2.5,
                'tem_na' => true,
                'itens' => [
                    'Funcionários portando crachá das credenciais de capacitação.',
                    'Não "pedalar" correias.',
                    'Não subir em equipamento vibratório.',
                    'Não improvisar ferramentas.',
                    'Não subir em guarda-corpos.',
                    'Manter as proteções de segurança das polias, eixos, cardan, engrenagens, entre outros, nos devidos locais.',
                    'Manter a organização do local de trabalho.',
                    'Não se posicionar em local onde houver risco de esmagamento sem o devido bloqueio.',
                    'Não colocar membros superiores e/ou inferiores em partes rotativas.',
                    'Manter as proteções das correias nos locais adequados.',
                    'Não realizar tarefa sem treinamento ou instrução adequada.',
                    'Não realizar tarefas que exponham sua integridade física.',
                    'Acesso aos pontos de amostragem livres.',
                    'Manter as proteções de segurança, tais como os guarda-corpos, linha de vida, corrimãos, entre outros, nos devidos locais.',
                    'Respeitar as normas de segurança da empresa.',
                ],
            ],
            [
                'id' => 'acoes_gerais_acesso',
                'nome' => 'Ações Gerais (Escadas e Cinto)',
                'peso' => 2.5,
                'tem_na' => false,
                'itens' => [
                    'Evitar brincadeiras inadequadas no local de trabalho.',
                    'Utilizar roupa impermeável para realização de limpeza.',
                    'Não utilizar adornos que possam causar pontos de agarramento.',
                    'Escada em uso para acesso a válvulas e outros, liberada por inspeção formalizada em check list (cor do mês correta).',
                    'Utilizar cinto de segurança com talabarte de duplo trava-quedas.',
                ],
            ],
            [
                'id' => 'protecao_maos',
                'nome' => 'Proteção das Mãos',
                'peso' => 2.0,
                'tem_na' => false,
                'itens' => [
                    'Não colocar as mãos em locais onde houver risco de esmagamento.',
                    'Utilizar luvas adequadas para cada tipo de atividade.',
                    'Não colocar as mãos sob carga suspensa.',
                    'Utilizar creme protetor para as mãos.',
                    'Não colocar as mãos em equipamentos em funcionamento.',
                ],
            ],
        ],
        'riscos' => [
            [
                'id' => 'queda_material',
                'risco' => 'Queda de Material / Equipamento',
                'peso' => 2.0,
                'prevencoes' => [
                    'Acondicionar as ferramentas adequadamente.',
                    "Não colocar ferramentas e/ou peças em locais indevidos.",
                    'Utilizar capacete de segurança.',
                ],
            ],
            [
                'id' => 'lesao_corte',
                'risco' => 'Lesão / Corte',
                'peso' => 1.5,
                'prevencoes' => [
                    'Utilizar ferramentas adequadas e permitidas pela empresa.',
                    'Utilizar EPIs adequados.',
                    'Não improvisar ferramentas.',
                    'Eliminar situação de risco.',
                    'Atenção ao utilizar ferramentas perfurocortantes.',
                ],
            ],
            [
                'id' => 'choque_eletrico',
                'risco' => 'Choque Elétrico',
                'peso' => 3.0,
                'prevencoes' => [
                    'Utilizar botina de segurança.',
                    'Utilizar equipamentos com plugues adequados.',
                    'Cuidados com cabos e extensões elétricas.',
                    'Não passar cabos elétricos em locais com água ou condutor elétrico.',
                ],
            ],
            [
                'id' => 'produto_quimico',
                'risco' => 'Produto Químico',
                'peso' => 2.5,
                'prevencoes' => [
                    "Utilizar EPI's adequados.",
                    'Evitar contato direto com produtos químicos.',
                    'Cuidados ao manusear produto químico.',
                    'Kit de contenção ao vazamento no local.',
                ],
            ],
            [
                'id' => 'intoxicacao',
                'risco' => 'Intoxicação',
                'peso' => 2.5,
                'prevencoes' => [
                    "Utilizar EPI's adequados.",
                    'Utilizar creme de proteção para a pele.',
                    'Evitar contato direto com produto químico.',
                ],
            ],
            [
                'id' => 'torcao',
                'risco' => 'Torção',
                'peso' => 1.5,
                'prevencoes' => [
                    'Botina amarrada até o último furo.',
                    'Acessos e corredores livres de obstáculos.',
                ],
            ],
            [
                'id' => 'esmagamento',
                'risco' => 'Esmagamento',
                'peso' => 3.0,
                'prevencoes' => [
                    'Efetuar bloqueio do equipamento.',
                    'Não se posicionar em local onde haja risco de esmagamento.',
                    'Proteções a rolamento e correias devidamente posicionadas.',
                ],
            ],
            [
                'id' => 'ruido',
                'risco' => 'Ruído',
                'peso' => 1.5,
                'prevencoes' => [
                    'Utilizar protetor auricular do tipo plug ou concha.',
                    'Rádio comunicador com fone.',
                ],
            ],
            [
                'id' => 'esforco_excessivo',
                'risco' => 'Esforço Excessivo',
                'peso' => 1.5,
                'prevencoes' => [
                    'Utilizar equipamento de apoio para levantar pesos.',
                    'Realizar atividade em dupla, minimamente.',
                ],
            ],
            [
                'id' => 'agarramento_prensamento',
                'risco' => 'Agarramento / Prensamento',
                'peso' => 3.0,
                'prevencoes' => [
                    'Não utilizar adornos nos locais de trabalho.',
                    'Manter as proteções de partes rotativas nos locais adequados.',
                    'Bloquear equipamentos.',
                ],
            ],
            [
                'id' => 'colisao',
                'risco' => 'Colisão',
                'peso' => 2.5,
                'prevencoes' => [
                    'Trafegar na faixa correta de direção.',
                    'Ultrapassar somente em locais permitidos e seguros.',
                    'Não utilizar celular enquanto dirigir.',
                ],
            ],
            [
                'id' => 'explosao_incendio',
                'risco' => 'Explosão / Incêndio',
                'peso' => 3.0,
                'prevencoes' => [
                    'Manter extintor próximo ao local da tarefa.',
                    'Não gerar faíscas / chamas próximo a produtos inflamáveis.',
                    'Não fumar.',
                    'Proteger material inflamável.',
                    'Utilizar válvulas corta-chamas.',
                ],
            ],
            [
                'id' => 'batida_contra',
                'risco' => 'Batida Contra',
                'peso' => 1.5,
                'prevencoes' => [
                    'Atenção ao andar nas instalações.',
                    'Utilizar capacete de segurança.',
                    'Utilizar acessos seguros.',
                ],
            ],
            [
                'id' => 'outro_risco',
                'risco' => 'Outro',
                'peso' => 1.5,
                'prevencoes' => [],
            ],
        ],
    ];
}

function aprdNormalizarTipoDocumento(?string $tipo): string
{
    $upper = strtoupper(trim((string)($tipo ?? 'APRD')));
    return $upper === 'APRO' ? 'APRO' : 'APRD';
}

function aprdCatalogoPorTipo(string $tipoDocumento): array
{
    return aprdNormalizarTipoDocumento($tipoDocumento) === 'APRO'
        ? aproCatalogoFormulario()
        : aprdCatalogoFormulario();
}

/**
 * Critérios padrão de conferência manual de auditoria com pesos por categoria.
 */
function aprdCriteriosAuditoriaPadrao(): array
{
    return [
        [
            'criterio' => 1,
            'categoria' => 'Equipamentos',
            'peso' => 2.0,
            'verificacao' => 'Equipamento marcado/aplicado é compatível com a descrição do serviço ou operação.',
        ],
        [
            'criterio' => 2,
            'categoria' => 'EPIs Obrigatórios',
            'peso' => 2.0,
            'verificacao' => 'EPIs obrigatórios para a atividade ou turno estão devidamente assinalados.',
        ],
        [
            'criterio' => 3,
            'categoria' => 'Participantes, Horários/Turno e Liberação',
            'peso' => 1.5,
            'verificacao' => 'Participantes conferem com assinaturas, horários/turno preenchidos e responsável assinou a liberação.',
        ],
        [
            'criterio' => 4,
            'categoria' => 'Tipos de Trabalho / Precauções',
            'peso' => 2.0,
            'verificacao' => 'Seções aplicáveis de tipo de trabalho têm itens assinalados e seções não aplicáveis estão marcadas como N/A.',
        ],
        [
            'criterio' => 5,
            'categoria' => 'Riscos e Prevenções',
            'peso' => 2.5,
            'verificacao' => 'Todos os riscos marcados como SIM possuem prevenção correspondente assinalada.',
        ],
    ];
}

function aprdEscapar($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function aprdObterAuditorLogado(mysqli $conn): array
{
    $usuarioId = (int)($_SESSION['usuario_id'] ?? $_SESSION['id'] ?? 0);
    $auditor = [
        'usuario_id' => $usuarioId,
        'matricula' => trim((string)($_SESSION['matricula'] ?? '')),
        'nome' => trim((string)($_SESSION['nome'] ?? '')),
        'funcao' => trim((string)($_SESSION['funcao'] ?? '')),
        'setor' => '',
    ];

    if ($usuarioId > 0) {
        $stmt = $conn->prepare('SELECT id, matricula, nome_completo, funcao, setor FROM usuarios WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $usuarioId);
            if ($stmt->execute()) {
                $row = $stmt->get_result()->fetch_assoc();
                if ($row) {
                    $auditor['usuario_id'] = (int)$row['id'];
                    $auditor['matricula'] = trim((string)($row['matricula'] ?? $auditor['matricula']));
                    $auditor['nome'] = trim((string)($row['nome_completo'] ?? $auditor['nome']));
                    $auditor['funcao'] = trim((string)($row['funcao'] ?? $auditor['funcao']));
                    $auditor['setor'] = trim((string)($row['setor'] ?? ''));
                }
            }
            $stmt->close();
        }
    }

    return $auditor;
}

function aprdListarFuncionariosAtivos(mysqli $conn): array
{
    $filtroVisibilidade = function_exists('sqlFiltroVisibilidade')
        ? sqlFiltroVisibilidade('u')
        : " AND u.visibilidade = 'visivel'";

    $sql = "SELECT u.id, u.matricula, u.nome_completo, u.funcao, u.setor
            FROM usuarios u
            WHERE u.status_conta = 'Ativo'
              AND u.visibilidade != 'fantasma'
              {$filtroVisibilidade}
            ORDER BY u.nome_completo ASC";

    $res = $conn->query($sql);
    if (!$res) {
        throw new RuntimeException('Não foi possível consultar os funcionários cadastrados: ' . $conn->error);
    }

    $lista = [];
    while ($row = $res->fetch_assoc()) {
        $lista[] = [
            'id' => (int)$row['id'],
            'matricula' => trim((string)($row['matricula'] ?? '')),
            'nome' => trim((string)($row['nome_completo'] ?? '')),
            'funcao' => trim((string)($row['funcao'] ?? '')),
            'setor' => trim((string)($row['setor'] ?? '')),
        ];
    }
    $res->free();

    return $lista;
}

function aprdResolverFuncionariosEnvolvidos(mysqli $conn, array $entrada): array
{
    $porId = [];
    foreach ($entrada as $item) {
        if (!is_array($item)) {
            continue;
        }
        $uid = (int)($item['usuario_id'] ?? $item['id'] ?? 0);
        if ($uid > 0 && !isset($porId[$uid])) {
            $porId[$uid] = !empty($item['assinado']);
        }
    }

    if (!$porId) {
        return [];
    }

    $ids = array_keys($porId);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $sql = "SELECT id, matricula, nome_completo, funcao, setor
            FROM usuarios
            WHERE id IN ({$placeholders})";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Falha ao validar funcionários envolvidos: ' . $conn->error);
    }
    $stmt->bind_param($types, ...$ids);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        throw new RuntimeException('Falha ao consultar funcionários envolvidos: ' . $err);
    }

    $res = $stmt->get_result();
    $mapaBanco = [];
    while ($row = $res->fetch_assoc()) {
        $mapaBanco[(int)$row['id']] = $row;
    }
    $stmt->close();

    $resolvidos = [];
    foreach ($porId as $uid => $assinado) {
        if (!isset($mapaBanco[$uid])) {
            continue;
        }
        $row = $mapaBanco[$uid];
        $resolvidos[] = [
            'usuario_id' => $uid,
            'matricula' => trim((string)($row['matricula'] ?? '')),
            'nome' => trim((string)($row['nome_completo'] ?? '')),
            'funcao' => trim((string)($row['funcao'] ?? '')),
            'setor' => trim((string)($row['setor'] ?? '')),
            'assinado' => $assinado,
        ];
    }

    return $resolvidos;
}

function aprdResolverResponsavelLiberacao(mysqli $conn, int $usuarioId, string $nomeFallback = '', string $setorFallback = ''): array
{
    if ($usuarioId > 0) {
        $stmt = $conn->prepare('SELECT id, matricula, nome_completo, funcao, setor FROM usuarios WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $usuarioId);
            if ($stmt->execute()) {
                $row = $stmt->get_result()->fetch_assoc();
                if ($row) {
                    $stmt->close();
                    $funcaoSetor = trim((string)($row['funcao'] ?? ''));
                    if (!empty($row['setor'])) {
                        $funcaoSetor = $funcaoSetor !== ''
                            ? $funcaoSetor . ' / ' . trim((string)$row['setor'])
                            : trim((string)$row['setor']);
                    }
                    return [
                        'usuario_id' => (int)$row['id'],
                        'matricula' => trim((string)($row['matricula'] ?? '')),
                        'nome_responsavel' => trim((string)($row['nome_completo'] ?? '')),
                        'setor_funcao' => mb_substr($funcaoSetor, 0, 100),
                    ];
                }
            }
            $stmt->close();
        }
    }

    return [
        'usuario_id' => 0,
        'matricula' => '',
        'nome_responsavel' => mb_substr(trim($nomeFallback), 0, 120),
        'setor_funcao' => mb_substr(trim($setorFallback), 0, 100),
    ];
}

function aprdCalcularResumoPesos(array $analise): array
{
    $tipoDoc = aprdNormalizarTipoDocumento($analise['tipo_documento'] ?? 'APRD');
    $catalogo = aprdCatalogoPorTipo($tipoDoc);

    $pesoEquipMap = [];
    foreach ($catalogo['equipamentos'] as $eq) {
        $pesoEquipMap[$eq['id']] = (float)($eq['peso'] ?? 1.0);
    }
    $pesoEpiMap = [];
    foreach ($catalogo['epis'] as $ep) {
        $pesoEpiMap[$ep['id']] = (float)($ep['peso'] ?? 1.0);
    }
    $pesoSecaoMap = [];
    foreach ($catalogo['secoes'] as $sec) {
        $pesoSecaoMap[$sec['id']] = (float)($sec['peso'] ?? 1.0);
    }
    $pesoRiscoMap = [];
    foreach ($catalogo['riscos'] as $r) {
        $pesoRiscoMap[$r['id']] = (float)($r['peso'] ?? 1.0);
    }

    $pesoEquipamentos = 0.0;
    foreach ((array)($analise['equipamentos'] ?? []) as $eqId) {
        $pesoEquipamentos += $pesoEquipMap[$eqId] ?? 1.0;
    }

    $pesoEpis = 0.0;
    foreach ((array)($analise['epis'] ?? []) as $epi) {
        if (($epi['status'] ?? '') === 'SIM') {
            $pesoEpis += $pesoEpiMap[$epi['id'] ?? ''] ?? 1.0;
        }
    }

    $pesoTiposTrabalho = 0.0;
    foreach ((array)($analise['secoes'] ?? []) as $sec) {
        $temItemMarcado = false;
        foreach ((array)($sec['itens'] ?? []) as $it) {
            if (!empty($it['marcado'])) {
                $temItemMarcado = true;
                break;
            }
        }
        if ($temItemMarcado && empty($sec['marcado_na'])) {
            $pesoTiposTrabalho += $pesoSecaoMap[$sec['id'] ?? ''] ?? 1.0;
        }
    }

    $pesoRiscos = 0.0;
    foreach ((array)($analise['riscos'] ?? []) as $risco) {
        if (($risco['sim_nao'] ?? '') === 'SIM') {
            $pesoRiscos += $pesoRiscoMap[$risco['id'] ?? ''] ?? 1.5;
        }
    }

    $pesoTotalOperacional = round($pesoEquipamentos + $pesoEpis + $pesoTiposTrabalho + $pesoRiscos, 1);
    $nivelCriticidade = 'Baixo';
    if ($pesoTotalOperacional >= 35.0) {
        $nivelCriticidade = 'Crítico';
    } elseif ($pesoTotalOperacional >= 20.0) {
        $nivelCriticidade = 'Alto';
    } elseif ($pesoTotalOperacional >= 10.0) {
        $nivelCriticidade = 'Moderado';
    }

    return [
        'peso_equipamentos' => round($pesoEquipamentos, 1),
        'peso_epis' => round($pesoEpis, 1),
        'peso_tipos_trabalho' => round($pesoTiposTrabalho, 1),
        'peso_riscos' => round($pesoRiscos, 1),
        'peso_total_operacional' => $pesoTotalOperacional,
        'nivel_criticidade' => $nivelCriticidade,
    ];
}

function garantirTabelaAprd(mysqli $conn): void
{
    $sql = "CREATE TABLE IF NOT EXISTS aprd_analises (
        id INT AUTO_INCREMENT PRIMARY KEY,
        analise_json LONGTEXT NOT NULL,
        relatorio_html LONGTEXT NOT NULL,
        arquivo_path VARCHAR(255) DEFAULT NULL,
        criado_por INT DEFAULT NULL,
        data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_aprd_data (data_cadastro)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sql)) {
        throw new RuntimeException('Não foi possível preparar a tabela de APRD: ' . $conn->error);
    }
}

function diretorioArquivosAprd(): string
{
    $configurado = trim((string)env('APRD_STORAGE_PATH', ''));
    if ($configurado === '') {
        return dirname(__DIR__, 3)
            . DIRECTORY_SEPARATOR . '.sigm-private-storage'
            . DIRECTORY_SEPARATOR . 'seguranca'
            . DIRECTORY_SEPARATOR . 'aprd';
    }

    $absolutoWindows = preg_match('/^[A-Za-z]:[\\\\\/]/', $configurado) === 1
        || strpos($configurado, '\\\\') === 0;
    $absolutoUnix = strpos($configurado, '/') === 0;
    if (!$absolutoWindows && !$absolutoUnix) {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $configurado;
    }

    return rtrim($configurado, '\\/');
}

function aprdMimesPermitidos(): array
{
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/avif' => 'avif',
        'application/pdf' => 'pdf',
    ];
}

function validarMidiaAprd(array $arquivo): array
{
    if (!isset($arquivo['error']) || is_array($arquivo['error'])) {
        throw new DomainException('Arquivo de mídia inválido.');
    }
    if ($arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return [];
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $mensagens = [
            UPLOAD_ERR_INI_SIZE => 'O arquivo excede o limite de upload configurado no servidor.',
            UPLOAD_ERR_FORM_SIZE => 'O arquivo enviado excede o limite permitido.',
            UPLOAD_ERR_PARTIAL => 'O envio do arquivo foi interrompido. Tente novamente.',
        ];
        throw new DomainException($mensagens[$arquivo['error']] ?? 'Não foi possível receber o arquivo.');
    }

    if (!isset($arquivo['size'], $arquivo['tmp_name'])
        || !is_string($arquivo['tmp_name'])
        || !is_uploaded_file($arquivo['tmp_name'])
        || $arquivo['size'] <= 0) {
        throw new DomainException('Arquivo enviado vazio ou inválido.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($arquivo['tmp_name']);
    $permitidos = aprdMimesPermitidos();
    if (!isset($permitidos[$mime])) {
        throw new DomainException('Formato não suportado (' . $mime . '). Envie JPG, PNG, WEBP, GIF, BMP, AVIF ou PDF.');
    }

    $limiteBytes = $mime === 'application/pdf' ? 20 * 1024 * 1024 : 12 * 1024 * 1024;
    if ($arquivo['size'] > $limiteBytes) {
        $limiteMb = (int)($limiteBytes / (1024 * 1024));
        throw new DomainException("O arquivo precisa ter até {$limiteMb} MB.");
    }

    if ($mime !== 'application/pdf') {
        $dimensoes = @getimagesize($arquivo['tmp_name']);
        if ($dimensoes === false || !isset($dimensoes[0], $dimensoes[1]) || $dimensoes[0] < 1 || $dimensoes[1] < 1) {
            throw new DomainException('Não foi possível validar as dimensões da imagem enviada.');
        }
    }

    return [
        'extensao' => $permitidos[$mime],
        'mime' => $mime,
        'nome_original' => mb_substr(basename((string)($arquivo['name'] ?? 'documento')), 0, 120),
    ];
}

function normalizarFilesMultiplos(array $filesEntry): array
{
    if (!isset($filesEntry['name'])) {
        return [];
    }
    if (!is_array($filesEntry['name'])) {
        return [$filesEntry];
    }

    $lista = [];
    $total = count($filesEntry['name']);
    for ($i = 0; $i < $total; $i++) {
        $lista[] = [
            'name' => $filesEntry['name'][$i] ?? '',
            'type' => $filesEntry['type'][$i] ?? '',
            'tmp_name' => $filesEntry['tmp_name'][$i] ?? '',
            'error' => $filesEntry['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $filesEntry['size'][$i] ?? 0,
        ];
    }
    return $lista;
}

function armazenarMidiasAprd(array $arquivosNormalizados, array $rotulos = []): array
{
    if (!$arquivosNormalizados) {
        return [];
    }

    $diretorio = diretorioArquivosAprd();
    if (!is_dir($diretorio) && !@mkdir($diretorio, 0700, true) && !is_dir($diretorio)) {
        throw new RuntimeException('Não foi possível criar o diretório privado de armazenamento da APRD.');
    }
    if (!is_writable($diretorio)) {
        throw new RuntimeException('O diretório privado de armazenamento da APRD não permite gravação.');
    }

    $armazenados = [];
    try {
        foreach ($arquivosNormalizados as $idx => $arquivo) {
            $validacao = validarMidiaAprd($arquivo);
            if (!$validacao) {
                continue;
            }
            $nome = bin2hex(random_bytes(16)) . '.' . $validacao['extensao'];
            $destino = $diretorio . DIRECTORY_SEPARATOR . $nome;
            if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
                throw new RuntimeException('Não foi possível armazenar o arquivo enviado.');
            }
            @chmod($destino, 0600);
            $armazenados[] = [
                'arquivo' => $nome,
                'nome_original' => $validacao['nome_original'],
                'mime' => $validacao['mime'],
                'lado' => (string)($rotulos[$idx] ?? ''),
            ];
        }
    } catch (Throwable $e) {
        removerArquivosAprd($armazenados);
        throw $e;
    }

    return $armazenados;
}

function caminhoArquivoAprd(string $nome): ?string
{
    $base = basename($nome);
    if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif|bmp|avif|pdf)$/', $base) !== 1) {
        return null;
    }

    $arquivo = diretorioArquivosAprd() . DIRECTORY_SEPARATOR . $base;
    return is_file($arquivo) && is_readable($arquivo) ? $arquivo : null;
}

function removerArquivosAprd(array $listaArquivos): void
{
    foreach ($listaArquivos as $item) {
        $nome = is_array($item) ? (string)($item['arquivo'] ?? '') : (string)$item;
        if ($nome === '') {
            continue;
        }
        $caminho = caminhoArquivoAprd($nome);
        if ($caminho !== null && !@unlink($caminho)) {
            error_log('Falha ao remover arquivo privado da APRD: ' . $nome);
        }
    }
}

function decodificarArquivosAprd(?string $arquivoPathColuna): array
{
    if ($arquivoPathColuna === null || trim($arquivoPathColuna) === '') {
        return [];
    }

    $decodificado = json_decode($arquivoPathColuna, true);
    if (is_array($decodificado)) {
        $saida = [];
        foreach ($decodificado as $item) {
            if (is_array($item) && !empty($item['arquivo'])) {
                $saida[] = [
                    'arquivo' => basename((string)$item['arquivo']),
                    'nome_original' => (string)($item['nome_original'] ?? $item['arquivo']),
                    'mime' => (string)($item['mime'] ?? ''),
                    'lado' => (string)($item['lado'] ?? ''),
                ];
            }
        }
        return $saida;
    }

    // Compatibilidade com registro legado contendo string única
    return [[
        'arquivo' => basename($arquivoPathColuna),
        'nome_original' => basename($arquivoPathColuna),
        'mime' => '',
    ]];
}

function aprdNormalizarData(?string $valor): string
{
    $valor = trim((string)($valor ?? ''));
    if ($valor === '') {
        return '';
    }

    // Aceita AAAA-MM-DD
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m) === 1) {
        if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return $valor;
        }
    }

    // Aceita dd/mm/aaaa ou dd/mm/aa (como 08/12/26)
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{2,4})$/', $valor, $m) === 1) {
        $ano = (int)$m[3];
        if (strlen($m[3]) === 2) {
            $ano += 2000;
        }
        $mes = (int)$m[2];
        $dia = (int)$m[1];
        if (checkdate($mes, $dia, $ano)) {
            return sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
        }
    }

    return $valor;
}

function aprdNormalizarHora(?string $valor): string
{
    $valor = trim((string)($valor ?? ''));
    if ($valor === '') {
        return '';
    }
    if (preg_match('/^(\d{1,2})[:hH](\d{2})$/', $valor, $m) === 1) {
        $h = (int)$m[1];
        $min = (int)$m[2];
        if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
            return sprintf('%02d:%02d', $h, $min);
        }
    }
    return '';
}

function aprdNormalizarStatusSimNao($valor): string
{
    if ($valor === true) {
        return 'SIM';
    }
    if ($valor === false) {
        return 'NAO';
    }
    $texto = mb_strtoupper(trim((string)($valor ?? '')), 'UTF-8');
    $texto = str_replace(['Ã', 'Á', 'À'], 'A', $texto);
    if (in_array($texto, ['SIM', 'S', 'YES', 'TRUE', '1', 'X'], true)) {
        return 'SIM';
    }
    if (in_array($texto, ['NAO', 'N', 'NO', 'FALSE', '0'], true)) {
        return 'NAO';
    }
    return 'NI';
}

function normalizarDadosAprd(array $raw): array
{
    $tipoDocumento = aprdNormalizarTipoDocumento($raw['tipo_documento'] ?? 'APRD');
    $catalogo = aprdCatalogoPorTipo($tipoDocumento);

    $equipMap = [];
    foreach ((array)($raw['equipamentos'] ?? []) as $eq) {
        if (is_string($eq)) {
            $equipMap[mb_strtolower(trim($eq), 'UTF-8')] = true;
        }
    }
    if (!empty($raw['equipamento']) && is_string($raw['equipamento'])) {
        foreach (explode(',', $raw['equipamento']) as $parte) {
            $equipMap[mb_strtolower(trim($parte), 'UTF-8')] = true;
        }
    }

    $equipamentosMarcados = [];
    foreach ($catalogo['equipamentos'] as $item) {
        $idMatch = isset($equipMap[$item['id']]);
        $labelMatch = isset($equipMap[mb_strtolower($item['label'], 'UTF-8')]);
        if ($idMatch || $labelMatch) {
            $equipamentosMarcados[] = $item['id'];
        }
    }

    // EPIs
    $episEntrada = is_array($raw['epis'] ?? null) ? $raw['epis'] : [];
    $episPorChave = [];
    foreach ($episEntrada as $epi) {
        if (!is_array($epi)) {
            continue;
        }
        $chave = mb_strtolower(trim((string)($epi['id'] ?? $epi['nome'] ?? '')), 'UTF-8');
        if ($chave !== '') {
            $episPorChave[$chave] = $epi;
        }
    }

    $epis = [];
    foreach ($catalogo['epis'] as $epiCat) {
        $encontrado = $episPorChave[$epiCat['id']]
            ?? $episPorChave[mb_strtolower($epiCat['label'], 'UTF-8')]
            ?? null;
        $status = 'NI';
        $detalhe = '';
        if (is_array($encontrado)) {
            if (isset($encontrado['status'])) {
                $status = aprdNormalizarStatusSimNao($encontrado['status']);
            } elseif (array_key_exists('marcado', $encontrado)) {
                $status = $encontrado['marcado'] === null ? 'NI' : aprdNormalizarStatusSimNao($encontrado['marcado']);
            }
            $detalhe = mb_substr(trim((string)($encontrado['detalhe'] ?? '')), 0, 120);
        }
        $epis[] = [
            'id' => $epiCat['id'],
            'nome' => $epiCat['label'],
            'status' => $status,
            'detalhe' => $detalhe,
        ];
    }

    // Seções de precauções
    $secoesEntrada = is_array($raw['secoes'] ?? null) ? $raw['secoes'] : [];
    $secoesPorChave = [];
    foreach ($secoesEntrada as $sec) {
        if (!is_array($sec)) {
            continue;
        }
        $chave = mb_strtolower(trim((string)($sec['id'] ?? $sec['nome'] ?? '')), 'UTF-8');
        if ($chave !== '') {
            $secoesPorChave[$chave] = $sec;
        }
    }

    $secoes = [];
    foreach ($catalogo['secoes'] as $secCat) {
        $encontrada = $secoesPorChave[$secCat['id']]
            ?? $secoesPorChave[mb_strtolower($secCat['nome'], 'UTF-8')]
            ?? [];
        $marcadoNa = $secCat['tem_na'] ? !empty($encontrada['marcado_na']) : false;

        $itensMarcadosEntrada = [];
        foreach ((array)($encontrada['itens_marcados'] ?? []) as $it) {
            if (is_string($it) && trim($it) !== '') {
                $itensMarcadosEntrada[mb_strtolower(trim($it), 'UTF-8')] = true;
            }
        }
        // Também aceita array booleano por índice ou objetos {texto, marcado}
        $itensResultado = [];
        foreach ($secCat['itens'] as $idx => $textoItem) {
            $marcado = false;
            if (isset($itensMarcadosEntrada[mb_strtolower($textoItem, 'UTF-8')])) {
                $marcado = true;
            } elseif (isset($encontrada['itens'][$idx])) {
                $v = $encontrada['itens'][$idx];
                $marcado = is_array($v) ? !empty($v['marcado']) : (bool)$v;
            }
            $itensResultado[] = [
                'texto' => $textoItem,
                'marcado' => $marcado,
            ];
        }

        $secoes[] = [
            'id' => $secCat['id'],
            'nome' => $secCat['nome'],
            'tem_na' => $secCat['tem_na'],
            'marcado_na' => $marcadoNa,
            'itens' => $itensResultado,
        ];
    }

    // Riscos e Prevenções
    $riscosEntrada = is_array($raw['riscos'] ?? null) ? $raw['riscos'] : [];
    $riscosPorChave = [];
    foreach ($riscosEntrada as $r) {
        if (!is_array($r)) {
            continue;
        }
        $chave = mb_strtolower(trim((string)($r['id'] ?? $r['risco'] ?? '')), 'UTF-8');
        if ($chave !== '') {
            $riscosPorChave[$chave] = $r;
        }
    }

    $riscos = [];
    foreach ($catalogo['riscos'] as $riscoCat) {
        $encontrado = $riscosPorChave[$riscoCat['id']]
            ?? $riscosPorChave[mb_strtolower($riscoCat['risco'], 'UTF-8')]
            ?? [];
        $simNao = aprdNormalizarStatusSimNao($encontrado['sim_nao'] ?? 'NI');
        $prevMarcadasMap = [];
        foreach ((array)($encontrado['prevencoes_marcadas'] ?? []) as $pm) {
            if (is_string($pm) && trim($pm) !== '') {
                $prevMarcadasMap[mb_strtolower(trim($pm), 'UTF-8')] = true;
            }
        }

        $prevencoes = [];
        foreach ($riscoCat['prevencoes'] as $idx => $textoPrev) {
            $marcado = false;
            if (isset($prevMarcadasMap[mb_strtolower($textoPrev, 'UTF-8')])) {
                $marcado = true;
            } elseif (isset($encontrado['prevencoes'][$idx])) {
                $v = $encontrado['prevencoes'][$idx];
                $marcado = is_array($v) ? !empty($v['marcado']) : (bool)$v;
            }
            $prevencoes[] = [
                'texto' => $textoPrev,
                'marcado' => $marcado,
            ];
        }

        $riscos[] = [
            'id' => $riscoCat['id'],
            'risco' => $riscoCat['risco'],
            'detalhe' => mb_substr(trim((string)($encontrado['detalhe'] ?? '')), 0, 120),
            'sim_nao' => $simNao,
            'prevencoes' => $prevencoes,
        ];
    }

    // Funcionários envolvidos (selecionados do banco de dados)
    $funcionariosEnvolvidos = [];
    $idsVistos = [];
    foreach ((array)($raw['funcionarios_envolvidos'] ?? []) as $f) {
        if (!is_array($f)) {
            continue;
        }
        $uid = max(0, (int)($f['usuario_id'] ?? $f['id'] ?? 0));
        $matricula = mb_substr(trim((string)($f['matricula'] ?? '')), 0, 30);
        $nome = mb_substr(trim((string)($f['nome'] ?? '')), 0, 120);
        $funcao = mb_substr(trim((string)($f['funcao'] ?? '')), 0, 100);
        $setor = mb_substr(trim((string)($f['setor'] ?? '')), 0, 100);
        $assinado = !empty($f['assinado']);
        if ($uid === 0 && $nome === '') {
            continue;
        }
        if ($uid > 0 && isset($idsVistos[$uid])) {
            continue;
        }
        if ($uid > 0) {
            $idsVistos[$uid] = true;
        }
        $funcionariosEnvolvidos[] = [
            'usuario_id' => $uid,
            'matricula' => $matricula,
            'nome' => $nome,
            'funcao' => $funcao,
            'setor' => $setor,
            'assinado' => $assinado,
        ];
    }

    // Participantes
    $participantes = [];
    foreach ((array)($raw['participantes'] ?? []) as $p) {
        if (!is_array($p)) {
            continue;
        }
        $nome = mb_substr(trim((string)($p['nome'] ?? '')), 0, 120);
        $funcao = mb_substr(trim((string)($p['funcao'] ?? '')), 0, 100);
        $assinado = !empty($p['assinado']);
        if ($nome === '' && $funcao === '' && !$assinado) {
            continue;
        }
        $participantes[] = [
            'nome' => $nome,
            'funcao' => $funcao,
            'assinado' => $assinado,
        ];
    }

    $assinaturasParticipantes = count(array_filter($funcionariosEnvolvidos, static fn($f) => $f['assinado']))
        + count(array_filter($participantes, static fn($p) => $p['assinado']));
    if ($assinaturasParticipantes === 0 && isset($raw['assinaturas_participantes'])) {
        $assinaturasParticipantes = max(0, (int)$raw['assinaturas_participantes']);
    }

    $auditorRaw = is_array($raw['auditor'] ?? null) ? $raw['auditor'] : [];
    $auditor = [
        'usuario_id' => max(0, (int)($auditorRaw['usuario_id'] ?? 0)),
        'matricula' => mb_substr(trim((string)($auditorRaw['matricula'] ?? '')), 0, 30),
        'nome' => mb_substr(trim((string)($auditorRaw['nome'] ?? '')), 0, 120),
        'funcao' => mb_substr(trim((string)($auditorRaw['funcao'] ?? '')), 0, 100),
        'setor' => mb_substr(trim((string)($auditorRaw['setor'] ?? '')), 0, 100),
    ];

    // Liberação
    $liberacaoRaw = is_array($raw['liberacao'] ?? null) ? $raw['liberacao'] : [];
    $liberacao = [
        'usuario_id' => max(0, (int)($liberacaoRaw['usuario_id'] ?? 0)),
        'matricula' => mb_substr(trim((string)($liberacaoRaw['matricula'] ?? '')), 0, 30),
        'nome_responsavel' => mb_substr(trim((string)($liberacaoRaw['nome_responsavel'] ?? $raw['responsavel_nome'] ?? '')), 0, 120),
        'setor_funcao' => mb_substr(trim((string)($liberacaoRaw['setor_funcao'] ?? '')), 0, 100),
        'assinado' => isset($liberacaoRaw['assinado']) ? (bool)$liberacaoRaw['assinado'] : !empty($raw['responsavel_assinou']),
    ];

    // Itens de auditoria com peso
    $pesosPadrao = [];
    foreach (aprdCriteriosAuditoriaPadrao() as $cp) {
        $pesosPadrao[(int)$cp['criterio']] = (float)$cp['peso'];
    }

    $itensAuditoria = [];
    $somaPesosTotal = 0.0;
    $somaPesosConformes = 0.0;
    foreach ((array)($raw['itens_auditoria'] ?? $raw['itens'] ?? []) as $it) {
        if (!is_array($it)) {
            continue;
        }
        $criterio = max(1, min(5, (int)($it['criterio'] ?? 1)));
        $categoria = mb_substr(trim((string)($it['categoria'] ?? '')), 0, 80);
        $verificacao = mb_substr(trim((string)($it['verificacao'] ?? '')), 0, 255);
        $evidencia = mb_substr(trim((string)($it['evidencia'] ?? '')), 0, 500);
        $peso = isset($it['peso']) && is_numeric($it['peso'])
            ? max(0.5, min(10.0, (float)$it['peso']))
            : ($pesosPadrao[$criterio] ?? 1.0);
        if ($verificacao === '' && $evidencia === '') {
            continue;
        }
        $conforme = (bool)($it['conforme'] ?? false);
        $somaPesosTotal += $peso;
        if ($conforme) {
            $somaPesosConformes += $peso;
        }
        $itensAuditoria[] = [
            'criterio' => $criterio,
            'categoria' => $categoria !== '' ? $categoria : 'Critério ' . $criterio,
            'peso' => round($peso, 1),
            'verificacao' => $verificacao,
            'conforme' => $conforme,
            'evidencia' => $evidencia,
        ];
    }

    $score = $somaPesosTotal > 0
        ? (int)round(($somaPesosConformes / $somaPesosTotal) * 100)
        : max(0, min(100, (int)round((float)($raw['score'] ?? 0))));

    $dadosNormalizados = [
        'tipo_documento' => $tipoDocumento,
        'empresa' => mb_substr(trim((string)($raw['empresa'] ?? '')), 0, 120),
        'operacao' => mb_substr(trim((string)($raw['operacao'] ?? '')), 0, 120),
        'condicoes_climaticas' => mb_substr(trim((string)($raw['condicoes_climaticas'] ?? '')), 0, 120),
        'mudancas' => mb_substr(trim((string)($raw['mudancas'] ?? '')), 0, 120),
        'dds' => mb_substr(trim((string)($raw['dds'] ?? '')), 0, 120),
        'turno' => mb_substr(trim((string)($raw['turno'] ?? '')), 0, 40),
        'data' => aprdNormalizarData((string)($raw['data'] ?? '')),
        'inicio' => aprdNormalizarHora((string)($raw['inicio'] ?? '')),
        'termino' => aprdNormalizarHora((string)($raw['termino'] ?? '')),
        'num_funcionarios' => max(0, (int)($raw['num_funcionarios'] ?? 0)),
        'servico' => mb_substr(trim((string)($raw['servico'] ?? '')), 0, 300),
        'equipamentos' => $equipamentosMarcados,
        'equipamento_outros' => mb_substr(trim((string)($raw['equipamento_outros'] ?? '')), 0, 120),
        'equipamento_compativel' => ($raw['equipamento_compativel'] ?? true) !== false,
        'epis' => $epis,
        'secoes' => $secoes,
        'riscos' => $riscos,
        'observacoes_aprd' => mb_substr(trim((string)($raw['observacoes_aprd'] ?? '')), 0, 1000),
        'auditor' => $auditor,
        'funcionarios_envolvidos' => $funcionariosEnvolvidos,
        'participantes' => $participantes,
        'assinaturas_participantes' => $assinaturasParticipantes,
        'liberacao' => $liberacao,
        'responsavel_nome' => $liberacao['nome_responsavel'],
        'responsavel_assinou' => $liberacao['assinado'],
        'score' => $score,
        'itens_auditoria' => $itensAuditoria,
        'observacoes_auditoria' => mb_substr(trim((string)($raw['observacoes_auditoria'] ?? $raw['observacoes'] ?? '')), 0, 1500),
        'contexto_auditor' => mb_substr(trim((string)($raw['contexto_auditor'] ?? '')), 0, 600),
    ];
    $dadosNormalizados['resumo_pesos'] = aprdCalcularResumoPesos($dadosNormalizados);

    return $dadosNormalizados;
}

function aprdResumoConformidade(array $analise): array
{
    $itens = $analise['itens_auditoria'] ?? [];
    $naoConformes = 0;
    foreach ($itens as $item) {
        if (empty($item['conforme'])) {
            $naoConformes++;
        }
    }
    return [
        'total_itens' => count($itens),
        'nao_conformidades' => $naoConformes,
        'conformes' => count($itens) - $naoConformes,
    ];
}

function gerarRelatorioAprdHtml(array $analise): string
{
    $tipoDoc = aprdNormalizarTipoDocumento($analise['tipo_documento'] ?? 'APRD');
    $catalogo = aprdCatalogoPorTipo($tipoDoc);
    $resumoPesos = is_array($analise['resumo_pesos'] ?? null)
        ? $analise['resumo_pesos']
        : aprdCalcularResumoPesos($analise);
    $equipLabels = [];
    foreach ($catalogo['equipamentos'] as $eq) {
        $equipLabels[$eq['id']] = $eq['label'];
    }

    $equipNomes = [];
    foreach ((array)($analise['equipamentos'] ?? []) as $eqId) {
        $label = $equipLabels[$eqId] ?? $eqId;
        if ($eqId === 'outros' && !empty($analise['equipamento_outros'])) {
            $label .= ': ' . $analise['equipamento_outros'];
        }
        $equipNomes[] = $label;
    }
    $equipTexto = $equipNomes ? implode(', ', $equipNomes) : 'Não identificado';

    $dataFmt = $analise['data'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $analise['data'])
        ? date('d/m/Y', strtotime($analise['data']))
        : ($analise['data'] !== '' ? $analise['data'] : 'Não informada');

    $score = (int)($analise['score'] ?? 0);
    $scoreCor = $score >= 80 ? '#166534' : ($score >= 50 ? '#92400e' : '#991b1b');
    $scoreBg = $score >= 80 ? '#dcfce7' : ($score >= 50 ? '#fef3c7' : '#fee2e2');

    ob_start();
    ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Relatório APRD - <?= aprdEscapar($dataFmt) ?></title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; margin: 0; padding: 24px; background: #fff; font-size: 12px; line-height: 1.45; }
    .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
    .brand { font-size: 11px; text-transform: uppercase; letter-spacing: .12em; color: #64748b; font-weight: bold; }
    h1 { margin: 4px 0 0; font-size: 20px; color: #0f172a; }
    .score-box { padding: 8px 14px; border-radius: 6px; font-weight: bold; font-size: 15px; background: <?= $scoreBg ?>; color: <?= $scoreCor ?>; text-align: center; }
    .grid-meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
    .meta-card { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; background: #f8fafc; }
    .meta-card small { display: block; font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold; }
    .meta-card strong { font-size: 13px; color: #0f172a; }
    h2 { font-size: 13px; text-transform: uppercase; letter-spacing: .06em; color: #0f172a; border-left: 4px solid #C8A96E; padding-left: 8px; margin: 18px 0 8px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; color: #334155; }
    .pill { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: bold; }
    .pill-sim { background: #dcfce7; color: #166534; }
    .pill-nao { background: #f1f5f9; color: #475569; }
    .pill-ni  { background: #fef3c7; color: #92400e; }
    .pill-ok  { background: #dcfce7; color: #166534; }
    .pill-nc  { background: #fee2e2; color: #991b1b; }
    .cols-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
    .box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #fff; }
    .muted { color: #64748b; }
    ul { margin: 4px 0 0 18px; padding: 0; }
    @media print { body { padding: 10px; } }
</style>
</head>
<body>
    <div class="header">
        <div>
            <div class="brand">Plus Mineral · SESMT / Segurança do Trabalho</div>
            <h1>Relatório Técnico de Auditoria — <?= aprdEscapar($tipoDoc) ?></h1>
            <div class="muted"><?= $tipoDoc === 'APRO' ? 'Análise Preliminar de Risco Operação' : 'Análise Preliminar de Risco Diário' ?></div>
        </div>
        <div class="score-box">
            Conformidade: <?= $score ?>%
        </div>
    </div>

    <div class="grid-meta">
        <?php if ($tipoDoc === 'APRO'): ?>
            <div class="meta-card"><small>Operação</small><strong><?= aprdEscapar(($analise['operacao'] ?? '') ?: 'Não informada') ?></strong></div>
            <div class="meta-card"><small>Data / Turno</small><strong><?= aprdEscapar($dataFmt) ?> · Turno <?= aprdEscapar(($analise['turno'] ?? '') ?: 'N/I') ?></strong></div>
            <div class="meta-card"><small>Condições Climáticas / DDS</small><strong><?= aprdEscapar(($analise['condicoes_climaticas'] ?? '') ?: 'N/I') ?> · DDS: <?= aprdEscapar(($analise['dds'] ?? '') ?: 'N/I') ?></strong></div>
        <?php else: ?>
            <div class="meta-card"><small>Empresa</small><strong><?= aprdEscapar($analise['empresa'] ?: 'Não informada') ?></strong></div>
            <div class="meta-card"><small>Data / Horário</small><strong><?= aprdEscapar($dataFmt) ?> · <?= aprdEscapar($analise['inicio'] ?: '--:--') ?> às <?= aprdEscapar($analise['termino'] ?: '--:--') ?></strong></div>
            <div class="meta-card"><small>Funcionários Declarados / Assinaturas</small><strong><?= (int)$analise['num_funcionarios'] ?> decl. / <?= (int)$analise['assinaturas_participantes'] ?> ass.</strong></div>
        <?php endif; ?>
        <div class="meta-card" style="grid-column: span 2;"><small><?= $tipoDoc === 'APRO' ? 'Mudanças / Descrição da Atividade' : 'Descrição do Serviço' ?></small><strong><?= aprdEscapar(($analise['servico'] ?? '') ?: ($analise['mudancas'] ?? 'Não informada')) ?></strong></div>
        <div class="meta-card"><small>Equipamento Utilizado</small><strong><?= aprdEscapar($equipTexto) ?></strong></div>
        <?php
        $aud = $analise['auditor'] ?? [];
        $audNome = trim((string)($aud['nome'] ?? ''));
        $audMat = trim((string)($aud['matricula'] ?? ''));
        $audFunc = trim((string)($aud['funcao'] ?? ''));
        $audResumo = $audNome !== ''
            ? $audNome . ($audMat !== '' ? " (Mat. {$audMat})" : '') . ($audFunc !== '' ? " · {$audFunc}" : '')
            : 'Não identificado';
        ?>
        <div class="meta-card" style="grid-column: span 3;"><small>Auditor Responsável pela Conferência</small><strong><?= aprdEscapar($audResumo) ?></strong></div>
    </div>

    <h2>Sistema de Pesos (EPI, Riscos, Tipos de Trabalho e Equipamentos)</h2>
    <div class="grid-meta">
        <div class="meta-card"><small>Peso EPIs</small><strong><?= number_format((float)$resumoPesos['peso_epis'], 1, ',', '.') ?> pts</strong></div>
        <div class="meta-card"><small>Peso Riscos</small><strong><?= number_format((float)$resumoPesos['peso_riscos'], 1, ',', '.') ?> pts</strong></div>
        <div class="meta-card"><small>Peso Tipos de Trabalho</small><strong><?= number_format((float)$resumoPesos['peso_tipos_trabalho'], 1, ',', '.') ?> pts</strong></div>
        <div class="meta-card"><small>Peso Equipamentos</small><strong><?= number_format((float)$resumoPesos['peso_equipamentos'], 1, ',', '.') ?> pts</strong></div>
        <div class="meta-card"><small>Peso Operacional Total</small><strong><?= number_format((float)$resumoPesos['peso_total_operacional'], 1, ',', '.') ?> pts</strong></div>
        <div class="meta-card"><small>Criticidade da Atividade</small><strong><?= aprdEscapar($resumoPesos['nivel_criticidade']) ?></strong></div>
    </div>

    <h2>Auditoria de Conformidade (Ponderada por Peso)</h2>
    <table>
        <thead>
            <tr>
                <th style="width:22%;">Critério</th>
                <th style="width:10%;">Peso</th>
                <th style="width:14%;">Status</th>
                <th>Verificação / Evidência</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($analise['itens_auditoria'])): ?>
                <?php foreach ($analise['itens_auditoria'] as $item): ?>
                    <tr>
                        <td><strong><?= (int)$item['criterio'] ?>. <?= aprdEscapar($item['categoria']) ?></strong></td>
                        <td><strong><?= number_format((float)($item['peso'] ?? 1.0), 1, ',', '.') ?></strong></td>
                        <td>
                            <span class="pill <?= !empty($item['conforme']) ? 'pill-ok' : 'pill-nc' ?>">
                                <?= !empty($item['conforme']) ? 'CONFORME' : 'NÃO CONFORME' ?>
                            </span>
                        </td>
                        <td>
                            <strong><?= aprdEscapar($item['verificacao']) ?></strong>
                            <?php if (!empty($item['evidencia'])): ?>
                                <div class="muted"><?= aprdEscapar($item['evidencia']) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" class="muted">Nenhum item de auditoria registrado.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>EPIs Obrigatórios</h2>
    <table>
        <thead>
            <tr>
                <th>EPI</th>
                <th style="width:15%;">Marcação</th>
                <th>EPI</th>
                <th style="width:15%;">Marcação</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $epis = $analise['epis'] ?? [];
            for ($i = 0; $i < count($epis); $i += 2):
                $e1 = $epis[$i];
                $e2 = $epis[$i + 1] ?? null;
                $fmtPill = static function (array $e): string {
                    $st = $e['status'] ?? 'NI';
                    if ($st === 'SIM') return '<span class="pill pill-sim">SIM</span>';
                    if ($st === 'NAO') return '<span class="pill pill-nao">NÃO</span>';
                    return '<span class="pill pill-ni">N/I</span>';
                };
            ?>
                <tr>
                    <td><?= aprdEscapar($e1['nome']) ?><?= !empty($e1['detalhe']) ? ' (' . aprdEscapar($e1['detalhe']) . ')' : '' ?></td>
                    <td><?= $fmtPill($e1) ?></td>
                    <td><?= $e2 ? aprdEscapar($e2['nome']) . (!empty($e2['detalhe']) ? ' (' . aprdEscapar($e2['detalhe']) . ')' : '') : '' ?></td>
                    <td><?= $e2 ? $fmtPill($e2) : '' ?></td>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <h2>Seções de Precauções Obrigatórias</h2>
    <div class="cols-2">
        <?php foreach (($analise['secoes'] ?? []) as $sec):
            $marcados = array_values(array_filter($sec['itens'] ?? [], static fn($i) => !empty($i['marcado'])));
        ?>
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <strong><?= aprdEscapar($sec['nome']) ?></strong>
                    <?php if (!empty($sec['marcado_na'])): ?>
                        <span class="pill pill-nao">N/A</span>
                    <?php elseif (count($marcados) > 0): ?>
                        <span class="pill pill-sim"><?= count($marcados) ?> item(ns)</span>
                    <?php else: ?>
                        <span class="pill pill-ni">Sem marcação</span>
                    <?php endif; ?>
                </div>
                <?php if ($marcados): ?>
                    <ul>
                        <?php foreach ($marcados as $m): ?>
                            <li><?= aprdEscapar($m['texto']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="muted"><?= !empty($sec['marcado_na']) ? 'Seção marcada como Não Aplicável (NA).' : 'Nenhum item assinalado.' ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <h2>Riscos Identificados (SIM) e Prevenções</h2>
    <table>
        <thead>
            <tr>
                <th style="width:28%;">Risco</th>
                <th style="width:10%;">Status</th>
                <th>Prevenções Assinaladas</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $riscosSim = array_values(array_filter($analise['riscos'] ?? [], static fn($r) => ($r['sim_nao'] ?? '') === 'SIM'));
            if ($riscosSim):
                foreach ($riscosSim as $r):
                    $prevs = array_values(array_filter($r['prevencoes'] ?? [], static fn($p) => !empty($p['marcado'])));
            ?>
                <tr>
                    <td><strong><?= aprdEscapar($r['risco']) ?></strong><?= !empty($r['detalhe']) ? ' (' . aprdEscapar($r['detalhe']) . ')' : '' ?></td>
                    <td><span class="pill pill-nc">SIM</span></td>
                    <td>
                        <?php if ($prevs): ?>
                            <ul><?php foreach ($prevs as $p): ?><li><?= aprdEscapar($p['texto']) ?></li><?php endforeach; ?></ul>
                        <?php elseif (empty($r['prevencoes'])): ?>
                            <span class="muted">Sem opções de prevenção impressas neste item do formulário.</span>
                        <?php else: ?>
                            <span style="color:#991b1b;font-weight:bold;">Nenhuma prevenção assinalada para este risco!</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="3" class="muted">Nenhum risco marcado como SIM.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>Funcionários Envolvidos na APRD</h2>
    <table>
        <thead>
            <tr>
                <th style="width:15%;">Matrícula</th>
                <th>Nome Completo</th>
                <th style="width:28%;">Função / Setor</th>
                <th style="width:15%;">Assinatura</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($analise['funcionarios_envolvidos'])): foreach ($analise['funcionarios_envolvidos'] as $func): ?>
                <tr>
                    <td><?= aprdEscapar($func['matricula'] ?: '—') ?></td>
                    <td><strong><?= aprdEscapar($func['nome'] ?: '—') ?></strong></td>
                    <td><?= aprdEscapar(trim(($func['funcao'] ?? '') . (!empty($func['setor']) ? ' · ' . $func['setor'] : '')) ?: '—') ?></td>
                    <td><span class="pill <?= !empty($func['assinado']) ? 'pill-ok' : 'pill-nc' ?>"><?= !empty($func['assinado']) ? 'Assinado' : 'Sem assinatura' ?></span></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="4" class="muted">Nenhum funcionário vinculado do cadastro.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>Participantes Adicionais e Liberação</h2>
    <div class="cols-2">
        <div class="box">
            <strong>Participantes (<?= count($analise['participantes'] ?? []) ?>)</strong>
            <table>
                <thead><tr><th>Nome</th><th>Função</th><th>Assinatura</th></tr></thead>
                <tbody>
                    <?php if (!empty($analise['participantes'])): foreach ($analise['participantes'] as $p): ?>
                        <tr>
                            <td><?= aprdEscapar($p['nome'] ?: '—') ?></td>
                            <td><?= aprdEscapar($p['funcao'] ?: '—') ?></td>
                            <td><span class="pill <?= !empty($p['assinado']) ? 'pill-ok' : 'pill-nc' ?>"><?= !empty($p['assinado']) ? 'Assinado' : 'Sem assinatura' ?></span></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" class="muted">Nenhum participante identificado.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="box">
            <strong>Liberação da Análise / Permissão de Trabalho</strong>
            <p style="margin:8px 0 4px;"><strong>Responsável:</strong> <?= aprdEscapar($analise['liberacao']['nome_responsavel'] ?: 'Não identificado') ?></p>
            <p style="margin:0 0 4px;"><strong>Setor / Função:</strong> <?= aprdEscapar($analise['liberacao']['setor_funcao'] ?: 'Não informado') ?></p>
            <p style="margin:0 0 8px;"><strong>Assinatura:</strong> <span class="pill <?= !empty($analise['liberacao']['assinado']) ? 'pill-ok' : 'pill-nc' ?>"><?= !empty($analise['liberacao']['assinado']) ? 'Assinado' : 'Sem assinatura' ?></span></p>
            <?php if (!empty($analise['observacoes_aprd'])): ?>
                <p style="margin:8px 0 0;"><strong>Observações da APRD:</strong> <?= nl2br(aprdEscapar($analise['observacoes_aprd'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($analise['observacoes_auditoria'])): ?>
                <p style="margin:8px 0 0;"><strong>Parecer da Auditoria:</strong> <?= nl2br(aprdEscapar($analise['observacoes_auditoria'])) ?></p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
    <?php
    return (string)ob_get_clean();
}
