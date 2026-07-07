<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Retorno;

use JsonSerializable;

/**
 * Representa um pagamento de tributo (Segmento N / DARF) já interpretado.
 */
final readonly class PagamentoDto implements JsonSerializable
{
    /**
     * @param OcorrenciaDto[] $ocorrencias
     */
    public function __construct(
        public int $numeroRegistro,
        public string $numeroAtribuidoEmpresa,
        public string $numeroAtribuidoBanco,
        public string $contribuinte,
        public string $codigoReceita,
        public string $tipoInscricao,
        public string $inscricaoContribuinte,
        public ?string $periodoApuracao,
        public string $referencia,
        public ?string $dataVencimento,
        public ?string $dataPagamento,
        public float $valorPrincipal,
        public float $valorMulta,
        public float $valorJuros,
        public float $valorPagamento,
        public array $ocorrencias,
        public string $status,
        public bool $sucesso,
    ) {
    }

    /**
     * Retorna a primeira ocorrência do pagamento (a mais relevante), se houver.
     */
    public function primeiraOcorrencia(): ?OcorrenciaDto
    {
        return $this->ocorrencias[0] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'numero_registro'          => $this->numeroRegistro,
            'numero_atribuido_empresa' => $this->numeroAtribuidoEmpresa,
            'numero_atribuido_banco'   => $this->numeroAtribuidoBanco,
            'contribuinte'           => $this->contribuinte,
            'codigo_receita'         => $this->codigoReceita,
            'tipo_inscricao'         => $this->tipoInscricao,
            'inscricao_contribuinte' => $this->inscricaoContribuinte,
            'periodo_apuracao'       => $this->periodoApuracao,
            'referencia'             => $this->referencia,
            'data_vencimento'        => $this->dataVencimento,
            'data_pagamento'         => $this->dataPagamento,
            'valor_principal'        => $this->valorPrincipal,
            'valor_multa'            => $this->valorMulta,
            'valor_juros'            => $this->valorJuros,
            'valor_pagamento'        => $this->valorPagamento,
            'ocorrencias'            => array_map(fn (OcorrenciaDto $o) => $o->toArray(), $this->ocorrencias),
            'status'                 => $this->status,
            'sucesso'                => $this->sucesso,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
