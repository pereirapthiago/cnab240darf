<?php

require __DIR__ . '/../../vendor/autoload.php';

use Atlantic\Cnab240\Dtos\Remessa\DadosBancarioDto;
use Atlantic\Cnab240\Dtos\Remessa\DadosEmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\EmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\TributoDto;
use Atlantic\Cnab240\Factory\RemessaFactory;

/**
 * Exemplo de geração de arquivo de remessa (.rem) do Itaú (DARF / Segmento N).
 * Dados meramente ilustrativos (fictícios).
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
        digito: '0',
        numeroDocAtribuidoEmpresa: '000001',
    ),
);

// Valores monetários em reais (float). Ex.: 50.00 = R$ 50,00 (convertido para
// centavos internamente). Datas como DateTimeInterface; o tipo de inscrição
// (CPF/CNPJ) é deduzido pelo documento.
$dadosLote = [
    new TributoDto(
        contribuinte: 'FULANO DE TAL',
        documento: '11122233396',
        periodoApuracao: new DateTimeImmutable('2024-08-30'),
        dataVencimento: new DateTimeImmutable('2024-09-30'),
        dataPagamento: new DateTimeImmutable('2024-09-12'),
        valorPrincipal: 50.00,
        valorTotal: 50.00,
        codigoReceita: '0190',
        referencia: '01',
    ),
    new TributoDto(
        contribuinte: 'CICLANO DE SOUZA',
        documento: '22233344405',
        periodoApuracao: new DateTimeImmutable('2024-08-30'),
        dataVencimento: new DateTimeImmutable('2024-09-30'),
        dataPagamento: new DateTimeImmutable('2024-09-12'),
        valorPrincipal: 35.00,
        valorTotal: 35.00,
        codigoReceita: '0190',
        referencia: '02',
    ),
];

$fabrica = RemessaFactory::create('itau');
$file = $fabrica->generateFile($dadosEmpresa, 1, $dadosLote);

file_put_contents(__DIR__ . '/00000001.rem', $file);

echo '<pre>';
echo $file;
echo '</pre>';
