<?php

use Atlantic\Cnab240\Dtos\Remessa\EmpresaDto;
use Atlantic\Cnab240\Enums\TipoInscricao;
use Atlantic\Cnab240\Exceptions\ValidacaoException;
use PHPUnit\Framework\TestCase;

class EmpresaDtoTest extends TestCase
{
    private function empresa(array $overrides = []): EmpresaDto
    {
        $base = [
            'razaoSocial' => 'EMPRESA EXEMPLO LTDA',
            'cnpj'        => '11222333000181',
        ];

        return new EmpresaDto(...array_merge($base, $overrides));
    }

    public function testNormalizaDocumentoComMascaraEDeduzTipoInscricao(): void
    {
        $e = $this->empresa(['cnpj' => '11.222.333/0001-81']);

        $this->assertSame('11222333000181', $e->cnpj);
        $this->assertSame(TipoInscricao::CNPJ, $e->tipoInscricao);
    }

    public function testAceitaCpfNaContaDebitada(): void
    {
        $e = $this->empresa(['cnpj' => '111.222.333-96']);

        $this->assertSame('11122233396', $e->cnpj);
        $this->assertSame(TipoInscricao::CPF, $e->tipoInscricao);
    }

    public function testRazaoSocialVaziaLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('razaoSocial');
        $this->empresa(['razaoSocial' => '   ']);
    }

    public function testRazaoSocialAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('razaoSocial');
        $this->empresa(['razaoSocial' => str_repeat('A', 31)]);
    }

    public function testDocumentoInvalidoLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('cnpj');
        $this->empresa(['cnpj' => '123']);
    }

    public function testCepComMascaraEhNormalizado(): void
    {
        $e = $this->empresa(['cep' => '01310-100']);

        $this->assertSame('01310100', $e->cep);
    }

    public function testCepComTamanhoInvalidoLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('cep');
        $this->empresa(['cep' => '12345']);
    }

    public function testUfEhNormalizadaParaMaiuscula(): void
    {
        $e = $this->empresa(['uf' => 'sp']);

        $this->assertSame('SP', $e->uf);
    }

    public function testUfInvalidaLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('uf');
        $this->empresa(['uf' => 'S1']);
    }

    public function testEnderecoAcimaDoLimiteLancaExcecao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('endereco');
        $this->empresa(['endereco' => str_repeat('A', 31)]);
    }

    public function testCamposOpcionaisVaziosSaoAceitos(): void
    {
        $e = $this->empresa();

        $this->assertSame('', $e->endereco);
        $this->assertSame('', $e->cep);
        $this->assertSame('', $e->uf);
    }

    public function testFromArrayRoteiaPelaValidacao(): void
    {
        $this->expectException(ValidacaoException::class);
        $this->expectExceptionMessage('cnpj');
        EmpresaDto::fromArray(['razaoSocial' => 'EMPRESA', 'cnpj' => '']);
    }
}
