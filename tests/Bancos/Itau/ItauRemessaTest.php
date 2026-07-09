<?php

use Atlantic\Cnab240\Dtos\Remessa\DadosBancarioDto;
use Atlantic\Cnab240\Dtos\Remessa\DadosEmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\EmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\TributoDto;
use Atlantic\Cnab240\Layouts\ItauLayout;
use PHPUnit\Framework\TestCase;
use Atlantic\Cnab240\Bancos\Itau\ItauRemessa;

class ItauRemessaTest extends TestCase
{
    private DadosEmpresaDto $dadosEmpresa;

    /** @var TributoDto[] */
    private array $dadosLotes;

    protected function setUp(): void
    {
        $this->dadosEmpresa = new DadosEmpresaDto(
            empresa: new EmpresaDto(
                razaoSocial: 'EMPRESA EXEMPLO LTDA',
                cnpj: '11222333000181',
                endereco: 'RUA DAS FLORES',
                numero: '100',
                bairro: 'CENTRO',
                cep: '01310100',
                complemento: 'SALA 1',
                cidade: 'SAO PAULO',
                uf: 'SP',
            ),
            dadosBancario: new DadosBancarioDto(
                agencia: '1234',
                conta: '567890',
                digito: '1',
            ),
        );

        $this->dadosLotes = [
            new TributoDto(
                contribuinte: 'FULANO DE TAL',
                documento: '11122233396',
                periodoApuracao: new DateTimeImmutable('2024-06-30'),
                dataVencimento: new DateTimeImmutable('2024-06-30'),
                dataPagamento: new DateTimeImmutable('2024-07-30'),
                valorPrincipal: 2500.50,
                valorTotal: 2500.50,
                valorJuros: 0.0,
                valorMulta: 0.0,
                codigoReceita: '0190',
                identificacaoTributo: '02',
                referencia: '00000000000000001',
            ),
        ];
    }

    public function testGenerateFileReturnsNonEmptyString(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);
        $this->assertNotEmpty($arquivo);
    }

    public function testEachLineIs240CharsIgnoringLineEndings(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);

        $linhas = explode("\r\n", rtrim($arquivo, "\r\n"));
        foreach ($linhas as $i => $linha) {
            $this->assertEquals(240, strlen($linha), "Linha $i tem " . strlen($linha) . " chars em vez de 240");
        }
    }

    public function testFileTotalLines(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);

        $linhas = explode("\r\n", rtrim($arquivo, "\r\n"));
        // Header arquivo + Header lote + N lotes + Trailer lote + Trailer arquivo
        $esperado = 2 + count($this->dadosLotes) + 2;
        $this->assertCount($esperado, $linhas);
    }

    public function testHeaderArquivoFields(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);

        $linhas = explode("\r\n", rtrim($arquivo, "\r\n"));
        $header = $linhas[0];

        $this->assertEquals(240, strlen($header));
        $this->assertEquals('341', substr($header, 0, 3), 'codigo_banco');
        $this->assertEquals('0000', substr($header, 3, 4), 'lote_servico');
        $this->assertEquals('0', substr($header, 7, 1), 'tipo_registro');
        $this->assertEquals('080', substr($header, 14, 3), 'layout_arquivo pos 15-17');
        $this->assertEquals('2', substr($header, 17, 1), 'tipo_inscricao');
        $this->assertEquals('1', substr($header, 142, 1), 'arquivo_codigo remessa');
    }

    public function testHeaderArquivoLayoutPositions(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);
        $linhas = explode("\r\n", rtrim($arquivo, "\r\n"));
        $header = $linhas[0];

        $layout = ItauLayout::getHeaderArquivoLayout();
        $soma = array_sum(array_column($layout, 'length'));
        $this->assertEquals(240, $soma, 'Soma dos campos do Header Arquivo deve ser 240');

        foreach ($layout as $campo) {
            $valorExtraido = substr($header, $campo['start'] - 1, $campo['length']);
            $this->assertEquals(
                $campo['length'],
                strlen($valorExtraido),
                "Campo {$campo['name']}: extraído tem " . strlen($valorExtraido) . " chars, esperado {$campo['length']}"
            );
        }
    }

    public function testHeaderLoteLayoutSoma240(): void
    {
        $layout = ItauLayout::getHeaderLoteLyout();
        $soma = array_sum(array_column($layout, 'length'));
        $this->assertEquals(240, $soma, 'Soma dos campos do Header Lote deve ser 240');
    }

    public function testLoteLayoutSoma240(): void
    {
        $layout = ItauLayout::getLoteLayout();
        $soma = array_sum(array_column($layout, 'length'));
        $this->assertEquals(240, $soma, 'Soma dos campos do Lote deve ser 240');
    }

    public function testTrailerLoteLayoutSoma240(): void
    {
        $layout = ItauLayout::getTrailerLoteLayout();
        $soma = array_sum(array_column($layout, 'length'));
        $this->assertEquals(240, $soma, 'Soma dos campos do Trailer Lote deve ser 240');
    }

    public function testTrailerArquivoLayoutSoma240(): void
    {
        $layout = ItauLayout::getTrailerArquivoLayout();
        $soma = array_sum(array_column($layout, 'length'));
        $this->assertEquals(240, $soma, 'Soma dos campos do Trailer Arquivo deve ser 240');
    }

    public function testLoteLineFields(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);
        $linhas = explode("\r\n", rtrim($arquivo, "\r\n"));

        // Linha 2 (index 2) é o primeiro lote (0=headerArquivo, 1=headerLote, 2=lote)
        $lote = $linhas[2];
        $this->assertEquals(240, strlen($lote));

        // Pos 1-3: codigo_banco = 341
        $this->assertEquals('341', substr($lote, 0, 3), 'lote: codigo_banco');
        // Pos 8: tipo_registro = 3
        $this->assertEquals('3', substr($lote, 7, 1), 'lote: tipo_registro');
        // Pos 14: codigo_segmento = N
        $this->assertEquals('N', substr($lote, 13, 1), 'lote: codigo_segmento');
        // Pos 18-19: identificacao_tributo = 02 (DARF)
        $this->assertEquals('02', substr($lote, 17, 2), 'lote: identificacao_tributo DARF');
        // Pos 20-23: codigo_receita = 0190
        $this->assertEquals('0190', substr($lote, 19, 4), 'lote: codigo_receita');
        // Pos 24: tipo_inscricao = 1 (CPF)
        $this->assertEquals('1', substr($lote, 23, 1), 'lote: tipo_inscricao');
        // Pos 25-38: cpf alinhado à esquerda com espaços à direita (X(14))
        $this->assertEquals('11122233396   ', substr($lote, 24, 14), 'lote: cpf alinhado esquerda');
        // Pos 39-46: periodo_apuracao
        $this->assertEquals('30062024', substr($lote, 38, 8), 'lote: periodo_apuracao');
        // Pos 128-135: data_pagamento
        $this->assertEquals('30072024', substr($lote, 127, 8), 'lote: data_pagamento');
    }

    public function testTrailerLoteQuantidadeRegistros(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);
        $linhas = explode("\r\n", rtrim($arquivo, "\r\n"));

        // Trailer lote é a penúltima linha
        $trailerLote = $linhas[count($linhas) - 2];
        $this->assertEquals('5', substr($trailerLote, 7, 1), 'tipo_registro trailer lote = 5');

        // Pos 18-23: quantidade_registros = qtd_lotes + 2
        $qtd = (int) substr($trailerLote, 17, 6);
        $esperado = count($this->dadosLotes) + 2;
        $this->assertEquals($esperado, $qtd, "quantidade_registros trailer lote deve ser $esperado");
    }

    public function testTrailerArquivoQuantidadeRegistros(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);
        $linhas = explode("\r\n", rtrim($arquivo, "\r\n"));

        // Trailer arquivo é a última linha
        $trailerArquivo = $linhas[count($linhas) - 1];
        $this->assertEquals('9', substr($trailerArquivo, 7, 1), 'tipo_registro trailer arquivo = 9');
        $this->assertEquals('9999', substr($trailerArquivo, 3, 4), 'codigo_lote trailer arquivo = 9999');

        // Pos 24-29: quantidade_registros = qtd_lotes + 4
        $qtd = (int) substr($trailerArquivo, 23, 6);
        $esperado = count($this->dadosLotes) + 4;
        $this->assertEquals($esperado, $qtd, "quantidade_registros trailer arquivo deve ser $esperado");
    }

    public function testFileHasCRLF(): void
    {
        $itauRemessa = new ItauRemessa();
        $arquivo = $itauRemessa->generateFile($this->dadosEmpresa, 1, $this->dadosLotes);
        $this->assertStringContainsString("\r\n", $arquivo, 'Arquivo deve ter CRLF');
        $this->assertStringNotContainsString("\r\n\r\n", $arquivo, 'Nao deve ter CRLF duplo');
    }
}
