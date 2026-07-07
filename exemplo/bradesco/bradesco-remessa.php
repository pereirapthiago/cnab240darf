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

// Valores monetários em centavos. Ex.: 1259217 = R$ 12.592,17
$dadosLote = [
    new TributoDto(
        numeroAtribuidoEmpresa: '0001',
        contribuinte: 'FULANO DE TAL',
        dataPagamento: '07072026',
        valorTotal: 1259217,
        cpf: '11122233396',
        periodoApuracao: '30012026',
        referencia: '',
        valorPrincipal: 1259217,
        valorMulta: 0,
        valorJuros: 0,
        dataVencimento: '27022026',
    ),
    new TributoDto(
        numeroAtribuidoEmpresa: '0002',
        contribuinte: 'CICLANO DE SOUZA',
        dataPagamento: '07072026',
        valorTotal: 975667,
        cpf: '22233344405',
        periodoApuracao: '30012026',
        referencia: '',
        valorPrincipal: 975667,
        valorMulta: 0,
        valorJuros: 0,
        dataVencimento: '27022026',
    ),
    new TributoDto(
        numeroAtribuidoEmpresa: '0003',
        contribuinte: 'BELTRANO OLIVEIRA',
        dataPagamento: '07072026',
        valorTotal: 1185444,
        cpf: '33344455514',
        periodoApuracao: '30012026',
        referencia: '',
        valorPrincipal: 1185444,
        valorMulta: 0,
        valorJuros: 0,
        dataVencimento: '27022026',
    ),
];

$fabrica = RemessaFactory::create('bradesco');
$file = $fabrica->generateFile($dadosEmpresa, $numeroArquivo, $dadosLote);

file_put_contents(__DIR__ . '/bradesco.rem', $file);

echo '<pre>';
echo $file;
echo '</pre>';
