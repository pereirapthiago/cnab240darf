<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Retorno;

use JsonSerializable;

/**
 * Dados de identificação do lote (header de lote de um retorno).
 */
final readonly class LoteDto implements JsonSerializable
{
    public function __construct(
        public string $codigoLote,
        public string $tipoServico,
        public string $formaLancamento,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'codigo_lote'      => $this->codigoLote,
            'tipo_servico'     => $this->tipoServico,
            'forma_lancamento' => $this->formaLancamento,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
