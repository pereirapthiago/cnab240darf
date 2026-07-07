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

// Valores monetários em centavos. Ex.: 5000 = R$ 50,00
$dadosLote = [
    new TributoDto(
        cpf: str_pad('11122233396', 14, '0', STR_PAD_RIGHT),
        contribuinte: 'FULANO DE TAL',
        periodoApuracao: '30082024',
        dataVencimento: '30092024',
        dataPagamento: '12092024',
        valorPrincipal: 5000,
        valorTotal: 5000,
        codigoReceita: '0190',
        tipoInscricao: '1',
        referencia: '01A',
    ),
    new TributoDto(
        cpf: str_pad('22233344405', 14, '0', STR_PAD_RIGHT),
        contribuinte: 'CICLANO DE SOUZA',
        periodoApuracao: '30082024',
        dataVencimento: '30092024',
        dataPagamento: '12092024',
        valorPrincipal: 3500,
        valorTotal: 3500,
        codigoReceita: '0190',
        tipoInscricao: '1',
        referencia: '02A',
    ),
];

$fabrica = RemessaFactory::create('itau');
$file = $fabrica->generateFile($dadosEmpresa, 1, $dadosLote);

file_put_contents(__DIR__ . '/00000001.rem', $file);

echo '<pre>';
echo $file;
echo '</pre>';
