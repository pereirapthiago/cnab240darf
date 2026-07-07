<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

/**
 * Dados cadastrais da empresa pagadora (entrada para geração de remessa).
 */
final readonly class EmpresaDto
{
    public function __construct(
        public string $razaoSocial,
        public string $cnpj,
        public string $endereco = '',
        public string $numero = '',
        public string $bairro = '',
        public string $cep = '',
        public string $complemento = '',
        public string $cidade = '',
        public string $uf = '',
    ) {
    }

    /**
     * Cria a DTO a partir do array legado ($dadosEmpresa['Empresa']).
     *
     * @param array<string, mixed> $dados
     */
    public static function fromArray(array $dados): self
    {
        return new self(
            razaoSocial: (string) ($dados['razaoSocial'] ?? ''),
            cnpj: (string) ($dados['cnpj'] ?? ''),
            endereco: (string) ($dados['endereco'] ?? ''),
            numero: (string) ($dados['numero'] ?? ''),
            bairro: (string) ($dados['bairro'] ?? ''),
            cep: (string) ($dados['cep'] ?? ''),
            complemento: (string) ($dados['complemento'] ?? ''),
            cidade: (string) ($dados['cidade'] ?? ''),
            uf: (string) ($dados['uf'] ?? ''),
        );
    }
}
