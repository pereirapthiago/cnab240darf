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

    public function testRazaoSocialAcimaDoLimiteEhTruncada(): void
    {
        $e = $this->empresa(['razaoSocial' => str_repeat('A', 41)]);

        $this->assertSame(str_repeat('A', 30), $e->razaoSocial);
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

    public function testCamposDeEnderecoAcimaDoLimiteSaoTruncados(): void
    {
        $e = $this->empresa([
            'endereco'    => str_repeat('R', 40),
            'numero'      => '1234567',
            'complemento' => str_repeat('C', 20),
            'cidade'      => str_repeat('S', 30),
        ]);

        $this->assertSame(str_repeat('R', 30), $e->endereco);
        $this->assertSame('12345', $e->numero);
        $this->assertSame(str_repeat('C', 15), $e->complemento);
        $this->assertSame(str_repeat('S', 20), $e->cidade);
    }

    public function testTruncamentoNaoCortaCaractereAcentuadoAoMeio(): void
    {
        $e = $this->empresa(['cidade' => str_repeat('S', 19) . 'ÃÃ']);

        $this->assertSame(20, mb_strlen($e->cidade));
        $this->assertSame(str_repeat('S', 19) . 'Ã', $e->cidade);
    }

    public function testCamposDentroDoLimiteNaoSaoAlterados(): void
    {
        $e = $this->empresa(['endereco' => 'AV PAULISTA', 'cidade' => 'SAO PAULO']);

        $this->assertSame('AV PAULISTA', $e->endereco);
        $this->assertSame('SAO PAULO', $e->cidade);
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
