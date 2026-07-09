<?php

require __DIR__ . '/../../vendor/autoload.php';

use Atlantic\Cnab240\Bancos\Itau\ItauRetornoReader;

/**
 * Exemplo de leitura interpretada de um arquivo de retorno (.ret) do Itaú.
 *
 * Execute:  php exemplo/itau/itau-retorno.php
 */

$retorno = (new ItauRetornoReader())->ler(__DIR__ . '/retorno-exemplo.ret');

echo "Tipo de arquivo : {$retorno->tipoArquivo}</br>";
echo "Empresa         : {$retorno->empresa->nome} (CNPJ {$retorno->empresa->cnpj})</br>";
echo "Agência/Conta   : {$retorno->empresa->agencia} / {$retorno->empresa->conta}-{$retorno->empresa->digitoConta}</br>";
echo 'Total do lote   : R$ ' . number_format($retorno->totais->valorTotal, 2, ',', '.') . "</br>";
echo str_repeat('-', 100) . "</br>";

foreach ($retorno->pagamentos as $pagamento) {
    printf(
        "#%d - ID CARNE %s - %-12s  R$ %12s  [%-10s] %s - %s</br>",
        $pagamento->numeroRegistro,
        $pagamento->numeroAtribuidoEmpresa,
        $pagamento->contribuinte,
        number_format($pagamento->valorPagamento, 2, ',', '.'),
        $pagamento->status,
        $pagamento->primeiraOcorrencia()?->codigo ?? '--',
        $pagamento->primeiraOcorrencia()?->descricao ?? 'Sem ocorrência'
    );
}

echo str_repeat('-', 100) . "</br>";
echo 'Pagamentos com sucesso : ' . count($retorno->pagamentosComSucesso()) . "</br>";
echo 'Pagamentos rejeitados  : ' . count($retorno->pagamentosRejeitados()) . "</br>";

// Também é possível obter a estrutura em array (ex.: para serializar em JSON):
// echo json_encode($retorno, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
