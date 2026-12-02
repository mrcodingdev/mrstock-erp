<?php
/**
 * MrStock ERP - Consulta e exportação do comprovante de venda simulado.
 */
require_once __DIR__ . '/../inc/database.php';
require_once __DIR__ . '/../inc/auth.php';

// Sem titularidade persistida, o caixa tem acesso apenas aos cupons do dia.
$podeConsultarHistorico = is_admin();
$voltarUrl = BASE_URL . ($podeConsultarHistorico ? '/vendas/historico.php' : '/vendas/pdv.php');

$venda_id = $_GET['venda_id'] ?? $_GET['id'] ?? null;
if (!$venda_id || !is_numeric($venda_id)) {
    if (!$podeConsultarHistorico) {
        http_response_code(404);
        exit('Cupom não encontrado.');
    }
    header("Location: " . $voltarUrl . "?erro=cupom_invalido");
    exit;
}

$sqlVenda = 'SELECT v.*, c.nome AS cliente_nome, c.cpf_cnpj AS cliente_documento
             FROM vendas v LEFT JOIN clientes c ON v.cliente_id = c.id
             WHERE v.id = ?';
if (!$podeConsultarHistorico) {
    $sqlVenda .= ' AND v.data_venda >= CURRENT_DATE AND v.data_venda < CURRENT_DATE + INTERVAL 1 DAY';
}
$stmtVenda = $pdo->prepare($sqlVenda);
$stmtVenda->execute([$venda_id]);
$venda = $stmtVenda->fetch();

if (!$venda) {
    if (!$podeConsultarHistorico) {
        http_response_code(404);
        exit('Cupom não encontrado.');
    }
    header("Location: " . $voltarUrl . "?erro=venda_nao_encontrada");
    exit;
}

$stmtItens = $pdo->prepare("SELECT vi.*, p.nome, p.codigo_de_barra FROM vendas_itens vi JOIN produtos p ON vi.produto_id = p.id WHERE vi.venda_id = ?");
$stmtItens->execute([$venda_id]);
$itens = $stmtItens->fetchAll();

// Carrega parâmetros da loja dinamicamente da tabela configuracoes
$stmtConfig = $pdo->query("SELECT chave, valor FROM configuracoes WHERE chave IN ('pdv_impressora', 'empresa_nome')");
$configMap = $stmtConfig->fetchAll(PDO::FETCH_KEY_PAIR);

$nomeLoja = trim((string)($configMap['empresa_nome'] ?? '')) ?: 'MrStock ERP';
$formatoImpressora = $configMap['pdv_impressora'] ?? '80mm';
$bobinaConfigurada = in_array($formatoImpressora, ['58mm', '80mm'], true);
$reais = static fn ($valor): string => 'R$ ' . number_format((float)$valor, 2, ',', '.');
$numeroVenda = (int)$venda['id'];
$dataVenda = date('d/m/Y H:i', strtotime($venda['data_venda']));
$cliente = $venda['cliente_nome'] ?: 'Não identificado';
$unidades = (int)array_sum(array_column($itens, 'quantidade'));
$docMascarado = '';
$documento = (string)($venda['cliente_documento'] ?? '');
if ($documento !== '') {
    $digitos = preg_replace('/\D/', '', $documento);
    $docMascarado = match (strlen($digitos)) {
        11 => substr($digitos, 0, 3) . '.***.***-' . substr($digitos, -2),
        14 => substr($digitos, 0, 2) . '.***.***/****-' . substr($digitos, -2),
        default => $podeConsultarHistorico ? $documento : '***',
    };
}

if (($_GET['formato'] ?? '') === 'pdf') {
    require_once __DIR__ . '/../inc/relatorio_pdf.php';
    $bobina = ($_GET['papel'] ?? '') === 'termico' && $bobinaConfigurada
        ? (int)$formatoImpressora : null;
    $pdf = new RelatorioPdf(
        'Cupom de venda #' . $numeroVenda,
        ($nomeLoja === 'MrStock ERP' ? '' : $nomeLoja . "\n")
            . 'Simulação acadêmica' . "\n" . 'Sem valor fiscal' . "\n" . 'Venda em ' . $dataVenda,
        $bobina,
        'Sem valor fiscal'
    );
    if ($bobina === null) {
        $pdf->resumo([
            'Total pago' => $reais($venda['total']),
            'Unidades' => (string)$unidades,
        ]);
    }
    $largura = $bobina === null ? 182 : $bobina - 8;
    $pdf->tabela('', [['Campo', $bobina === null ? 50 : 24, 'L'], ['Informação', $bobina === null ? 132 : $largura - 24, 'L']], [
        ['Consumidor', $cliente],
        ['Pagamento', $venda['forma_pagamento']],
    ]);
    $colunas = $bobina === null
        ? [['Produto', 92, 'L'], ['Qtd.', 18, 'R'], ['Preço un. (R$)', 34, 'R'], ['Subtotal (R$)', 38, 'R']]
        : [['Produto', $largura - 25, 'L'], ['Qtd.', 7, 'R'], ['R$', 18, 'R']];
    $linhas = array_map(static function ($item) use ($bobina, $reais): array {
        $quantidade = (int)$item['quantidade'];
        $preco = (float)$item['preco_unitario'];
        return $bobina === null
            ? [$item['nome'], $quantidade, $reais($preco), $reais($quantidade * $preco)]
            : [$item['nome'], $quantidade, number_format($quantidade * $preco, 2, ',', '.')];
    }, $itens);
    $pdf->tabela('Itens da venda', $colunas, $linhas);
    if ($bobina !== null) {
        $pdf->totalTermico($reais($venda['total']));
    }
    $pdf->enviar('mrstock-cupom-' . $numeroVenda . '.pdf');
}

$esc = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$pdfUrl = '?venda_id=' . $numeroVenda . '&formato=pdf';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cupom de venda #<?= $numeroVenda ?> | MrStock ERP</title>
    <link rel="icon" href="<?= BASE_URL ?>/assets/img/mr_stock_logo_branca.ico" type="image/x-icon">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/cupom.css?v=3">
</head>
<body>
    <div class="cupom-layout">
        <nav class="cupom-acoes" aria-label="Ações do cupom">
            <a class="cupom-voltar" href="<?= $esc($voltarUrl) ?>">Voltar</a>
            <div class="cupom-exportar">
                <?php if ($bobinaConfigurada): ?>
                    <a class="cupom-botao cupom-botao-secundario" href="<?= $esc($pdfUrl . '&papel=termico') ?>" target="_blank" rel="noopener noreferrer">
                        PDF térmico (<?= $esc($formatoImpressora) ?>)
                    </a>
                <?php endif; ?>
                <a class="cupom-botao" href="<?= $esc($pdfUrl) ?>" target="_blank" rel="noopener noreferrer">Abrir PDF A4</a>
            </div>
        </nav>

        <main class="cupom">
            <header class="cupom-cabecalho">
                <strong class="cupom-marca"><?= $esc($nomeLoja) ?></strong>
                <h1>Cupom de venda #<?= str_pad((string)$numeroVenda, 6, '0', STR_PAD_LEFT) ?></h1>
                <p class="cupom-data"><?= $esc($dataVenda) ?></p>
                <p class="cupom-simulacao">Simulação acadêmica · Sem valor fiscal</p>
            </header>

            <section aria-labelledby="itens-titulo">
                <h2 id="itens-titulo">Itens da venda</h2>
                <table class="cupom-itens" aria-labelledby="itens-titulo">
                    <thead>
                        <tr>
                            <th scope="col">Item / descrição</th>
                            <th scope="col">Qtd.</th>
                            <th scope="col">V. un.</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itens as $indice => $item): ?>
                            <tr>
                                <td>
                                    <strong><?= str_pad((string)($indice + 1), 3, '0', STR_PAD_LEFT) ?></strong>
                                    <?= $esc((string)$item['nome']) ?>
                                    <?php if (!empty($item['codigo_de_barra'])): ?>
                                        <span class="cupom-codigo"><?= $esc((string)$item['codigo_de_barra']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$item['quantidade'] ?></td>
                                <td><?= $reais($item['preco_unitario']) ?></td>
                                <td><?= $reais((int)$item['quantidade'] * (float)$item['preco_unitario']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($itens === []): ?>
                            <tr><td colspan="4">Nenhum item encontrado.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>

            <dl class="cupom-totais">
                <div><dt>Unidades</dt><dd><?= $unidades ?></dd></div>
                <div class="cupom-total"><dt>Total pago</dt><dd><?= $reais($venda['total']) ?></dd></div>
                <div><dt>Pagamento</dt><dd><?= $esc((string)$venda['forma_pagamento']) ?></dd></div>
            </dl>
            <footer class="cupom-rodape">
                <div>Consumidor: <?= $esc($cliente) ?></div>
                <?php if ($docMascarado !== ''): ?>
                    <div><strong>CPF/CNPJ:</strong> <?= $esc($docMascarado) ?></div>
                <?php endif; ?>
            </footer>
        </main>
    </div>
    <script>
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                window.location.href = <?= json_encode($voltarUrl, JSON_HEX_TAG) ?>;
            }
        });
    </script>
</body>
</html>
