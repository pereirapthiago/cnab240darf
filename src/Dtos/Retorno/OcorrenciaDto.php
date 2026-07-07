<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Retorno;

use JsonSerializable;

/**
 * Representa uma ocorrência de retorno (tabela G059) já decodificada.
 */
final readonly class OcorrenciaDto implements JsonSerializable
{
    public function __construct(
        public string $codigo,
        public string $descricao,
        public string $status,
    ) {
    }

    /**
     * @return array{codigo: string, descricao: string, status: string}
     */
    public function toArray(): array
    {
        return [
            'codigo'    => $this->codigo,
            'descricao' => $this->descricao,
            'status'    => $this->status,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
