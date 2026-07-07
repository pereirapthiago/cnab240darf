<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

/**
 * Agrega os dados da empresa e os dados bancários necessários para gerar a remessa.
 * Substitui o antigo array ['Empresa' => [...], 'DadosBancario' => [...]].
 */
final readonly class DadosEmpresaDto
{
    public function __construct(
        public EmpresaDto $empresa,
        public DadosBancarioDto $dadosBancario,
    ) {
    }

    /**
     * Cria a DTO a partir do array legado ($dadosEmpresa).
     *
     * @param array<string, mixed> $dados
     */
    public static function fromArray(array $dados): self
    {
        return new self(
            empresa: EmpresaDto::fromArray($dados['Empresa'] ?? []),
            dadosBancario: DadosBancarioDto::fromArray($dados['DadosBancario'] ?? []),
        );
    }
}
