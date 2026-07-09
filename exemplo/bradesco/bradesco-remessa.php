<?php

require __DIR__ . '/../../vendor/autoload.php';

use Atlantic\Cnab240\Dtos\Remessa\DadosBancarioDto;
use Atlantic\Cnab240\Dtos\Remessa\DadosEmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\EmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\TributoDto;
use Atlantic\Cnab240\Factory\RemessaFactory;

/**
 * Exemplo de geração de arquivo de remessa (.rem) do Bradesco (DARF / Segmento N).
 * Dados meramente ilustrativos (fictícios).
 *
 * Execute:  php exemplo/bradesco/bradesco-remessa.php
 */

$dadosEmpresa = new DadosEmpresaDto(
    empresa: new EmpresaDto(
        razaoSocial: 'EMPRESA EXEMPLO LTDA',
        cnpj: '11222333000181',
        endereco: 'RUA EXEMPLO',
        numero: '100',
        bairro: 'CENTRO',
        cep: '01001000',
        complemento: 'SALA 1',
        cidade: 'SAO PAULO',
        uf: 'SP',
    ),
    dadosBancario: new DadosBancarioDto(
        agencia: '1234',
        conta: '56789',
        digitoAgencia: '5',
        digitoConta: '0',
        codigoConvenioBanco: '000123',
    ),
);

$numeroArquivo = 1;

// Valores monetários em reais (float). Ex.: 12592.17 = R$ 12.592,17
$dadosLote = [
    new TributoDto(
        contribuinte: 'FULANO DE TAL',
        documento: '11122233396',
        periodoApuracao: new DateTimeImmutable('2026-01-30'),
        dataVencimento: new DateTimeImmutable('2026-02-27'),
        dataPagamento: new DateTimeImmutable('2026-07-07'),
        valorPrincipal: 12592.17,
        valorTotal: 12592.17,
        numeroAtribuidoEmpresa: '0001',
    ),
    new TributoDto(
        contribuinte: 'CICLANO DE SOUZA',
        documento: '22233344405',
        periodoApuracao: new DateTimeImmutable('2026-01-30'),
        dataVencimento: new DateTimeImmutable('2026-02-27'),
        dataPagamento: new DateTimeImmutable('2026-07-07'),
        valorPrincipal: 9756.67,
        valorTotal: 9756.67,
        numeroAtribuidoEmpresa: '0002',
    ),
    new TributoDto(
        contribuinte: 'BELTRANO OLIVEIRA',
        documento: '33344455514',
        periodoApuracao: new DateTimeImmutable('2026-01-30'),
        dataVencimento: new DateTimeImmutable('2026-02-27'),
        dataPagamento: new DateTimeImmutable('2026-07-07'),
        valorPrincipal: 11854.44,
        valorTotal: 11854.44,
        numeroAtribuidoEmpresa: '0003',
    ),
];

$fabrica = RemessaFactory::create('bradesco');
$file = $fabrica->generateFile($dadosEmpresa, $numeroArquivo, $dadosLote);

file_put_contents(__DIR__ . '/bradesco.rem', $file);

echo '<pre>';
echo $file;
echo '</pre>';
