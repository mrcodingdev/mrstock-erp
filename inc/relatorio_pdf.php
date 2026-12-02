<?php

require_once __DIR__ . '/lib/fpdf/fpdf.php';

final class RelatorioPdf extends FPDF
{
    private int $margem;
    private float $largura;
    private string $fonte;
    private array $colunas = [];

    public function __construct(
        private string $titulo,
        private string $descricao,
        private ?int $larguraBobina = null,
        private string $rodape = 'Relatório gerencial'
    ) {
        parent::__construct('P', 'mm', $larguraBobina === null ? 'A4' : [$larguraBobina, 160]);
        $this->fonte = $larguraBobina === null ? 'Helvetica' : 'Courier';
        $this->margem = $larguraBobina === null ? 14 : 4;
        $this->largura = $this->GetPageWidth() - 2 * $this->margem;
        $this->SetMargins($this->margem, $this->margem, $this->margem);
        $this->SetAutoPageBreak(false);
        $this->AliasNbPages();
        $this->SetTitle($titulo, true);
        $this->SetCreator('MrStock ERP');
        $this->AddPage();
    }

    public function Header()
    {
        if ($this->larguraBobina !== null) {
            $this->SetTextColor(0);
            $this->SetFont($this->fonte, 'B', 11);
            $this->Cell(0, 5, 'MrStock ERP', 0, 1, 'C');
            $this->SetFont($this->fonte, 'B', 9);
            $this->MultiCell($this->largura, 4.5, $this->texto($this->titulo), 0, 'C');
            $this->SetFont($this->fonte, '', 8);
            $this->MultiCell($this->largura, 4, $this->texto($this->descricao), 0, 'C');
            $this->linhaTermica();
            $this->Ln(2);
            return;
        }
        $this->SetFont($this->fonte, 'B', 10);
        $this->SetTextColor(40, 73, 54);
        $this->Cell($this->largura / 2, 5, 'MrStock ERP');
        $this->SetFont($this->fonte, '', 8);
        $this->SetTextColor(78, 88, 83);
        $emissao = 'Emitido em ' . date('d/m/Y H:i');
        $this->Cell($this->largura / 2, 5, $this->texto($emissao), 0, 1, 'R');
        $this->SetDrawColor(40, 73, 54);
        $y = $this->GetY() + 3;
        $this->Line($this->margem, $y, $this->margem + $this->largura, $y);
        $this->Ln(8);
        $this->SetFont($this->fonte, 'B', 19);
        $this->SetTextColor(29, 40, 34);
        $this->MultiCell($this->largura, 9, $this->texto($this->titulo));
        $this->SetFont($this->fonte, '', 9);
        $this->MultiCell($this->largura, 4.5, $this->texto($this->descricao));
        $this->Ln(6);
    }

    public function Footer()
    {
        $this->SetY($this->larguraBobina === null ? -17 : -11);
        $this->SetDrawColor(208, 217, 211);
        $this->Line($this->margem, $this->GetY(), $this->margem + $this->largura, $this->GetY());
        $this->SetFont($this->fonte, '', 8);
        $this->SetTextColor(78, 88, 83);
        $this->Cell($this->largura / 2, 8, $this->texto($this->larguraBobina === null ? $this->rodape : ''));
        $this->Cell($this->largura / 2, 8, $this->texto('Página ' . $this->PageNo() . ' / {nb}'), 0, 0, 'R');
    }

    public function totalTermico(string $valor): void
    {
        if ($this->GetY() + 10 > $this->limiteConteudo()) {
            $this->AddPage();
        }
        $this->linhaTermica();
        $this->Ln(2);
        $this->SetFont($this->fonte, 'B', 9);
        $this->SetTextColor(0);
        $this->Cell($this->largura * .4, 6, 'TOTAL PAGO');
        $this->Cell($this->largura * .6, 6, $this->texto($valor), 0, 1, 'R');
    }

    private function linhaTermica(): void
    {
        $this->SetDrawColor(0);
        $y = $this->GetY();
        for ($x = $this->margem; $x < $this->margem + $this->largura; $x += 3) {
            $this->Line($x, $y, min($x + 1.7, $this->margem + $this->largura), $y);
        }
    }

    public function resumo(array $indicadores): void
    {
        $largura = $this->largura / count($indicadores);
        $this->SetFont($this->fonte, '', 8);
        $this->SetTextColor(65, 78, 70);
        foreach ($indicadores as $rotulo => $valor) {
            $this->Cell($largura, 5, $this->texto($rotulo));
        }
        $this->Ln(5);
        $this->SetTextColor(29, 40, 34);
        foreach ($indicadores as $valor) {
            $this->SetFont($this->fonte, 'B', 12);
            $texto = $this->texto($valor);
            if ($this->GetStringWidth($texto) > $largura - 3) {
                $this->SetFontSize(9);
            }
            $this->Cell($largura, 8, $texto);
        }
        $this->Ln(11);
    }

    public function tabela(string $titulo, array $colunas, iterable $linhas): void
    {
        $this->colunas = $colunas;
        if ($this->GetY() + 26 > $this->limiteConteudo()) {
            $this->AddPage();
        }
        if ($titulo !== '') {
            $this->SetFont($this->fonte, 'B', 11);
            $this->SetTextColor(29, 40, 34);
            $this->Cell(0, 7, $this->texto($titulo), 0, 1);
        }
        $this->cabecalhoTabela();

        $indice = 0;
        foreach ($linhas as $linha) {
            $this->SetFont($this->fonte, '', 9);
            $quebras = [];
            foreach ($this->colunas as $i => [, $largura]) {
                $quebras[] = $this->quebrarTexto($this->texto((string)$linha[$i]), $largura - 3);
            }
            $totalLinhas = max(array_map('count', $quebras));
            if ($this->GetY() + $totalLinhas * 4.4 + 3.6 > $this->limiteConteudo()) {
                $this->AddPage();
                $this->cabecalhoTabela();
                $this->SetFont($this->fonte, '', 9);
            }
            $inicio = 0;
            while ($inicio < $totalLinhas) {
                if ($inicio > 0) {
                    $this->AddPage();
                    $this->cabecalhoTabela();
                    $this->SetFont($this->fonte, '', 9);
                }
                $capacidade = (int)floor(($this->limiteConteudo() - $this->GetY() - 3.6) / 4.4);
                $quantidade = min($capacidade, $totalLinhas - $inicio);
                $this->desenharLinha($quebras, $inicio, $quantidade, $indice % 2 === 0);
                $inicio += $quantidade;
            }
            ++$indice;
        }
        if ($indice === 0) {
            $this->SetFont($this->fonte, '', 9);
            $this->SetTextColor(65, 78, 70);
            $this->Cell(0, 9, $this->texto('Nenhum registro encontrado.'), 0, 1);
        }
        $this->Ln(5);
    }

    public function etiquetas(array $etiquetas): void
    {
        $espaco = 4;
        $largura = ($this->largura - 2 * $espaco) / 3;
        $altura = 32;
        $y = $this->GetY();
        foreach ($etiquetas as $i => $etiqueta) {
            $coluna = $i % 3;
            if ($coluna === 0 && $y + $altura > $this->limiteConteudo()) {
                $this->AddPage();
                $y = $this->GetY();
            }
            $x = $this->margem + $coluna * ($largura + $espaco);
            $this->SetDrawColor(208, 217, 211);
            $this->Rect($x, $y, $largura, $altura);
            $this->SetFont($this->fonte, 'B', 9);
            $this->SetTextColor(40, 73, 54);
            $this->SetXY($x + 2, $y + 2);
            $nome = $this->quebrarTexto($this->texto($etiqueta['nome']), $largura - 6);
            $this->MultiCell($largura - 4, 3.6, implode("\n", array_slice($nome, 0, 2)));
            $this->SetXY($x + 2, $y + 10);
            $this->Cell($largura - 4, 4, 'R$ ' . number_format($etiqueta['preco'], 2, ',', '.'));

            $codigo = (string)$etiqueta['codigo_de_barra'];
            $this->SetTextColor(29, 40, 34);
            if (preg_match('/^[!-~](?:[ -~]{0,48}[!-~])?$/D', $codigo)) {
                $modulos = str_split(gerarBarcodeModulos($codigo));
                // Reserva dez módulos em cada lado para leitura do Code 128.
                $unidade = min(0.38, ($largura - 6) / (array_sum($modulos) + 20));
                $posicao = $x + ($largura - array_sum($modulos) * $unidade) / 2;
                $this->SetFillColor(0, 0, 0);
                foreach ($modulos as $j => $modulo) {
                    $barra = (int)$modulo * $unidade;
                    if ($j % 2 === 0) {
                        $this->Rect($posicao, $y + 16, $barra, 9, 'F');
                    }
                    $posicao += $barra;
                }
            } else {
                $this->SetFont($this->fonte, '', 7);
                $this->SetXY($x + 2, $y + 17);
                $this->Cell($largura - 4, 4, $this->texto('Código não imprimível em barras'), 0, 0, 'C');
            }
            $this->SetFont($this->fonte, '', 7);
            $this->SetXY($x + 2, $y + 26);
            $codigoTexto = $this->texto($codigo);
            $larguraCodigo = $this->GetStringWidth($codigoTexto);
            if ($larguraCodigo > $largura - 7) {
                $this->SetFontSize(7 * ($largura - 7) / $larguraCodigo);
            }
            $this->Cell($largura - 4, 4, $codigoTexto, 0, 0, 'C');
            if ($coluna === 2) {
                $y += $altura + $espaco;
            }
        }
    }

    private function desenharLinha(array $quebras, int $inicio, int $quantidade, bool $fundo): void
    {
        $altura = $quantidade * 4.4 + 3.6;
        $y = $this->GetY();
        $x = $this->margem;
        if ($fundo && $this->larguraBobina === null) {
            $this->SetFillColor(244, 247, 244);
            $this->Rect($x, $y, $this->largura, $altura, 'F');
        }
        $this->SetTextColor(...($this->larguraBobina === null ? [29, 40, 34] : [0]));
        foreach ($this->colunas as $i => [, $largura, $alinhamento]) {
            foreach (array_slice($quebras[$i], $inicio, $quantidade) as $j => $texto) {
                $this->SetXY($x, $y + 1.8 + $j * 4.4);
                $this->Cell($largura, 4.4, $texto, 0, 0, $alinhamento);
            }
            $x += $largura;
        }
        $this->SetY($y + $altura);
    }

    private function limiteConteudo(): float
    {
        return $this->GetPageHeight() - ($this->larguraBobina === null ? 24 : 15);
    }

    public function enviar(string $arquivo): never
    {
        $pdf = $this->Output('S');
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $arquivo . '"');
        header('Cache-Control: private, no-store, max-age=0');
        echo $pdf;
        exit;
    }

    private function cabecalhoTabela(): void
    {
        $this->SetFont($this->fonte, 'B', 8);
        $this->SetFillColor(232, 239, 234);
        $this->SetTextColor(...($this->larguraBobina === null ? [40, 73, 54] : [0]));
        foreach ($this->colunas as [$rotulo, $largura, $alinhamento]) {
            $this->Cell($largura, 7, $this->texto($rotulo), 0, 0, $alinhamento, $this->larguraBobina === null);
        }
        $this->Ln(7);
    }

    private function texto(string $texto): string
    {
        return mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
    }

    private function quebrarTexto(string $texto, float $largura): array
    {
        $linhas = [''];
        foreach (explode(' ', trim(preg_replace('/\s+/', ' ', $texto))) as $palavra) {
            $i = count($linhas) - 1;
            $candidato = ltrim($linhas[$i] . ' ' . $palavra);
            if ($this->GetStringWidth($candidato) <= $largura) {
                $linhas[$i] = $candidato;
                continue;
            }
            if ($linhas[$i] !== '') {
                $linhas[] = '';
                ++$i;
            }
            foreach (str_split($palavra) as $letra) {
                if ($this->GetStringWidth($linhas[$i] . $letra) > $largura) {
                    $linhas[] = '';
                    ++$i;
                }
                $linhas[$i] .= $letra;
            }
        }
        return $linhas;
    }
}
