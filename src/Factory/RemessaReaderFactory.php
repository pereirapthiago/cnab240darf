<?php

namespace Atlantic\Cnab240\Factory;

use Atlantic\Cnab240\Bancos\Bradesco\BradescoRetornoReader;
use Atlantic\Cnab240\Bancos\Itau\ItauRetornoReader;
use Atlantic\Cnab240\Interfaces\RemessaReaderInterface;


class RemessaReaderFactory
{
    /**
     * @param string $bank
     * @return RemessaReaderInterface
     * @throws \InvalidArgumentException
     */
    public static function create(string $bank): RemessaReaderInterface
    {
        return match ($bank) {
            'itau'     => new ItauRetornoReader(),
            'bradesco' => new BradescoRetornoReader(),
            default    => throw new \InvalidArgumentException("Banco não suportado: {$bank}"),
        };
    }
}
