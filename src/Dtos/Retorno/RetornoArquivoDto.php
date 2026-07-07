<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Retorno;

use JsonSerializable;

/**
 * Estrutura de domínio completa de um arquivo de retorno (.ret) interpretado.
 */
final readonly class RetornoArquivoDto implements JsonSerializable
{
    /**
     * @param PagamentoDto[] $pagamentos
     */
    public function __construct(
        public string $tipoArquivo,
        public EmpresaDto $empresa,
        public LoteDto $lote,
        public array $pagamentos,
        public TotaisDto $totais,
    ) {
    }

    public function ehRetorno(): bool
    {
        return $this->tipoArquivo === 'retorno';
    }

    /**
     * @return PagamentoDto[]
     */
    public function pagamentosComSucesso(): array
    {
        return array_values(array_filter($this->pagamentos, fn (PagamentoDto $p) => $p->sucesso));
    }

    /**
     * @return PagamentoDto[]
     */
    public function pagamentosRejeitados(): array
    {
        return array_values(array_filter($this->pagamentos, fn (PagamentoDto $p) => !$p->sucesso));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tipo_arquivo' => $this->tipoArquivo,
            'empresa'      => $this->empresa->toArray(),
            'lote'         => $this->lote->toArray(),
            'pagamentos'   => array_map(fn (PagamentoDto $p) => $p->toArray(), $this->pagamentos),
            'totais'       => $this->totais->toArray(),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
