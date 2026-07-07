<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Retorno;

use JsonSerializable;

/**
 * Totais consolidados dos trailers de lote e de arquivo.
 */
final readonly class TotaisDto implements JsonSerializable
{
    public function __construct(
        public int $quantidadeRegistros,
        public float $valorTotal,
        public int $quantidadeLotes,
        public int $quantidadeRegistrosArquivo,
    ) {
    }

    /**
     * @return array{quantidade_registros: int, valor_total: float, quantidade_lotes: int, quantidade_registros_arquivo: int}
     */
    public function toArray(): array
    {
        return [
            'quantidade_registros'         => $this->quantidadeRegistros,
            'valor_total'                  => $this->valorTotal,
            'quantidade_lotes'             => $this->quantidadeLotes,
            'quantidade_registros_arquivo' => $this->quantidadeRegistrosArquivo,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
