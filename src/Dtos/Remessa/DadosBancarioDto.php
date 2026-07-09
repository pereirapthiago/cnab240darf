<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

use Atlantic\Cnab240\Exceptions\ValidacaoException;

/**
 * Dados bancários da conta debitada (entrada para geração de remessa).
 *
 * O construtor valida e normaliza os dados já na construção, falhando no
 * primeiro erro com {@see ValidacaoException}, no mesmo padrão do
 * {@see TributoDto}.
 *
 * São obrigatórios apenas `agencia` e `conta` (usados pelos dois bancos), que
 * têm a máscara removida e ficam apenas com dígitos. Os campos digitoAgencia,
 * digitoConta e codigoConvenioBanco são usados pelo Bradesco; o Itaú utiliza
 * apenas agencia, conta e digito. Por isso os campos específicos são validados
 * por formato somente quando preenchidos.
 */
final readonly class DadosBancarioDto
{
    /** Agência: somente dígitos (máx. 5 posições). */
    public string $agencia;

    /** Conta: somente dígitos (máx. 12 posições). */
    public string $conta;

    /** DAC da agência/conta (Itaú); 1 caractere. */
    public string $digito;

    /** Dígito verificador da agência (Bradesco); 1 caractere. */
    public string $digitoAgencia;

    /** Dígito verificador da conta (Bradesco); 1 caractere. */
    public string $digitoConta;

    /** Código do convênio no banco (Bradesco); máx. 20 caracteres. */
    public string $codigoConvenioBanco;

    /** Nº do documento atribuído pela empresa (máx. 20 caracteres). */
    public string $numeroDocAtribuidoEmpresa;

    public function __construct(
        string $agencia,
        string $conta,
        string $digito = '',
        string $digitoAgencia = '',
        string $digitoConta = '',
        string $codigoConvenioBanco = '',
        string $numeroDocAtribuidoEmpresa = '',
    ) {
        $agencia = preg_replace('/\D/', '', trim($agencia)) ?? '';
        if ($agencia === '') {
            throw ValidacaoException::campo('agencia', 'não pode ser vazio');
        }
        if (strlen($agencia) > 5) {
            throw ValidacaoException::campo('agencia', 'máximo de 5 dígitos');
        }

        $conta = preg_replace('/\D/', '', trim($conta)) ?? '';
        if ($conta === '') {
            throw ValidacaoException::campo('conta', 'não pode ser vazio');
        }
        if (strlen($conta) > 12) {
            throw ValidacaoException::campo('conta', 'máximo de 12 dígitos');
        }

        $digito = trim($digito);
        if (mb_strlen($digito) > 1) {
            throw ValidacaoException::campo('digito', 'máximo de 1 caractere');
        }

        $digitoAgencia = trim($digitoAgencia);
        if (mb_strlen($digitoAgencia) > 1) {
            throw ValidacaoException::campo('digitoAgencia', 'máximo de 1 caractere');
        }

        $digitoConta = trim($digitoConta);
        if (mb_strlen($digitoConta) > 1) {
            throw ValidacaoException::campo('digitoConta', 'máximo de 1 caractere');
        }

        $codigoConvenioBanco = trim($codigoConvenioBanco);
        if (mb_strlen($codigoConvenioBanco) > 20) {
            throw ValidacaoException::campo('codigoConvenioBanco', 'máximo de 20 caracteres');
        }

        $numeroDocAtribuidoEmpresa = trim($numeroDocAtribuidoEmpresa);
        if (mb_strlen($numeroDocAtribuidoEmpresa) > 20) {
            throw ValidacaoException::campo('numeroDocAtribuidoEmpresa', 'máximo de 20 caracteres');
        }

        $this->agencia                   = $agencia;
        $this->conta                     = $conta;
        $this->digito                    = $digito;
        $this->digitoAgencia             = $digitoAgencia;
        $this->digitoConta               = $digitoConta;
        $this->codigoConvenioBanco       = $codigoConvenioBanco;
        $this->numeroDocAtribuidoEmpresa = $numeroDocAtribuidoEmpresa;
    }

    /**
     * Cria a DTO a partir do array legado ($dadosEmpresa['DadosBancario']).
     *
     * Mantém a semântica antiga, mas agora roteia pela mesma validação do
     * construtor.
     *
     * @param array<string, mixed> $dados
     * @throws ValidacaoException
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
