<?php

use Atlantic\Cnab240\Dtos\Remessa\DadosBancarioDto;
use Atlantic\Cnab240\Exceptions\ValidacaoException;
use PHPUnit\Framework\TestCase;

class DadosBancarioDtoTest extends TestCase
{
    private function dados(array $overrides = []): DadosBancarioDto
    {
        $base = [
            'agencia' => '1234',
            'conta'   => '567890',
        ];

        return new DadosBancarioDto(...array_merge($base, $overrides));
    }

    public function testAgenciaEContaComMascaraSaoNormalizadas(): void
    {
        $d = $this->dados(['agencia' => '1.234', 'conta' => '56.789-0']);

        $this->assertSame('1234', $d->agencia);
        $this->assertSame('567890', $d->conta);
    }

    public function testAgenciaVaziaLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('agencia');
        $this->dados(['agencia' => '   ']);
    }

    public function testContaVaziaLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('conta');
        $this->dados(['conta' => '']);
    }

    public function testAgenciaAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('agencia');
        $this->dados(['agencia' => '123456']);
    }

    public function testContaAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('conta');
        $this->dados(['conta' => str_repeat('1', 13)]);
    }

    public function testDigitoAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('digito');
        $this->dados(['digito' => '12']);
    }

    public function testCodigoConvenioAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('codigoConvenioBanco');
        $this->dados(['codigoConvenioBanco' => str_repeat('A', 21)]);
    }

    public function testCamposOpcionaisVaziosSaoAceitos(): void
    {
        $d = $this->dados();

        $this->assertSame('', $d->digito);
        $this->assertSame('', $d->digitoAgencia);
        $this->assertSame('', $d->codigoConvenioBanco);
    }

    public function testFromArrayRoteiaPelaValidacao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('agencia');
        DadosBancarioDto::fromArray(['agencia' => '', 'conta' => '123']);
    }
}
