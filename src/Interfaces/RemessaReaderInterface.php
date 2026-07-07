<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Interfaces;

use Atlantic\Cnab240\Dtos\Retorno\RetornoArquivoDto;

interface RemessaReaderInterface
{
    /**
     * Lê e interpreta um arquivo de retorno (.ret), devolvendo os objetos de domínio.
     *
     * @param string $caminhoArquivo Caminho do arquivo a ser lido.
     */
    public function ler(string $caminhoArquivo): RetornoArquivoDto;
}
