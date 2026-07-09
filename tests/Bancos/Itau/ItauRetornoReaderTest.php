<?php

use Atlantic\Cnab240\Bancos\Itau\ItauRetornoReader;
use Atlantic\Cnab240\Dtos\Retorno\PagamentoDto;
use Atlantic\Cnab240\Dtos\Retorno\RetornoArquivoDto;
use Atlantic\Cnab240\Factory\RemessaReaderFactory;
use Atlantic\Cnab240\Helpers\OcorrenciaItauHelper;
use PHPUnit\Framework\TestCase;

class ItauRetornoReaderTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../../../exemplo/itau/retorno-exemplo.ret';

    private function ler(): RetornoArquivoDto
    {
        return (new ItauRetornoReader())->ler(self::FIXTURE);
    }

    public function testFactoryRetornaLeitorInterpretado(): void
    {
        $reader = RemessaReaderFactory::create('itau');
        $this->assertInstanceOf(ItauRetornoReader::class, $reader);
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
        $this->assertSame('2', $arquivo->empresa->tipoInscricao);
        $this->assertSame('11222333000181', $arquivo->empresa->cnpj);
        $this->assertSame('01234', $arquivo->empresa->agencia);
        $this->assertSame('SAO PAULO', $arquivo->empresa->cidade);
        $this->assertSame('SP', $arquivo->empresa->uf);

        // Tributos = 22, DARF Normal = 16.
        $this->assertSame('22', $arquivo->lote->tipoServico);
        $this->assertSame('16', $arquivo->lote->formaLancamento);
    }

    public function testQuantidadeDePagamentos(): void
    {
        $arquivo = $this->ler();
        $this->assertCount(3, $arquivo->pagamentos);
        $this->assertContainsOnlyInstancesOf(PagamentoDto::class, $arquivo->pagamentos);
    }

    public function testPrimeiroPagamentoInterpretado(): void
    {
        $pagamento = $this->ler()->pagamentos[0];

        $this->assertSame(1, $pagamento->numeroRegistro);
        $this->assertSame('FULANO DE TAL', $pagamento->contribuinte);
        $this->assertSame('0190', $pagamento->codigoReceita);
        $this->assertSame('11122233396', $pagamento->inscricaoContribuinte);
        $this->assertSame('30/08/2024', $pagamento->periodoApuracao);
        $this->assertSame('30/09/2024', $pagamento->dataVencimento);
        $this->assertSame('12/09/2024', $pagamento->dataPagamento);
        $this->assertSame('000001', $pagamento->numeroAtribuidoEmpresa);
        $this->assertSame('PGIT0000000001', $pagamento->numeroAtribuidoBanco);

        // Valores convertidos de centavos para reais.
        $this->assertSame(50.0, $pagamento->valorPrincipal);
        $this->assertSame(50.0, $pagamento->valorPagamento);

        // Ocorrência 00 = Pagamento Efetuado (efetivado).
        $this->assertSame('00', $pagamento->primeiraOcorrencia()->codigo);
        $this->assertSame('Pagamento Efetuado', $pagamento->primeiraOcorrencia()->descricao);
        $this->assertSame(OcorrenciaItauHelper::STATUS_EFETIVADO, $pagamento->status);
        $this->assertTrue($pagamento->sucesso);
    }

    public function testSegundoPagamentoAgendadoComMultiplasOcorrencias(): void
    {
        $pagamento = $this->ler()->pagamentos[1];

        // Campo com duas ocorrências: BD (agendado) + AE (data alterada).
        $this->assertCount(2, $pagamento->ocorrencias);
        $this->assertSame('BD', $pagamento->ocorrencias[0]->codigo);
        $this->assertSame('Pagamento Agendado', $pagamento->ocorrencias[0]->descricao);
        $this->assertSame('AE', $pagamento->ocorrencias[1]->codigo);

        // Precedência: agendado prevalece.
        $this->assertSame(OcorrenciaItauHelper::STATUS_AGENDADO, $pagamento->status);
        $this->assertTrue($pagamento->sucesso);
    }

    public function testClassificacaoDeStatusPorOcorrencia(): void
    {
        $arquivo = $this->ler();

        $comSucesso = $arquivo->pagamentosComSucesso();
        $rejeitados = $arquivo->pagamentosRejeitados();

        // 2 aceitos (00 efetivado, BD agendado) e 1 rejeitado (IL).
        $this->assertCount(2, $comSucesso);
        $this->assertCount(1, $rejeitados);

        $rejeitado = $rejeitados[0];
        $this->assertSame('IL', $rejeitado->primeiraOcorrencia()->codigo);
        $this->assertSame(OcorrenciaItauHelper::STATUS_REJEITADO, $rejeitado->status);
        $this->assertFalse($rejeitado->sucesso);
    }

    public function testTotaisDosTrailers(): void
    {
        $totais = $this->ler()->totais;

        $this->assertSame(5, $totais->quantidadeRegistros);
        $this->assertSame(105.0, $totais->valorTotal);
        $this->assertSame(1, $totais->quantidadeLotes);
        $this->assertSame(7, $totais->quantidadeRegistrosArquivo);
    }

    public function testToArrayDevolveEstruturaCompativel(): void
    {
        $arquivo = $this->ler()->toArray();

        $this->assertIsArray($arquivo);
        $this->assertSame('retorno', $arquivo['tipo_arquivo']);
        $this->assertCount(3, $arquivo['pagamentos']);
        $this->assertSame(50.0, $arquivo['pagamentos'][0]['valor_principal']);
        $this->assertSame('00', $arquivo['pagamentos'][0]['ocorrencias'][0]['codigo']);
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
        (new ItauRetornoReader())->ler(__DIR__ . '/nao-existe.ret');
    }

    public function testHelperDecodificaOcorrenciasDoItau(): void
    {
        $this->assertSame('Pagamento Efetuado', OcorrenciaItauHelper::descrever('00'));
        $this->assertSame('Pagamento Agendado', OcorrenciaItauHelper::descrever('BD'));
        $this->assertSame('Pagamento Cancelado', OcorrenciaItauHelper::descrever('CE'));

        $this->assertSame(OcorrenciaItauHelper::STATUS_EFETIVADO, OcorrenciaItauHelper::statusDoCodigo('00'));
        $this->assertSame(OcorrenciaItauHelper::STATUS_AGENDADO, OcorrenciaItauHelper::statusDoCodigo('BD'));
        $this->assertSame(OcorrenciaItauHelper::STATUS_CANCELADO, OcorrenciaItauHelper::statusDoCodigo('CE'));
        $this->assertSame(OcorrenciaItauHelper::STATUS_REJEITADO, OcorrenciaItauHelper::statusDoCodigo('IT'));

        // Campo de 10 posições com apenas uma ocorrência preenchida.
        $ocorrencias = OcorrenciaItauHelper::parseCampo('00        ');
        $this->assertCount(1, $ocorrencias);
        $this->assertSame('00', $ocorrencias[0]['codigo']);
    }
}
