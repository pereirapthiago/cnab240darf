<?php

require __DIR__ . '/../../vendor/autoload.php';

use Atlantic\Cnab240\Factory\RemessaReaderFactory;

$reader = RemessaReaderFactory::create('itau');
$retorno = $reader->ler(__DIR__ . '/00000001.rem');

echo '<pre>';
print_r($retorno->toArray());
echo '</pre>';
