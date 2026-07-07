# CNAB240 File Generator

Este projeto é um gerador de arquivos CNAB240 para pagamentos de **DARF**.

## Instalação

Antes de usar o projeto, é necessário instalar as dependências via [Composer](https://getcomposer.org/).

```bash
composer require pereirapthiago/cnab240
```

> A partir da versão atual, a API é baseada em **DTOs** (objetos), não mais em arrays associativos.
> Os dados abaixo são meramente ilustrativos (fictícios).

## Gerando uma remessa
```php
require __DIR__ . '/vendor/autoload.php';

use Atlantic\Cnab240\Dtos\Remessa\DadosBancarioDto;
use Atlantic\Cnab240\Dtos\Remessa\DadosEmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\EmpresaDto;
use Atlantic\Cnab240\Dtos\Remessa\TributoDto;
use Atlantic\Cnab240\Factory\RemessaFactory;

// Dados da empresa e da conta debitada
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
    // Bradesco usa digitoAgencia/digitoConta/codigoConvenioBanco; o Itaú usa apenas agencia/conta/digito
    dadosBancario: new DadosBancarioDto(
        agencia: '1234',
        conta: '56789',
        digito: '0',
    ),
);

$numeroArquivo = 1;

// Tributos do lote. Valores monetários em CENTAVOS (ex.: 250050 = R$ 2.500,50)
$dadosLote = [
    new TributoDto(
        cpf: '11122233396',
        contribuinte: 'FULANO DE TAL',
        periodoApuracao: '30062024',   // DDMMYYYY
        dataVencimento: '30082024',
        dataPagamento: '30092024',
        valorPrincipal: 250050,
        valorTotal: 250050,
        codigoReceita: '0190',
        tipoInscricao: '1',            // 1 = CPF | 2 = CNPJ
        referencia: '01A',
    ),
];

// 'itau' ou 'bradesco'
$fabrica = RemessaFactory::create('itau');
$file = $fabrica->generateFile($dadosEmpresa, $numeroArquivo, $dadosLote);

file_put_contents('CNAB2401.rem', $file);
```

## Lendo um arquivo de retorno (.ret)
```php
use Atlantic\Cnab240\Factory\RemessaReaderFactory;

$retorno = RemessaReaderFactory::create('bradesco')->ler('arquivo.ret');

echo $retorno->tipoArquivo;                 // 'retorno'
echo $retorno->empresa->nome;
foreach ($retorno->pagamentos as $p) {
    echo $p->contribuinte;
    echo $p->numeroAtribuidoEmpresa;        // nº do documento atribuído pela empresa
    echo $p->valorPagamento;                // em reais (float)
    echo $p->status;                        // efetivado | agendado | rejeitado | cancelado | excluido
    echo $p->primeiraOcorrencia()?->descricao;
}

$retorno->pagamentosComSucesso();
$retorno->pagamentosRejeitados();
```

Exemplos completos e executáveis em [`exemplo/`](exemplo/).
