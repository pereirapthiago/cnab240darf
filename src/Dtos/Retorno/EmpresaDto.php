<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Retorno;

use JsonSerializable;

/**
 * Dados da empresa pagadora extraídos do header de arquivo/lote de um retorno.
 */
final readonly class EmpresaDto implements JsonSerializable
{
    public function __construct(
        public string $nome,
        public string $tipoInscricao,
        public string $cnpj,
        public string $codigoConvenioBanco,
        public string $agencia,
        public string $digitoAgencia,
        public string $conta,
        public string $digitoConta,
        public string $endereco,
        public string $numero,
        public string $complemento,
        public string $cidade,
        public string $cep,
        public string $uf,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'nome'                  => $this->nome,
            'tipo_inscricao'        => $this->tipoInscricao,
            'cnpj'                  => $this->cnpj,
            'codigo_convenio_banco' => $this->codigoConvenioBanco,
            'agencia'               => $this->agencia,
            'digito_agencia'        => $this->digitoAgencia,
            'conta'                 => $this->conta,
            'digito_conta'          => $this->digitoConta,
            'endereco'              => $this->endereco,
            'numero'                => $this->numero,
            'complemento'           => $this->complemento,
            'cidade'                => $this->cidade,
            'cep'                   => $this->cep,
            'uf'                    => $this->uf,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
