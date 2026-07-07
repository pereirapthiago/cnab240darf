<?php

use Atlantic\Cnab240\Bancos\Bradesco\BradescoRetornoReader;
use Atlantic\Cnab240\Dtos\Retorno\PagamentoDto;
use Atlantic\Cnab240\Dtos\Retorno\RetornoArquivoDto;
use Atlantic\Cnab240\Factory\RemessaReaderFactory;
use Atlantic\Cnab240\Helpers\OcorrenciaBradescoHelper;
use PHPUnit\Framework\TestCase;

class BradescoRetornoReaderTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../../../exemplo/bradesco/retorno-exemplo.ret';

    private function ler(): RetornoArquivoDto
    {
        return (new BradescoRetornoReader())->ler(self::FIXTURE);
    }

    public function testFactoryRetornaLeitorInterpretado(): void
    {
        $reader = RemessaReaderFactory::create('bradesco');
        $this->assertInstanceOf(BradescoRetornoReader::class, $reader);
    }

    public function testLerRetornaDto(): void
    {
        $this->assertInstanceOf(RetornoArquivoDto::class, $this->ler());
    }

    public function testIdentificaArquivoComoRetorno(): void
    {
        $arquivo = $this->ler();
        $this->assertSame('retorno', $arquivo->tipoArquivo);
        $this->assertTrue($arquivo->ehRetorno());
    }

    public function testDadosDaEmpresaEDoLote(): void
    {
        $arquivo = $this->ler();

        $this->assertSame('EMPRESA EXEMPLO LTDA', $arquivo->empresa->nome);
        $this->assertSame('11222333000181', $arquivo->empresa->cnpj);
        $this->assertSame('000123', $arquivo->empresa->codigoConvenioBanco);
        $this->assertSame('01234', $arquivo->empresa->agencia);
        $this->assertSame('SAO PAULO', $arquivo->empresa->cidade);
        $this->assertSame('SP', $arquivo->empresa->uf);

        $this->assertSame('22', $arquivo->lote->tipoServico);
        $this->assertSame('16', $arquivo->lote->formaLancamento);
    }

    public function testQuantidadeDePagamentos(): void
    {
        $arquivo = $this->ler();
        $this->assertCount(9, $arquivo->pagamentos);
        $this->assertContainsOnlyInstancesOf(PagamentoDto::class, $arquivo->pagamentos);
    }

    public function testPrimeiroPagamentoInterpretado(): void
    {
        $pagamento = $this->ler()->pagamentos[0];

        $this->assertSame(1, $pagamento->numeroRegistro);
        $this->assertSame('FULANO DE TAL', $pagamento->contribuinte);
        $this->assertSame('30/09/2025', $pagamento->periodoApuracao);
        $this->assertSame('31/10/2025', $pagamento->dataVencimento);
        $this->assertSame('04/12/2025', $pagamento->dataPagamento);

        // Valores convertidos de centavos para reais.
        $this->assertSame(14441.04, $pagamento->valorPrincipal);
        $this->assertSame(151.63, $pagamento->valorJuros);
        $this->assertSame(14592.67, $pagamento->valorPagamento);
        // Principal + juros = total do pagamento.
        $this->assertEqualsWithDelta(
            $pagamento->valorPrincipal + $pagamento->valorJuros,
            $pagamento->valorPagamento,
            0.001
        );

        // Ocorrência BD = Inclusão Efetuada com Sucesso (agendado).
        $this->assertSame('BD', $pagamento->primeiraOcorrencia()->codigo);
        $this->assertSame('Inclusão Efetuada com Sucesso', $pagamento->primeiraOcorrencia()->descricao);
        $this->assertSame(OcorrenciaBradescoHelper::STATUS_AGENDADO, $pagamento->status);
        $this->assertTrue($pagamento->sucesso);
    }

    public function testClassificacaoDeStatusPorOcorrencia(): void
    {
        $arquivo = $this->ler();

        $comSucesso = $arquivo->pagamentosComSucesso();
        $rejeitados = $arquivo->pagamentosRejeitados();

        // 6 linhas com BD (agendado) e 3 linhas com AR (Valor do Lançamento Inválido).
        $this->assertCount(6, $comSucesso);
        $this->assertCount(3, $rejeitados);

        foreach ($rejeitados as $p) {
            $this->assertSame('AR', $p->primeiraOcorrencia()->codigo);
            $this->assertSame(OcorrenciaBradescoHelper::STATUS_REJEITADO, $p->status);
            $this->assertFalse($p->sucesso);
        }
    }

    public function testTotaisDosTrailers(): void
    {
        $totais = $this->ler()->totais;

        $this->assertSame(11, $totais->quantidadeRegistros);
        $this->assertSame(138725.43, $totais->valorTotal);
        $this->assertSame(1, $totais->quantidadeLotes);
        $this->assertSame(13, $totais->quantidadeRegistrosArquivo);
    }

    public function testToArrayDevolveEstruturaCompativel(): void
    {
        $arquivo = (new BradescoRetornoReader())->ler(self::FIXTURE)->toArray();

        $this->assertIsArray($arquivo);
        $this->assertSame('retorno', $arquivo['tipo_arquivo']);
        $this->assertCount(9, $arquivo['pagamentos']);
        $this->assertSame(14441.04, $arquivo['pagamentos'][0]['valor_principal']);
        $this->assertSame('BD', $arquivo['pagamentos'][0]['ocorrencias'][0]['codigo']);
    }

    public function testDtoSerializaParaJson(): void
    {
        $json = json_encode($this->ler(), JSON_UNESCAPED_UNICODE);

        $this->assertIsString($json);
        $decoded = json_decode($json, true);
        $this->assertSame('retorno', $decoded['tipo_arquivo']);
        $this->assertSame('FULANO DE TAL', $decoded['pagamentos'][0]['contribuinte']);
    }

    public function testArquivoInexistenteLancaExcecao(): void
    {
        $this->expectException(Exception::class);
        (new BradescoRetornoReader())->ler(__DIR__ . '/nao-existe.ret');
    }

    public function testHelperDecodificaOcorrencias(): void
    {
        $this->assertSame('Crédito ou Débito Efetivado', OcorrenciaBradescoHelper::descrever('00'));
        $this->assertSame(OcorrenciaBradescoHelper::STATUS_EFETIVADO, OcorrenciaBradescoHelper::statusDoCodigo('00'));
        $this->assertSame(OcorrenciaBradescoHelper::STATUS_REJEITADO, OcorrenciaBradescoHelper::statusDoCodigo('AR'));

        // Campo de 10 posições com apenas uma ocorrência preenchida.
        $ocorrencias = OcorrenciaBradescoHelper::parseCampo('BD        ');
        $this->assertCount(1, $ocorrencias);
        $this->assertSame('BD', $ocorrencias[0]['codigo']);
    }
}
