<?php

require __DIR__ . '/../../vendor/autoload.php';

use Atlantic\Cnab240\Factory\RemessaReaderFactory;

$reader = RemessaReaderFactory::create('itau');
$retorno = $reader->ler(__DIR__ . '/retorno-exemplo.ret');

echo '<pre>';
print_r($retorno->toArray());
echo '</pre>';
