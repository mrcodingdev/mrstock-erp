<?php
/**
 * MrStock ERP - Emissão de relatórios gerenciais em PDF
 */
require_once __DIR__ . '/../inc/database.php';
require_once __DIR__ . '/../inc/auth.php';

// Bloqueio de Acesso RBAC (Exclusivo Administradores)
require_admin();

// ── Ingestão de Parâmetros e Filtros ────────────────────────────────────────
$tipo = is_string($_GET['tipo'] ?? null) ? trim($_GET['tipo']) : 'completo';
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';

// ── Roteamento e Queries Especializadas por Tipo de Relatório ───────────────
if ($tipo === 'baixo') {
    $titulo        = "Estoque no mínimo ou abaixo";
    $descricao     = "Produtos ativos com saldo igual ou inferior ao mínimo cadastrado.";

    $stmt = $pdo->query("
        SELECT p.id, p.nome, p.categoria, p.quantidade, p.estoque_minimo, 
               COALESCE(p.preco_compra, 0) as preco_compra, p.preco_venda,
               f.nome AS fornecedor_nome,
               GREATEST(0, (p.estoque_minimo - p.quantidade)) AS deficit,
               (GREATEST(0, (p.estoque_minimo - p.quantidade)) * COALESCE(p.preco_compra, 0)) AS custo_reposicao
        FROM produtos p 
        LEFT JOIN fornecedores f ON p.fornecedor_id = f.id 
        WHERE p.quantidade <= p.estoque_minimo AND p.status = 'ativo' 
        ORDER BY p.quantidade ASC, p.nome ASC
    ");
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cálculos de KPIs
    $totalRegistros   = count($dados);
    $totalDeficit     = array_sum(array_column($dados, 'deficit'));
    $totalCustoRepor  = array_sum(array_column($dados, 'custo_reposicao'));
    $totalEstoqueReal = array_sum(array_column($dados, 'quantidade'));

} elseif ($tipo === 'validade') {
    $titulo        = "Validades e vencimentos";
    $descricao     = "Produtos ativos vencidos ou com validade cadastrada nos próximos 30 dias.";

    $stmt = $pdo->query("
        SELECT p.id, p.nome, p.categoria, p.quantidade, p.validade,
               COALESCE(p.preco_compra, 0) as preco_compra, p.preco_venda,
               f.nome AS fornecedor_nome,
               DATEDIFF(p.validade, CURDATE()) AS dias_restantes,
               (p.quantidade * p.preco_venda) AS valor_em_risco
        FROM produtos p 
        LEFT JOIN fornecedores f ON p.fornecedor_id = f.id 
        WHERE p.validade IS NOT NULL 
          AND p.validade <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) 
          AND p.status = 'ativo' 
        ORDER BY p.validade ASC, p.nome ASC
    ");
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cálculos de KPIs
    $totalRegistros   = count($dados);
    $totalItensRisco  = array_sum(array_column($dados, 'quantidade'));
    $totalValorRisco  = array_sum(array_column($dados, 'valor_em_risco'));
    $totalVencidos    = 0;
    foreach ($dados as $item) {
        if ((int)$item['dias_restantes'] < 0) {
            $totalVencidos++;
        }
    }

} elseif ($tipo === 'vendas') {
    $titulo      = "Histórico de vendas";

    $datas = [];
    foreach ([$data_inicio, $data_fim] as $i => $valor) {
        $data = is_string($valor) ? trim($valor) : null;
        $valida = $data === '' || ($data !== null
            && preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $data, $partes)
            && checkdate((int)$partes[2], (int)$partes[3], (int)$partes[1]));
        if (!$valida) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('Informe datas válidas no formato AAAA-MM-DD.');
        }
        $datas[$i] = $data;
    }
    [$data_inicio, $data_fim] = $datas;

    $whereV = ["1=1"];
    $paramsV = [];

    if (!empty($data_inicio)) {
        $whereV[] = "DATE(v.data_venda) >= :data_inicio";
        $paramsV[':data_inicio'] = $data_inicio;
    }
    if (!empty($data_fim)) {
        $whereV[] = "DATE(v.data_venda) <= :data_fim";
        $paramsV[':data_fim'] = $data_fim;
    }

    if (!empty($data_inicio) && !empty($data_fim)) {
        $descricao = "Vendas registradas de " . date('d/m/Y', strtotime($data_inicio)) . " a " . date('d/m/Y', strtotime($data_fim)) . ".";
    } elseif (!empty($data_inicio)) {
        $descricao = "Vendas registradas a partir de " . date('d/m/Y', strtotime($data_inicio)) . ".";
    } elseif (!empty($data_fim)) {
        $descricao = "Vendas registradas até " . date('d/m/Y', strtotime($data_fim)) . ".";
    } else {
        $descricao = "Vendas registradas no PDV em todos os períodos.";
    }

    $whereVSql = implode(' AND ', $whereV);
    $stmt = $pdo->prepare("
        SELECT v.id, v.data_venda, v.forma_pagamento, v.total,
               COALESCE(c.nome, 'Consumidor Final') AS cliente_nome,
               (SELECT COALESCE(SUM(vi.quantidade), 0) FROM vendas_itens vi WHERE vi.venda_id = v.id) AS total_itens
        FROM vendas v 
        LEFT JOIN clientes c ON v.cliente_id = c.id 
        WHERE {$whereVSql} 
        ORDER BY v.data_venda DESC, v.id DESC
    ");
    $stmt->execute($paramsV);
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cálculos de KPIs
    $totalRegistros     = count($dados);
    $totalFaturado      = (float)array_sum(array_column($dados, 'total'));
    $totalItensVendidos = (int)array_sum(array_column($dados, 'total_itens'));
    $ticketMedio        = $totalRegistros > 0 ? ($totalFaturado / $totalRegistros) : 0.0;

} else {
    // tipo === 'completo' (Inventário Geral)
    $tipo          = 'completo';
    $titulo        = "Inventário geral";
    $descricao     = "Saldos e valores cadastrados para os produtos ativos.";

    $stmt = $pdo->query("
        SELECT p.id, p.nome, p.categoria, p.quantidade, p.estoque_minimo, 
               COALESCE(p.preco_compra, 0) as preco_compra, p.preco_venda,
               f.nome AS fornecedor_nome,
               (p.quantidade * p.preco_venda) AS total_venda,
               (p.quantidade * COALESCE(p.preco_compra, 0)) AS total_custo
        FROM produtos p 
        LEFT JOIN fornecedores f ON p.fornecedor_id = f.id 
        WHERE p.status = 'ativo' 
        ORDER BY p.nome ASC
    ");
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cálculos de KPIs
    $totalRegistros     = count($dados);
    $totalVolumeFisico  = array_sum(array_column($dados, 'quantidade'));
    $totalPatrimonio    = array_sum(array_column($dados, 'total_venda'));
    $totalCustoEstoque  = array_sum(array_column($dados, 'total_custo'));
}


require_once __DIR__ . '/../inc/relatorio_pdf.php';

$reais = static fn ($valor): string => 'R$ ' . number_format((float)$valor, 2, ',', '.');
$inteiro = static fn ($valor): string => number_format((int)$valor, 0, ',', '.');
$produto = static fn ($d): array => [
    '#' . $d['id'], $d['nome'], $d['fornecedor_nome'] ?? '—', $inteiro($d['quantidade']),
];
$colunasProduto = [['Cód.', 15, 'L'], ['Produto', 50, 'L'], ['Fornecedor', 29, 'L'], ['Saldo', 17, 'R']];

switch ($tipo) {
    case 'baixo':
        $resumo = [
            'Produtos' => $inteiro($totalRegistros), 'Unidades em saldo' => $inteiro($totalEstoqueReal),
            'Unidades a repor' => $inteiro($totalDeficit), 'Custo de reposição' => $reais($totalCustoRepor),
        ];
        $colunas = [...$colunasProduto, ['Mínimo', 15, 'R'], ['A repor', 15, 'R'], ['Reposição (R$)', 41, 'R']];
        $montarLinha = static fn ($d) => [...$produto($d), $inteiro($d['estoque_minimo']), $inteiro($d['deficit']), $reais($d['custo_reposicao'])];
        break;
    case 'validade':
        $resumo = [
            'Produtos na lista' => $inteiro($totalRegistros), 'Produtos vencidos' => $inteiro($totalVencidos),
            'Unidades na lista' => $inteiro($totalItensRisco), 'Valor de venda em risco' => $reais($totalValorRisco),
        ];
        $colunas = [...$colunasProduto, ['Validade', 22, 'C'], ['Situação', 23, 'L'], ['Valor (R$)', 26, 'R']];
        $montarLinha = static fn ($d) => [
            ...$produto($d), date('d/m/Y', strtotime($d['validade'])),
            $d['dias_restantes'] < 0 ? 'Vencido' : ($d['dias_restantes'] == 0 ? 'Vence hoje' : 'Em ' . $d['dias_restantes'] . ' dias'),
            $reais($d['valor_em_risco']),
        ];
        break;
    case 'vendas':
        $resumo = [
            'Vendas' => $inteiro($totalRegistros), 'Total vendido' => $reais($totalFaturado),
            'Unidades vendidas' => $inteiro($totalItensVendidos), 'Ticket médio' => $reais($ticketMedio),
        ];
        $colunas = [['Venda', 17, 'L'], ['Data e hora', 31, 'L'], ['Cliente', 58, 'L'], ['Itens', 12, 'R'], ['Pagamento', 34, 'L'], ['Total (R$)', 30, 'R']];
        $montarLinha = static fn ($d) => [
            '#' . $d['id'], date('d/m/Y H:i', strtotime($d['data_venda'])), $d['cliente_nome'],
            $inteiro($d['total_itens']), $d['forma_pagamento'], $reais($d['total']),
        ];
        break;
    default:
        $resumo = [
            'Produtos ativos' => $inteiro($totalRegistros), 'Unidades em estoque' => $inteiro($totalVolumeFisico),
            'Valor de venda' => $reais($totalPatrimonio), 'Custo do estoque' => $reais($totalCustoEstoque),
        ];
        $colunas = [...$colunasProduto, ['Custo un.', 22, 'R'], ['Venda un.', 22, 'R'], ['Total venda', 27, 'R']];
        $montarLinha = static fn ($d) => [...$produto($d), $reais($d['preco_compra']), $reais($d['preco_venda']), $reais($d['total_venda'])];
        break;
}

$pdf = new RelatorioPdf($titulo, $descricao);
$pdf->resumo($resumo);
$pdf->tabela('', $colunas, (static function () use ($dados, $montarLinha): Generator {
    foreach ($dados as $registro) {
        yield $montarLinha($registro);
    }
})());
$pdf->enviar('mrstock-' . $tipo . '.pdf');
