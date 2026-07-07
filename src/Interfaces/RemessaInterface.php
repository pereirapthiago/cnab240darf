<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Interfaces;

use Atlantic\Cnab240\Dtos\Remessa\DadosEmpresaDto;

interface RemessaInterface
{
    /**
     * Gera o arquivo de remessa completo.
     *
     * @param DadosEmpresaDto $dadosEmpresa Dados da empresa e da conta debitada.
     * @param int $numeroArquivo Número sequencial do arquivo.
     * @param \Atlantic\Cnab240\Dtos\Remessa\TributoDto[] $dadosLotes Tributos a pagar.
     * @return string Conteúdo do arquivo (240 chars/linha, CRLF).
     */
    public function generateFile(DadosEmpresaDto $dadosEmpresa, int $numeroArquivo, array $dadosLotes): string;
}
