<?php
/**
 * MrStock ERP — Central de Ajuda, Base de Conhecimento & FAQ Operacional
 * Versão 2.1.0 (Papelaria Real Edition)
 */
$pageTitle  = 'Central de Ajuda';
$activePage = 'ajuda';

require_once __DIR__ . '/inc/database.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/functions.php';

$userId   = (int)($_SESSION['user_id'] ?? 1);
$userRole = $_SESSION['user_perfil'] ?? $_SESSION['usuario_nivel'] ?? 'caixa';
$userName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Usuário';
$isAdmin  = is_admin();

// ══ CONTRATO DE DADOS ESTRUTURADOS DO BACKEND ═════════════════════════════════

// 1. Cards Bento de Acesso Rápido (Sem Badges Decorativos Poluídos)
$bentoCards = [
    [
        'categoria' => 'atalhos',
        'titulo'    => 'Atalhos do PDV',
        'subtitulo' => 'Guia F1 a F10 e Tecla ESC',
        'icone'     => 'fa-keyboard',
        'bg_icon'   => '#284936',
        'borda_top' => 'so-bento-card--primary',
        'preview'   => '<code>F2</code> Leitor | <code>F4</code> Pagar | <code>F9</code> Cancelar'
    ],
    [
        'categoria' => 'estoque',
        'titulo'    => 'Estoque & Etiquetas',
        'subtitulo' => '10 Famílias & Barcode 128',
        'icone'     => 'fa-boxes-stacked',
        'bg_icon'   => '#0284c7',
        'borda_top' => 'so-bento-card--info',
        'preview'   => 'Classificação por Famílias & Etiquetas Térmicas'
    ],
    [
        'categoria' => 'gestao',
        'titulo'    => 'Finanças & Curva ABC',
        'subtitulo' => 'DRE Gerencial e Lucro Real',
        'icone'     => 'fa-chart-line',
        'bg_icon'   => '#16a34a',
        'borda_top' => 'so-bento-card--success',
        'preview'   => 'Auditoria de CMV, Margem Bruta e Pareto'
    ],
    [
        'categoria' => 'suporte',
        'titulo'    => 'Suporte Técnico',
        'subtitulo' => 'Equipe Mr. Coding ETEC',
        'icone'     => 'fa-headset',
        'bg_icon'   => '#d97706',
        'borda_top' => 'so-bento-card--warning',
        'preview'   => 'WhatsApp Oficial & Contingência Local'
    ],
];

// 2. Chips de Filtro Rápido
$chipsCategorias = [
    ['id' => 'todos',    'label' => 'Todos',                     'icon' => 'fa-layer-group'],
    ['id' => 'pdv',      'label' => 'Frente de Caixa & PDV',     'icon' => 'fa-cash-register'],
    ['id' => 'vendas',   'label' => 'Vendas & NFC-e',             'icon' => 'fa-receipt'],
    ['id' => 'estoque',  'label' => 'Produtos & Estoque',         'icon' => 'fa-boxes-stacked'],
    ['id' => 'clientes', 'label' => 'Clientes',                  'icon' => 'fa-users'],
    ['id' => 'gestao',   'label' => 'Gestão & Relatórios (Admin)','icon' => 'fa-chart-pie'],
    ['id' => 'atalhos',  'label' => 'Atalhos & Teclado',          'icon' => 'fa-keyboard'],
    ['id' => 'suporte',  'label' => 'Suporte & FAQ',              'icon' => 'fa-headset'],
];

// 3. Mesa de Atalhos de Teclado do PDV (3 Colunas Limpas)
$atalhosPdv = [
    [
        'tecla'      => 'F1',
        'acao'       => 'Manual do Caixa / Ajuda Rápida',
        'descricao'  => 'Abre a janela flutuante com o resumo dos comandos operacionais sem interromper a venda em andamento.'
    ],
    [
        'tecla'      => 'F2',
        'acao'       => 'Focar Leitor de Código de Barras',
        'descricao'  => 'Direciona imediatamente o cursor para o campo de bipagem automática por leitor óptico ou busca textual.'
    ],
    [
        'tecla'      => 'F4',
        'acao'       => 'Finalizar Venda / Pagamento / NFC-e',
        'descricao'  => 'Abre o modal de recebimento com cálculo dinâmico de troco, seleção de pagamento e emissão do cupom fiscal.'
    ],
    [
        'tecla'      => 'F7',
        'acao'       => 'Aplicar Desconto no Total',
        'descricao'  => 'Concede abatimento em reais (R$) ou percentual no valor total do carrinho com recálculo instantâneo.'
    ],
    [
        'tecla'      => 'F8',
        'acao'       => 'Identificar Cliente / CPF na Nota',
        'descricao'  => 'Foca no campo de seleção de cliente cadastrado ou digitação de CPF/CNPJ para inclusão no documento fiscal.'
    ],
    [
        'tecla'      => 'F9',
        'acao'       => 'Cancelar Venda Atual',
        'descricao'  => 'Limpa todos os itens do carrinho atual e restabelece a frente de caixa para a próxima operação.'
    ],
    [
        'tecla'      => 'F10',
        'acao'       => 'Consultar Estoque Rápido',
        'descricao'  => 'Abre a consulta instantânea de preços de venda, estoque disponível e saldo físico por item.'
    ],
    [
        'tecla'      => 'ESC',
        'acao'       => 'Fechar Modais e Janelas',
        'descricao'  => 'Fecha qualquer janela suspensa ativa (pagamentos, atalhos, avisos de estoque) e devolve o foco ao leitor.'
    ],
];

// 4. Módulos Operacionais da Base de Conhecimento (Sem Badge de Perfil no Header)
$modulosAjuda = [
    [
        'id'        => 'M1',
        'categoria' => 'pdv',
        'keywords'  => 'pdv caixa frente venda cupom nfce troco desconto leitor bipar cartao dinheiro pix balcao f2 f4 f7 f8 f9 f10',
        'titulo'    => 'Módulo 1: Operando a Frente de Caixa (PDV)',
        'icone'     => 'fa-cash-register',
        'cor_icone' => 'text-success',
        'passos'    => [
            [
                'num'   => 1,
                'icone' => 'fa-barcode',
                'tit'   => 'Registro e Bipagem de Itens',
                'desc'  => 'Pressione <kbd class="so-kbd so-kbd-sm">F2</kbd> para focar no leitor. Bipe os produtos continuamente ou clique nos cards da grade de catálogo rápido por famílias funcionais.'
            ],
            [
                'num'   => 2,
                'icone' => 'fa-calculator',
                'tit'   => 'Ajuste de Quantidade & Desconto',
                'desc'  => 'Ajuste a quantidade diretamente nas teclas táteis <code>[-]</code> e <code>[+]</code> do cupom. Pressione <kbd class="so-kbd so-kbd-sm">F7</kbd> para aplicar desconto em reais com recálculo automático.'
            ],
            [
                'num'   => 3,
                'icone' => 'fa-user-tag',
                'tit'   => 'Identificação Fiscal do Cliente',
                'desc'  => 'Pressione <kbd class="so-kbd so-kbd-sm">F8</kbd> para selecionar um cliente já cadastrado na base ou informe o CPF/CNPJ no campo de identificação do consumidor para vinculação fiscal ao DANFE.'
            ],
            [
                'num'   => 4,
                'icone' => 'fa-receipt',
                'tit'   => 'Pagamento, Troco & Emissão NFC-e',
                'desc'  => 'Pressione <kbd class="so-kbd so-kbd-sm">F4</kbd>. Ao selecionar Dinheiro, use as cédulas rápidas (R$ 10 a 100) para cálculo imediato de troco e emita o cupom térmico com QR Code.'
            ],
        ],
        'dica'      => 'Dica de Balcão: O PDV opera 100% via teclado. O operador não precisa tirar a mão do teclado para fechar vendas e calcular trocos.',
        'dica_tipo' => 'so-callout-success'
    ],
    [
        'id'        => 'M2',
        'categoria' => 'vendas',
        'keywords'  => 'vendas historico consulta fiscal nfce cupom danfe reimpressao estorno devolucao cancelamento comprovante',
        'titulo'    => 'Módulo 2: Vendas, Consulta Fiscal NFC-e & Reimpressão',
        'icone'     => 'fa-receipt',
        'cor_icone' => 'text-primary',
        'passos'    => [
            [
                'num'   => 1,
                'icone' => 'fa-magnifying-glass',
                'tit'   => 'Consulta de Vendas no Histórico',
                'desc'  => 'Acesse <em>Operação de Vendas > Histórico</em>. Filtre por período, número do cupom fiscal, operador de caixa ou forma de pagamento utilizada.'
            ],
            [
                'num'   => 2,
                'icone' => 'fa-print',
                'tit'   => 'Reimpressão de Cupom Térmico',
                'desc'  => 'Localize a venda desejada e clique no botão de impressão rápida para gerar a 2ª via do comprovante fiscal em formato padronizado de 80mm.'
            ],
            [
                'num'   => 3,
                'icone' => 'fa-ban',
                'tit'   => 'Cancelamento e Estorno com Devolução',
                'desc'  => 'Ao estornar uma venda autorizada, o MrStock devolve automaticamente os produtos para o estoque físico e registra a operação no log de auditoria.'
            ],
            [
                'num'   => 4,
                'icone' => 'fa-file-invoice-dollar',
                'tit'   => 'Auditoria Fiscal e Chave de Acesso',
                'desc'  => 'Consulte a chave de 44 dígitos, protocolo de autorização e QR Code de validação na tela de <em>Consulta Fiscal NFC-e</em>.'
            ],
        ],
        'dica'      => 'Atenção Operacional: O cancelamento de cupons NFC-e deve observar o prazo regulamentar da SEFAZ para evitar pendências fiscais.',
        'dica_tipo' => 'so-callout-info'
    ],
    [
        'id'        => 'M3',
        'categoria' => 'estoque',
        'keywords'  => 'estoque produtos cadastro categoria familias lucro custo margem etiqueta barcode codigo barras avaria inventario perda saldo validade',
        'titulo'    => 'Módulo 3: Catálogo, Gestão de Estoque & Etiquetas Térmicas',
        'icone'     => 'fa-boxes-stacked',
        'cor_icone' => 'text-info',
        'passos'    => [
            [
                'num'   => 1,
                'icone' => 'fa-tags',
                'tit'   => '10 Famílias Funcionais da Papelaria',
                'desc'  => 'Produtos são organizados por famílias específicas (<em>Cadernos & Blocos, Canetas & Marcadores, Papéis & Folhas</em>, etc.), sem termos genéricos.'
            ],
            [
                'num'   => 2,
                'icone' => 'fa-percent',
                'tit'   => 'Formação de Preço e Margem de Lucro',
                'desc'  => 'O sistema calcula em tempo real a margem bruta estimada a partir do custo e preço de venda. Operadores de caixa nunca visualizam os valores de custo.'
            ],
            [
                'num'   => 3,
                'icone' => 'fa-barcode',
                'tit'   => 'Gerador de Etiquetas Code 128',
                'desc'  => 'No menu <em>Estoque > Gerador de Etiquetas</em>, gere folhas e rolos térmicos com código de barras vetorial de alta definição para gôndolas.'
            ],
            [
                'num'   => 4,
                'icone' => 'fa-arrow-right-arrow-left',
                'tit'   => 'Ajustes Manuais & Inventário',
                'desc'  => 'Para quebras, avarias, doações ou conferência de inventário, utilize <em>Movimentações</em> com justificativa obrigatória registrada no histórico.'
            ],
        ],
        'dica'      => 'Boas Práticas: Mantenha sempre preenchido o campo de "Estoque Mínimo" para ser alertado no Dashboard antes que ocorra ruptura na prateleira.',
        'dica_tipo' => 'so-callout-warning'
    ],
    [
        'id'        => 'M4',
        'categoria' => 'clientes',
        'keywords'  => 'clientes fornecedor cadastro compras ordem de compra entrada mercadoria whatsapp contato fornecedores viacep',
        'titulo'    => 'Módulo 4: Gestão e Cadastro de Clientes',
        'icone'     => 'fa-users',
        'cor_icone' => 'text-success',
        'passos'    => [
            [
                'num'   => 1,
                'icone' => 'fa-address-card',
                'tit'   => 'Cadastro Completo de Clientes',
                'desc'  => 'Cadastre clientes com CPF/CNPJ validado, e-mail e endereço preenchido automaticamente via CEP (ViaCEP API) para emissão fiscal ágil e fidelização.'
            ],
            [
                'num'   => 2,
                'icone' => 'fa-brands fa-whatsapp',
                'tit'   => 'Contato Direto via WhatsApp Oficial',
                'desc'  => 'Utilize o botão circular verde oficial <span class="btn-whatsapp d-inline-flex"><i class="fab fa-whatsapp"></i></span> para abrir conversas instantâneas.'
            ],
            [
                'num'   => 3,
                'icone' => 'fa-chart-simple',
                'tit'   => 'Histórico de Compras e Tíquete Médio',
                'desc'  => 'Consulte o total gasto, data da última visita e volume de compras de cada cliente cadastrado no balcão.'
            ],
            [
                'num'   => 4,
                'icone' => 'fa-user-pen',
                'tit'   => 'Edição Rápida & Inativação',
                'desc'  => 'Atualize números de contato ou inative cadastros mantendo o histórico de vendas integralmente preservado.'
            ],
        ],
        'dica'      => 'Padronização: Mantenha os números de WhatsApp com DDD e 9 dígitos para garantir a abertura correta do canal web.',
        'dica_tipo' => 'so-callout-success'
    ],
    [
        'id'        => 'M5',
        'categoria' => 'gestao',
        'keywords'  => 'compras fornecedores entrada nota fiscal reposicao custos estoque parceiros',
        'titulo'    => 'Módulo 5: Gestão de Fornecedores & Ordens de Compra',
        'icone'     => 'fa-truck-field',
        'cor_icone' => 'text-primary',
        'passos'    => [
            [
                'num'   => 1,
                'icone' => 'fa-handshake',
                'tit'   => 'Cadastro de Fornecedores',
                'desc'  => 'Cadastre grandes distribuidores e fabricantes da papelaria (Tilibra, Faber-Castell, Bic, Chamex) com CNPJ e contatos de representantes.'
            ],
            [
                'num'   => 2,
                'icone' => 'fa-cart-plus',
                'tit'   => 'Entrada de Compras e Reabastecimento',
                'desc'  => 'Lance pedidos em <em>Compras > Nova Compra</em>. O estoque físico é incrementado automaticamente e o custo médio é recalculado.'
            ],
            [
                'num'   => 3,
                'icone' => 'fa-money-bill-transfer',
                'tit'   => 'Controle de Status Financeiro (PAGA / PENDENTE)',
                'desc'  => 'Monitore compromissos a pagar com fornecedores e vincule comprovantes de pagamento.'
            ],
            [
                'num'   => 4,
                'icone' => 'fa-rotate-left',
                'tit'   => 'Estorno Automático de Compras',
                'desc'  => 'Ao cancelar uma ordem de compra, o MrStock estorna as unidades injetadas no estoque prevenindo distorções contábeis.'
            ],
        ],
        'dica'      => 'Gestão de Suprimentos: Sempre informe o número da Nota Fiscal do fornecedor para auditoria cruzada de notas.',
        'dica_tipo' => 'so-callout-info'
    ],
    [
        'id'        => 'M6',
        'categoria' => 'gestao',
        'keywords'  => 'financas relatorios dre curva abc cmv lucro faturamento receita analise bi pareto margem bruta excel pdf',
        'titulo'    => 'Módulo 6: Relatórios Financeiros, DRE & Curva ABC',
        'icone'     => 'fa-chart-pie',
        'cor_icone' => 'text-warning',
        'passos'    => [
            [
                'num'   => 1,
                'icone' => 'fa-arrow-trend-up',
                'tit'   => 'Curva ABC (Princípio de Pareto)',
                'desc'  => '<strong>Classe A (80% da receita):</strong> Produtos de alto giro que não podem faltar.<br><strong>Classe B (15%):</strong> Giro intermediário.<br><strong>Classe C (5%):</strong> Cauda longa.'
            ],
            [
                'num'   => 2,
                'icone' => 'fa-file-invoice',
                'tit'   => 'DRE Gerencial e Apuração do CMV',
                'desc'  => 'Consolida a Receita Bruta, desconta deduções e o <strong>CMV (Custo da Mercadoria Vendida)</strong>, entregando o <strong>Lucro Bruto Real</strong>.'
            ],
            [
                'num'   => 3,
                'icone' => 'fa-chart-simple',
                'tit'   => 'Auditoria de Lucratividade por Família',
                'desc'  => 'Analise quais famílias funcionais geram maior rentabilidade líquida para direcionar promoções e negociações com fornecedores.'
            ],
            [
                'num'   => 4,
                'icone' => 'fa-file-export',
                'tit'   => 'Exportação e Relatórios PDF/Excel',
                'desc'  => 'Gere relatórios consolidados em tela, baixe planilhas Excel formatadas ou emita PDFs de inventário e shelf-life em 1-clique.'
            ],
        ],
        'dica'      => 'Estratégia de Compras: Concentre o capital de giro nos produtos Classe A para otimizar o fluxo de caixa da papelaria.',
        'dica_tipo' => 'so-callout-warning'
    ],
    [
        'id'        => 'M7',
        'categoria' => 'gestao',
        'keywords'  => 'contingencia problema erro leitor internet impressora travada bobina reimprimir backup sql seguranca rbac perfis versao patch',
        'titulo'    => 'Módulo 7: Resolução de Problemas, Segurança & Contingência',
        'icone'     => 'fa-shield-halved',
        'cor_icone' => 'text-danger',
        'passos'    => [
            [
                'num'   => 1,
                'icone' => 'fa-wifi',
                'tit'   => 'Operação sem Internet (Modo Local)',
                'desc'  => 'A operação local (XAMPP) permite que o PDV e os caixas continuem emitindo vendas normalmente mesmo se a internet oscilar.'
            ],
            [
                'num'   => 2,
                'icone' => 'fa-barcode',
                'tit'   => 'Falha no Leitor de Código de Barras',
                'desc'  => 'Pressione <kbd class="so-kbd so-kbd-sm">F2</kbd> e digite parte do nome do item ou selecione diretamente na grade visual de produtos.'
            ],
            [
                'num'   => 3,
                'icone' => 'fa-print',
                'tit'   => 'Travamento de Impressora / Bobina',
                'desc'  => 'Após trocar a bobina, acesse <em>Histórico de Vendas</em> e clique em reimprimir sem necessidade de recriar o cupom.'
            ],
            [
                'num'   => 4,
                'icone' => 'fa-database',
                'tit'   => 'Rotina de Backup Preventivo SQL',
                'desc'  => 'Acesse <em>Configurações > Sistema & Backup</em> e clique em <strong>Baixar Backup SQL</strong> para salvar todas as 14 tabelas do banco.'
            ],
        ],
        'dica'      => 'Recomendação de Segurança: Execute o download do arquivo de backup SQL ao final de cada expediente comercial.',
        'dica_tipo' => 'so-callout-danger'
    ],
];

// 5. Perguntas Frequentes (FAQ Operacional)
$faqItems = [
    [
        'id'        => 'F1',
        'categoria' => 'vendas',
        'keywords'  => 'faq nfce nfc-e fiscal sefaz cupom qr code chave 44 digitos tributos lei 12741 impostos etec termico 80mm 58mm simulacao academica',
        'pergunta'  => 'Como funciona a simulação acadêmica de NFC-e com QR Code no PDV?',
        'resposta'  => 'A emissão de NFC-e no MrStock ERP é uma simulação fiscal completa desenvolvida para fins acadêmicos na ETEC Fernando Prestes. O sistema gera a chave de acesso padrão nacional de 44 dígitos, protocolo de autorização e QR Code vetorial escaneável para conferência do cupom fiscal em conformidade com o Manual de Padrões Técnicos da SEFAZ/SP. Inclui o cálculo discriminado de tributos incidentes conforme a Lei Federal 12.741/2012 (De Olho no Imposto) e renderiza cupons térmicos de 80mm e 58mm sem transmissão aos servidores fazendários de produção.'
    ],
    [
        'id'        => 'F2',
        'categoria' => 'suporte',
        'keywords'  => 'faq internet queda offline contingencia funcionamento local xampp rede conexao estabilidade balcao',
        'pergunta'  => 'Como o sistema opera em caso de instabilidade de internet (Modo Offline / Local)?',
        'resposta'  => 'O MrStock ERP funciona tanto na nuvem quanto instalado localmente no computador da loja. Caso ocorra queda na conexão de internet, o caixa (PDV) e as consultas de produtos continuam funcionando normalmente no servidor local XAMPP sem perda de dados.'
    ],
    [
        'id'        => 'F3',
        'categoria' => 'vendas',
        'keywords'  => 'faq estorno cancelamento devolucao estoque retorno auditoria historico vendas operador',
        'pergunta'  => 'Qual o procedimento para estorno de venda e devolução ao estoque?',
        'resposta'  => 'Para realizar o cancelamento ou estorno de uma venda concluída, o operador acessa o menu <em>Operação de Vendas > Histórico</em>, localiza o registro da venda e aciona a opção de estorno. O sistema devolve automaticamente as unidades físicas dos itens ao estoque e registra a operação no histórico de atividades do sistema com data, hora, motivo e o usuário responsável.'
    ],
    [
        'id'        => 'F4',
        'categoria' => 'estoque',
        'keywords'  => 'faq familias funcionais categorias genericas papelaria curva abc pareto gestao organizacao sortimento cadernos canetas',
        'pergunta'  => 'Por que os produtos são organizados em 10 Famílias Funcionais em vez de categorias genéricas?',
        'resposta'  => 'Papelarias possuem uma grande variedade de produtos com características bem distintas (materiais escolares, papéis, tintas e colas). Dividir em 10 famílias específicas facilita a organização física das prateleiras, o controle de produtos com validade e o acompanhamento das vendas.'
    ],
    [
        'id'        => 'F5',
        'categoria' => 'gestao',
        'keywords'  => 'faq senha redefinicao operadores caixa administradores rbac perfis seguranca bcrypt configuracoes',
        'pergunta'  => 'Como solicitar redefinição de senha ou gerenciar operadores de caixa?',
        'resposta'  => 'O gerenciamento de acessos e credenciais é centralizado no módulo <em>Configurações > Operadores</em>, sendo restrito exclusivamente a usuários com perfil de Administrador (RBAC). O administrador pode cadastrar operadores, conceder permissões limitadas (Administrador vs. Operador de Caixa) e redefinir credenciais com criptografia segura de senhas (BCrypt), assegurando as diretrizes de segurança da LGPD.'
    ],
];

// 6. Equipe Técnica & Suporte Acadêmico
$equipeSuporte = [
    ['nome' => 'Douglas',          'funcao' => 'Desenvolvimento e Programação'],
    ['nome' => 'Nikolas',          'funcao' => 'Banco de Dados e Modelagem DER'],
    ['nome' => 'Cesar',            'funcao' => 'Levantamento de Requisitos e Negócio'],
    ['nome' => 'Enzo',             'funcao' => 'Documentação e Casos de Uso'],
    ['nome' => 'Eduardo Sugahara', 'funcao' => 'Demonstração e Navegação do Sistema'],
];

if (($_GET['formato'] ?? '') === 'pdf') {
    require_once __DIR__ . '/inc/relatorio_pdf.php';
    $texto = static fn (string $html): string => html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $pdf = new RelatorioPdf('Guia de operação', 'Atalhos do caixa, procedimentos e perguntas frequentes.', rodape: 'Central de Ajuda');
    $pdf->tabela('Atalhos do caixa', [['Tecla', 17, 'L'], ['Ação', 55, 'L'], ['Descrição', 110, 'L']],
        array_map(static fn ($atalho) => [$atalho['tecla'], $atalho['acao'], $atalho['descricao']], $atalhosPdv)
    );
    foreach ($modulosAjuda as $modulo) {
        $linhas = array_map(static fn ($passo) => [
            $passo['num'] . '. ' . $passo['tit'], $texto($passo['desc']),
        ], $modulo['passos']);
        $linhas[] = ['Dica', $texto($modulo['dica'])];
        $pdf->tabela($modulo['titulo'], [['Etapa', 60, 'L'], ['Como fazer', 122, 'L']], $linhas);
    }
    $pdf->tabela('Perguntas frequentes', [['Pergunta', 65, 'L'], ['Resposta', 117, 'L']],
        array_map(static fn ($faq) => [$faq['pergunta'], $texto($faq['resposta'])], $faqItems)
    );
    $pdf->enviar('mrstock-guia-operacao.pdf');
}

require_once __DIR__ . '/inc/header.php';
?>

<!-- ══ ESTILOS ESPECÍFICOS DA CENTRAL DE AJUDA & TECLADO TÁTIL ═════════════════ -->
<style>
/* KBD Corporativo Tátil */
.so-kbd {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    height: 30px;
    padding: 0 0.55rem;
    font-family: 'Consolas', 'Courier New', monospace;
    font-size: 0.85rem;
    font-weight: 700;
    color: #1e293b;
    background-color: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    box-shadow: 0 2px 0 #94a3b8;
    vertical-align: middle;
    user-select: none;
    letter-spacing: 0.5px;
    line-height: 1;
}
.so-kbd-sm {
    min-width: 26px;
    height: 22px;
    padding: 0 0.35rem;
    font-size: 0.75rem;
    box-shadow: 0 1.5px 0 #94a3b8;
}

/* Chips de Filtro Rápido */
.so-filter-chip {
    border-radius: 999px;
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.45rem 1rem;
    cursor: pointer;
    transition: all 0.2s ease-in-out;
    border: 1px solid #cbd5e1;
    background-color: #ffffff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    user-select: none;
    text-decoration: none;
}
.so-filter-chip:hover {
    background-color: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}
.so-filter-chip.active {
    background-color: var(--mr-bg-primary, #284936) !important;
    border-color: var(--mr-bg-primary, #284936) !important;
    color: #ffffff !important;
    box-shadow: 0 2px 6px rgba(40, 73, 54, 0.25);
}

/* Bento Hero e Transições */
.so-bento-hero {
    background: linear-gradient(135deg, rgba(40, 73, 54, 0.08) 0%, rgba(106, 228, 155, 0.14) 100%);
    border-bottom: 1px solid #cbd5e1;
}
.so-bento-item {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.so-bento-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
}

/* Callouts e Caixas de Alerta */
.so-callout-info    { border-left: 4px solid #0284c7 !important; background-color: #f0f9ff; }
.so-callout-success { border-left: 4px solid #16a34a !important; background-color: #f0fdf4; }
.so-callout-warning { border-left: 4px solid #d97706 !important; background-color: #fffbeb; }
.so-callout-danger  { border-left: 4px solid #dc2626 !important; background-color: #fef2f2; }

</style>

<div class="content-header d-flex justify-content-between align-items-start mb-3 gap-3">
    <div>
        <h2 class="fw-bold text-dark m-0"><i class="fas fa-circle-question text-primary me-2"></i>Central de Ajuda</h2>
        <p class="text-muted m-0 small">Consulte o manual de uso, atalhos do teclado e dúvidas frequentes.</p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-shrink-0 no-print">
        <a href="<?= BASE_URL ?>/docs/MRSTOCK_MANUAL_DO_USUARIO_v2.2.0_FINAL.pdf" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary text-white fw-semibold shadow-sm px-3 py-1">
            <i class="fa-solid fa-book-open me-1"></i> Manual em PDF
        </a>
        <a href="?formato=pdf" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-secondary text-white fw-semibold shadow-sm px-3 py-1">
            <i class="fas fa-file-pdf me-1" aria-hidden="true"></i> Guia em PDF
        </a>
    </div>
</div>

<div class="content-body">

    <!-- ══ BARRA DE BUSCA HERO SEARCH-FIRST (LIMPA SEM BADGE SPAM) ═══════════════ -->
    <div class="so-card mb-4 border overflow-hidden so-search-hero">
        <div class="p-4 text-center so-bento-hero">
            <h3 class="fw-bold text-dark mb-2">Como podemos te ajudar hoje?</h3>
            <p class="text-muted mb-3" style="font-size: 0.95rem;">Digite uma palavra-chave para filtrar instantaneamente atalhos, módulos operacionais e perguntas frequentes.</p>
            
            <div class="so-search-box mx-auto position-relative" style="max-width: 620px;">
                <label for="ajudaSearchInput" class="visually-hidden">Buscar na Central de Ajuda</label>
                <i class="fas fa-search search-icon fs-6 text-primary"></i>
                <input type="text" id="ajudaSearchInput" class="form-control form-control-lg shadow-sm bg-white" 
                       placeholder="Ex: atalhos, troco, desconto, nfc-e, etiqueta, estoque, cancelamento, dre..." 
                       oninput="filtrarAjuda(this.value)" autocomplete="off">
            </div>
            
            <div class="mt-3 d-flex justify-content-center align-items-center gap-2 text-muted small" id="searchFeedbackContainer">
                <span id="searchFeedbackLabel">Consulte mais de 20 tópicos operacionais da Papelaria Real</span>
                <span class="badge bg-primary text-white tabular-nums px-2 py-1" id="searchCountBadge">20 tópicos</span>
            </div>
        </div>
    </div>

    <!-- ══ CHIPS DE FILTRO RÁPIDO POR CATEGORIA ═════════════════════════════════ -->
    <div class="so-chips-bar mb-4 no-print">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="text-muted small fw-semibold me-1"><i class="fas fa-filter text-primary me-1"></i>Filtrar por:</span>
            <?php foreach ($chipsCategorias as $chip): ?>
                <button type="button" 
                        class="so-filter-chip <?= $chip['id'] === 'todos' ? 'active' : '' ?>" 
                        data-category-filter="<?= htmlspecialchars($chip['id']) ?>" 
                        onclick="filtrarPorCategoria('<?= htmlspecialchars($chip['id']) ?>', this)">
                    <i class="fas <?= htmlspecialchars($chip['icon']) ?>"></i>
                    <span><?= htmlspecialchars($chip['label']) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ══ CARDS BENTO DE ACESSO RÁPIDO (LIMPOS SEM BADGES DECORATIVOS) ══════════ -->
    <div class="row g-3 mb-4" id="bentoCardsGrid">
        <?php foreach ($bentoCards as $card): ?>
            <div class="col-md-6 col-xl-3 ajuda-bento-card" data-categoria="<?= htmlspecialchars($card['categoria']) ?>">
                <div class="so-card <?= htmlspecialchars($card['borda_top']) ?> so-bento-item h-100 p-3 border">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0"
                             style="width: 44px; height: 44px; background: <?= htmlspecialchars($card['bg_icon']) ?>; font-size: 1.15rem;">
                            <i class="fas <?= htmlspecialchars($card['icone']) ?>"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0"><?= htmlspecialchars($card['titulo']) ?></h6>
                            <small class="text-muted"><?= htmlspecialchars($card['subtitulo']) ?></small>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top small text-muted">
                        <?= $card['preview'] ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ══ SEÇÃO 1: MESA DE ATALHOS DE TECLADO DO PDV (3 COLUNAS LIMPAS) ═════════ -->
    <div class="so-card mb-4 border ajuda-section" id="atalhos" data-categoria="atalhos" data-keywords="atalho teclado f1 f2 f4 f7 f8 f9 f10 esc pdv caixa tecla operacao comando balcao leitor cupom">
        <div class="so-card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="so-card-title text-white m-0">
                <i class="fas fa-keyboard text-success me-2"></i>Atalhos Rápidos de Teclado (Frente de Caixa)
            </h5>
        </div>
        <div class="so-card-body p-4">
            <p class="text-muted small mb-3">
                Comandos de teclado para agilizar o atendimento no balcão sem necessidade de usar o mouse:
            </p>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light text-secondary small">
                        <tr>
                            <th width="15%" class="text-center" scope="col">Tecla de Atalho</th>
                            <th width="35%" scope="col">Ação Operacional</th>
                            <th width="50%" scope="col">Descrição do Fluxo no Caixa</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php foreach ($atalhosPdv as $at): ?>
                            <tr>
                                <td class="text-center">
                                    <kbd class="so-kbd"><?= htmlspecialchars($at['tecla']) ?></kbd>
                                </td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($at['acao']) ?></strong>
                                </td>
                                <td class="text-muted">
                                    <?= htmlspecialchars($at['descricao']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ══ SEÇÃO 2: MANUAIS OPERACIONAIS PASSO A PASSO (ACCORDION LIMPO SEM BADGE SPAM) ════════════ -->
    <div class="so-card mb-4 border ajuda-section" data-categoria="pdv vendas estoque clientes gestao" data-keywords="manuais modais modulos passo a passo estoque nfc-e compras dre curva abc contingencia">
        <div class="so-card-header d-flex justify-content-between align-items-center">
            <h5 class="so-card-title m-0">
                <i class="fas fa-book-open text-primary me-2"></i>Manuais Operacionais Passo a Passo
            </h5>
            <span class="badge bg-primary text-white tabular-nums" id="modulosCountBadge"><?= count($modulosAjuda) ?> Módulos</span>
        </div>
        <div class="so-card-body p-0">
            <div class="accordion accordion-flush" id="accordionManuais">
                <?php foreach ($modulosAjuda as $index => $mod): ?>
                    <div class="accordion-item ajuda-item" 
                         data-categoria="<?= htmlspecialchars($mod['categoria']) ?>" 
                         data-keywords="<?= htmlspecialchars($mod['keywords']) ?>">
                        <h2 class="accordion-header" id="heading<?= htmlspecialchars($mod['id']) ?>">
                            <button class="accordion-button collapsed fw-bold text-dark" 
                                    type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#collapse<?= htmlspecialchars($mod['id']) ?>" 
                                    aria-expanded="false" 
                                    aria-controls="collapse<?= htmlspecialchars($mod['id']) ?>">
                                <i class="fas <?= htmlspecialchars($mod['icone']) ?> <?= htmlspecialchars($mod['cor_icone']) ?> me-2"></i>
                                <span><?= htmlspecialchars($mod['titulo']) ?></span>
                            </button>
                        </h2>
                        <div id="collapse<?= htmlspecialchars($mod['id']) ?>" 
                             class="accordion-collapse collapse" 
                             aria-labelledby="heading<?= htmlspecialchars($mod['id']) ?>" 
                             data-bs-parent="#accordionManuais">
                            <div class="accordion-body p-4">
                                <div class="row g-3 mb-3">
                                    <?php foreach ($mod['passos'] as $passo): ?>
                                        <div class="col-md-6 col-12">
                                            <div class="border rounded p-3 h-100 bg-light">
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <span class="badge bg-primary text-white rounded-pill tabular-nums">Passo <?= htmlspecialchars((string)$passo['num']) ?></span>
                                                    <h6 class="fw-bold text-dark m-0">
                                                        <i class="fas <?= htmlspecialchars($passo['icone']) ?> text-primary me-1"></i>
                                                        <?= htmlspecialchars($passo['tit']) ?>
                                                    </h6>
                                                </div>
                                                <p class="text-muted small m-0">
                                                    <?= $passo['desc'] ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="alert <?= htmlspecialchars($mod['dica_tipo']) ?> border shadow-sm m-0 p-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-lightbulb text-warning fs-5"></i>
                                        <span class="small text-dark fw-semibold"><?= htmlspecialchars($mod['dica']) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ══ SEÇÃO 3: PERGUNTAS FREQUENTES (FAQ OPERACIONAL) ══════════════════════ -->
    <div class="so-card mb-4 border ajuda-section" data-categoria="suporte gestao pdv estoque vendas" data-keywords="faq perguntas frequentes duvidas respostas nfce nfc-e qr code fiscal offline internet local estorno cancelamento devolucao estoque familias rbac senha operadores">
        <div class="so-card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="so-card-title text-dark m-0">
                <i class="fas fa-circle-question text-primary me-2"></i>Perguntas Frequentes (FAQ Operacional)
            </h5>
            <span class="badge bg-secondary text-white tabular-nums"><?= count($faqItems) ?> Perguntas</span>
        </div>
        <div class="so-card-body p-0">
            <div class="accordion accordion-flush" id="accordionFaq">
                <?php foreach ($faqItems as $index => $faq): ?>
                    <div class="accordion-item ajuda-item" 
                         data-categoria="<?= htmlspecialchars($faq['categoria']) ?>" 
                         data-keywords="<?= htmlspecialchars($faq['keywords']) ?>">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark" 
                                    type="button" 
                                    id="headingFaq<?= $faq['id'] ?>"
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#collapseFaq<?= $faq['id'] ?>" 
                                    aria-expanded="false"
                                    aria-controls="collapseFaq<?= $faq['id'] ?>">
                                <i class="fas fa-circle-question text-muted me-2"></i>
                                <?= htmlspecialchars($faq['pergunta']) ?>
                            </button>
                        </h2>
                        <div id="collapseFaq<?= $faq['id'] ?>" 
                             class="accordion-collapse collapse" 
                             aria-labelledby="headingFaq<?= $faq['id'] ?>"
                             data-bs-parent="#accordionFaq">
                            <div class="accordion-body p-4 bg-light">
                                <p class="mb-0 text-muted lh-base">
                                    <?= $faq['resposta'] ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ══ SEÇÃO 4: CONTATO, SUPORTE & EQUIPE MR. CODING ═══════════════════════ -->
    <div class="so-card border ajuda-section" data-categoria="suporte" data-keywords="suporte equipe mr coding etec douglas nikolas cesar enzo sugahara whatsapp contato tcc">
        <div class="so-card-header bg-primary text-white">
            <h5 class="so-card-title text-white m-0">
                <i class="fas fa-headset me-2"></i>Equipe Técnica & Suporte Acadêmico (Mr. Coding)
            </h5>
        </div>
        <div class="so-card-body p-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7 col-12">
                    <h6 class="fw-bold text-dark mb-2">Projeto de Conclusão de Curso (TCC) | ETEC Fernando Prestes (Sorocaba/SP)</h6>
                    <p class="text-muted small mb-3">
                        O <strong>MrStock ERP</strong> foi desenvolvido pelos estudantes da equipe Mr. Coding no curso técnico da ETEC Fernando Prestes:
                    </p>
                    <div class="row g-2 small">
                        <?php foreach ($equipeSuporte as $membro): ?>
                            <div class="col-md-6 col-12">
                                <span class="fw-bold text-dark">• <?= htmlspecialchars($membro['nome']) ?>:</span> 
                                <span class="text-muted"><?= htmlspecialchars($membro['funcao']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-lg-5 col-12 text-lg-end">
                    <div class="border rounded p-3 bg-light text-center">
                        <span class="text-muted small d-block mb-1">Canal de Atendimento Oficial</span>
                        <div class="d-flex align-items-center justify-content-center gap-2 mb-3">
                            <i class="fas fa-phone text-muted small"></i>
                            <strong class="text-dark tabular-nums">(15) 99644-1796</strong>
                            <a href="https://wa.me/5515996441796?text=Ola%20equipe%20MrStock%2C%20preciso%20de%20suporte%20no%20ERP" 
                               target="_blank" 
                               rel="noopener noreferrer" 
                               class="btn-whatsapp" 
                               title="Conversar via WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                        </div>
                        <a href="https://wa.me/5515996441796?text=Ola%20equipe%20MrStock%2C%20preciso%20de%20suporte%20no%20ERP" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           class="btn btn-success fw-bold px-4 shadow-sm w-100 text-white">
                            <i class="fab fa-whatsapp me-1"></i> Abrir Conversa no WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ══ SCRIPT DE FILTRAGEM DINÂMICA SEARCH-FIRST & CHIPS ═══════════════════════ -->
<script>
let categoriaAtiva = 'todos';

function escapeHTML(str) {
    return (str || '').replace(/[&<>'"]/g, tag => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        "'": '&#39;',
        '"': '&quot;'
    }[tag] || tag));
}

function filtrarPorCategoria(categoria, chipElement) {
    categoriaAtiva = categoria;
    
    // Atualiza estado visual dos chips
    document.querySelectorAll('.so-filter-chip').forEach(el => el.classList.remove('active'));
    if (chipElement) {
        chipElement.classList.add('active');
    }

    // Executa filtragem combinada com o input atual
    const termo = document.getElementById('ajudaSearchInput').value;
    filtrarAjuda(termo);
}

function filtrarAjuda(termo) {
    termo = (termo || '').toLowerCase().trim();
    const itens = document.querySelectorAll('.ajuda-item, .ajuda-section, .ajuda-bento-card');
    const feedbackLabel = document.getElementById('searchFeedbackLabel');
    const countBadge = document.getElementById('searchCountBadge');
    let visiveis = 0;

    itens.forEach(el => {
        const catEl = el.getAttribute('data-categoria') || '';
        const keywords = (el.getAttribute('data-keywords') || '') + ' ' + el.innerText.toLowerCase();

        // Checagem de Categoria
        const matchCategoria = (categoriaAtiva === 'todos') || catEl.includes(categoriaAtiva);

        // Checagem de Termo Textual
        const matchTermo = !termo || keywords.includes(termo);

        if (matchCategoria && matchTermo) {
            el.style.display = '';
            visiveis++;

            // Se for accordion e houver busca textual ativa, expande automaticamente
            if (termo && el.classList.contains('ajuda-item')) {
                const collapseEl = el.querySelector('.accordion-collapse');
                if (collapseEl && !collapseEl.classList.contains('show')) {
                    const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
                    bsCollapse.show();
                }
            }
        } else {
            el.style.display = 'none';
        }
    });

    // Atualização de Feedback e Contadores
    if (countBadge) {
        countBadge.textContent = visiveis + (visiveis === 1 ? ' resultado' : ' resultados');
    }

    if (feedbackLabel) {
        if (termo || categoriaAtiva !== 'todos') {
            feedbackLabel.innerHTML = `Exibindo <strong>${visiveis}</strong> tópicos encontrados${termo ? ` para "<em>${escapeHTML(termo)}</em>"` : ''}.`;
        } else {
            feedbackLabel.textContent = 'Consulte mais de 20 tópicos operacionais da Papelaria Real';
        }
    }
}
</script>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
