<?php

use Atlantic\Cnab240\Dtos\Remessa\TributoDto;
use Atlantic\Cnab240\Enums\TipoInscricao;
use Atlantic\Cnab240\Exceptions\ValidacaoException;
use PHPUnit\Framework\TestCase;

class TributoDtoTest extends TestCase
{
    private function tributo(array $overrides = []): TributoDto
    {
        $base = [
            'contribuinte'    => 'FULANO DE TAL',
            'documento'       => '11122233396',
            'periodoApuracao' => new DateTimeImmutable('2024-06-30'),
            'dataVencimento'  => new DateTimeImmutable('2024-06-30'),
            'dataPagamento'   => new DateTimeImmutable('2024-07-30'),
            'valorPrincipal'  => 2500.50,
            'valorTotal'      => 2500.50,
        ];

        return new TributoDto(...array_merge($base, $overrides));
    }

    public function testConverteReaisParaCentavos(): void
    {
        $t = $this->tributo(['valorPrincipal' => 1000.28, 'valorTotal' => 1000.28]);

        $this->assertSame(100028, $t->valorPrincipal);
        $this->assertSame(100028, $t->valorTotal);
    }

    public function testConversaoNaoSofreErroDeArredondamentoDeFloat(): void
    {
        // 19.99 * 100 em float dá 1998.9999...; deve arredondar para 1999.
        $t = $this->tributo(['valorPrincipal' => 19.99, 'valorTotal' => 19.99]);

        $this->assertSame(1999, $t->valorPrincipal);
    }

    public function testFormataDatasComoDDMMAAAA(): void
    {
        $t = $this->tributo();

        $this->assertSame('30062024', $t->periodoApuracao);
        $this->assertSame('30062024', $t->dataVencimento);
        $this->assertSame('30072024', $t->dataPagamento);
    }

    public function testDeduzCpfPeloTamanho(): void
    {
        $t = $this->tributo(['documento' => '111.222.333-96']);

        $this->assertSame('11122233396', $t->cpf);
        $this->assertSame(TipoInscricao::CPF, $t->tipoInscricao);
        $this->assertSame('1', $t->tipoInscricao->value);
    }

    public function testDeduzCnpjPeloTamanho(): void
    {
        $t = $this->tributo(['documento' => '11.222.333/0001-81']);

        $this->assertSame('11222333000181', $t->cpf);
        $this->assertSame(TipoInscricao::CNPJ, $t->tipoInscricao);
        $this->assertSame('2', $t->tipoInscricao->value);
    }

    public function testDocumentoComTamanhoInvalidoLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('cpf');
        $this->tributo(['documento' => '123']);
    }

    public function testValorNegativoLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('valorPrincipal');
        $this->tributo(['valorPrincipal' => -1.0]);
    }

    public function testContribuinteVazioLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('contribuinte');
        $this->tributo(['contribuinte' => '   ']);
    }

    public function testContribuinteAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->tributo(['contribuinte' => str_repeat('A', 31)]);
    }

    public function testCodigoReceitaNaoNumericoLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('codigoReceita');
        $this->tributo(['codigoReceita' => 'ABC']);
    }

    public function testReferenciaAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('referencia');
        $this->tributo(['referencia' => str_repeat('1', 18)]);
    }

    public function testFromArrayMantemSemanticaLegadaEmCentavos(): void
    {
        $t = TributoDto::fromArray([
            'cpf'              => '11122233396',
            'contribuinte'     => 'FULANO DE TAL',
            'periodo_apuracao' => '30062024',
            'data_vencimento'  => '30062024',
            'data_pagamento'   => '30072024',
            'valor_principal'  => 250050, // centavos
            'valor_total'      => 250050,
        ]);

        $this->assertSame(250050, $t->valorPrincipal);
        $this->assertSame('30062024', $t->periodoApuracao);
        $this->assertSame(TipoInscricao::CPF, $t->tipoInscricao);
    }

    public function testFromArrayComDataInvalidaLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('data_vencimento');
        TributoDto::fromArray([
            'cpf'              => '11122233396',
            'contribuinte'     => 'FULANO DE TAL',
            'periodo_apuracao' => '30062024',
            'data_vencimento'  => '99999999',
            'data_pagamento'   => '30072024',
            'valor_principal'  => 250050,
            'valor_total'      => 250050,
        ]);
    }
}
