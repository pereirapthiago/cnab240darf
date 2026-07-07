<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

/**
 * Dados bancários da conta debitada (entrada para geração de remessa).
 *
 * Os campos digitoAgencia, digitoConta e codigoConvenioBanco são usados
 * pelo Bradesco; o Itaú utiliza apenas agencia, conta e digito.
 */
final readonly class DadosBancarioDto
{
    public function __construct(
        public string $agencia,
        public string $conta,
        public string $digito = '',
        public string $digitoAgencia = '',
        public string $digitoConta = '',
        public string $codigoConvenioBanco = '',
        public string $numeroDocAtribuidoEmpresa = '',
    ) {
    }

    /**
     * Cria a DTO a partir do array legado ($dadosEmpresa['DadosBancario']).
     *
     * @param array<string, mixed> $dados
     */
    public static function fromArray(array $dados): self
    {
        return new self(
            agencia: (string) ($dados['agencia'] ?? ''),
            conta: (string) ($dados['conta'] ?? ''),
            digito: (string) ($dados['digito'] ?? ''),
            digitoAgencia: (string) ($dados['digito_agencia'] ?? ''),
            digitoConta: (string) ($dados['digito_conta'] ?? ''),
            codigoConvenioBanco: (string) ($dados['codigo_convenio_banco'] ?? ''),
            numeroDocAtribuidoEmpresa: (string) ($dados['numero_doc_atribuido_empresa'] ?? ''),
        );
    }
}
