<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

use Atlantic\Cnab240\Enums\TipoInscricao;
use Atlantic\Cnab240\Exceptions\ValidacaoException;
use Atlantic\Cnab240\Helpers\UtilHelper;
use Atlantic\Cnab240\ValueObjects\Documento;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Representa um tributo (DARF) a ser pago em um lote de remessa.
 *
 * O construtor recebe os dados no formato natural do domínio do serviço
 * consumidor e cuida internamente da validação e da conversão para o formato
 * exigido pelo CNAB240:
 *
 *  - Valores monetários entram como **reais** (float, ex.: 1000.28) e são
 *    convertidos e armazenados em **centavos** (int).
 *  - Datas entram como {@see DateTimeInterface} e são armazenadas como
 *    DDMMAAAA.
 *  - O documento (CPF/CNPJ) entra cru (com ou sem máscara); o tipo de inscrição
 *    é deduzido automaticamente pelo tamanho.
 *  - O valor total precisa fechar com principal + juros + multa; caso contrário
 *    o arquivo seria gerado com o valor de pagamento divergente das parcelas.
 *  - `contribuinte` é truncado em 30 caracteres (posições do layout), não
 *    rejeitado: o corte do nome não altera o pagamento.
 *
 * Qualquer dado inválido lança {@see ValidacaoException} já na construção
 * (falha no primeiro erro encontrado), evitando a geração de um arquivo
 * silenciosamente incorreto.
 *
 * As propriedades públicas expõem a forma canônica (centavos/DDMMAAAA) consumida
 * pelos geradores de cada banco.
 */
final readonly class TributoDto
{
    /** Nome do contribuinte truncado em 30 caracteres. */
    public string $contribuinte;

    /** Somente dígitos: 11 (CPF) ou 14 (CNPJ). */
    public string $cpf;

    /** Deduzido a partir do documento. */
    public TipoInscricao $tipoInscricao;

    /** Período de apuração em DDMMAAAA. */
    public string $periodoApuracao;

    /** Data de vencimento em DDMMAAAA. */
    public string $dataVencimento;

    /** Data de pagamento em DDMMAAAA. */
    public string $dataPagamento;

    /** Valor principal em centavos. */
    public int $valorPrincipal;

    /** Valor total a pagar em centavos. */
    public int $valorTotal;

    /** Valor dos juros/encargos em centavos. */
    public int $valorJuros;

    /** Valor da multa em centavos. */
    public int $valorMulta;

    /** Código da receita (até 4 dígitos). */
    public string $codigoReceita;

    /** Identificação do tributo (2 dígitos; 02 = DARF). */
    public string $identificacaoTributo;

    /** Número de referência (até 17 caracteres). */
    public string $referencia;

    /** Nº do documento atribuído pela empresa (até 20 caracteres). */
    public string $numeroAtribuidoEmpresa;

    /** Maior valor representável no campo de 14 posições (centavos). */
    private const MAX_CENTAVOS = 99999999999999;

    /** Posições disponíveis no layout para o nome do contribuinte. */
    private const LIMITE_CONTRIBUINTE = 30;

    public function __construct(
        string $contribuinte,
        string $documento,
        DateTimeInterface $periodoApuracao,
        DateTimeInterface $dataVencimento,
        DateTimeInterface $dataPagamento,
        float $valorPrincipal,
        float $valorTotal,
        float $valorJuros = 0.0,
        float $valorMulta = 0.0,
        string $codigoReceita = '0190',
        string $identificacaoTributo = '02',
        string $referencia = '',
        string $numeroAtribuidoEmpresa = '',
    ) {
        $contribuinte = trim($contribuinte);
        if ($contribuinte === '') {
            throw ValidacaoException::campo('contribuinte', 'não pode ser vazio');
        }
        $contribuinte = UtilHelper::truncar($contribuinte, self::LIMITE_CONTRIBUINTE);

        $documento = Documento::de($documento, 'cpf');

        $codigoReceita = trim($codigoReceita);
        if ($codigoReceita === '' || !ctype_digit($codigoReceita) || strlen($codigoReceita) > 4) {
            throw ValidacaoException::campo('codigoReceita', 'deve ser numérico com até 4 dígitos');
        }

        $identificacaoTributo = trim($identificacaoTributo);
        if (!ctype_digit($identificacaoTributo) || strlen($identificacaoTributo) > 2) {
            throw ValidacaoException::campo('identificacaoTributo', 'deve ser numérico com até 2 dígitos');
        }

        $referencia = trim($referencia);
        if (mb_strlen($referencia) > 17) {
            throw ValidacaoException::campo('referencia', 'máximo de 17 caracteres');
        }

        $numeroAtribuidoEmpresa = trim($numeroAtribuidoEmpresa);
        if (mb_strlen($numeroAtribuidoEmpresa) > 20) {
            throw ValidacaoException::campo('numeroAtribuidoEmpresa', 'máximo de 20 caracteres');
        }

        $this->contribuinte          = $contribuinte;
        $this->cpf                   = $documento->numero;
        $this->tipoInscricao         = $documento->tipoInscricao;
        $this->periodoApuracao       = $periodoApuracao->format('dmY');
        $this->dataVencimento        = $dataVencimento->format('dmY');
        $this->dataPagamento         = $dataPagamento->format('dmY');
        $this->valorPrincipal        = self::reaisParaCentavos($valorPrincipal, 'valorPrincipal');
        $this->valorTotal            = self::reaisParaCentavos($valorTotal, 'valorTotal');
        $this->valorJuros            = self::reaisParaCentavos($valorJuros, 'valorJuros');
        $this->valorMulta            = self::reaisParaCentavos($valorMulta, 'valorMulta');
        $this->codigoReceita         = $codigoReceita;
        $this->identificacaoTributo  = $identificacaoTributo;
        $this->referencia            = $referencia;
        $this->numeroAtribuidoEmpresa = $numeroAtribuidoEmpresa;

        self::validarComposicaoDoValorTotal(
            $this->valorPrincipal,
            $this->valorJuros,
            $this->valorMulta,
            $this->valorTotal,
        );
    }

    /**
     * Garante que o valor total do DARF fecha com a soma de suas parcelas.
     *
     * O banco rejeita (ou debita valor divergente do informado) quando o campo
     * de valor do pagamento não corresponde a principal + juros + multa. A
     * comparação é feita em centavos (int), portanto é exata.
     *
     * @throws ValidacaoException
     */
    private static function validarComposicaoDoValorTotal(
        int $valorPrincipal,
        int $valorJuros,
        int $valorMulta,
        int $valorTotal,
    ): void {
        $soma = $valorPrincipal + $valorJuros + $valorMulta;

        if ($soma === $valorTotal) {
            return;
        }

        throw ValidacaoException::campo('valorTotal', sprintf(
            'deve ser igual a valorPrincipal + valorJuros + valorMulta '
            . '(%s + %s + %s = %s, informado %s)',
            self::formatarReais($valorPrincipal),
            self::formatarReais($valorJuros),
            self::formatarReais($valorMulta),
            self::formatarReais($soma),
            self::formatarReais($valorTotal),
        ));
    }

    /** Formata centavos como reais para uso nas mensagens de erro. */
    private static function formatarReais(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '.');
    }

    /**
     * Converte um valor em reais (float) para centavos (int), validando faixa.
     *
     * @throws ValidacaoException
     */
    private static function reaisParaCentavos(float $reais, string $campo): int
    {
        if (is_nan($reais) || is_infinite($reais)) {
            throw ValidacaoException::campo($campo, 'valor monetário inválido');
        }
        if ($reais < 0) {
            throw ValidacaoException::campo($campo, 'não pode ser negativo');
        }

        $centavos = (int) round($reais * 100);

        if ($centavos > self::MAX_CENTAVOS) {
            throw ValidacaoException::campo($campo, 'excede o máximo de 14 dígitos (R$ 999.999.999.999,99)');
        }

        return $centavos;
    }

    /**
     * Cria a DTO a partir do array legado de um item de $dadosLotes.
     *
     * Mantém a semântica antiga (valores em centavos e datas DDMMAAAA), mas
     * agora roteia pela mesma validação do construtor.
     *
     * @param array<string, mixed> $dados
     * @throws ValidacaoException
     */
    public static function fromArray(array $dados): self
    {
        return new self(
            contribuinte:           (string) ($dados['contribuinte'] ?? ''),
            documento:              (string) ($dados['cpf'] ?? ''),
            periodoApuracao:        self::dataLegado((string) ($dados['periodo_apuracao'] ?? ''), 'periodo_apuracao'),
            dataVencimento:         self::dataLegado((string) ($dados['data_vencimento'] ?? ''), 'data_vencimento'),
            dataPagamento:          self::dataLegado((string) ($dados['data_pagamento'] ?? ''), 'data_pagamento'),
            valorPrincipal:         ((int) ($dados['valor_principal'] ?? 0)) / 100,
            valorTotal:             ((int) ($dados['valor_total'] ?? 0)) / 100,
            valorJuros:             ((int) ($dados['valor_juros'] ?? 0)) / 100,
            valorMulta:             ((int) ($dados['valor_multa'] ?? 0)) / 100,
            codigoReceita:          (string) ($dados['codigo_receita'] ?? '0190'),
            identificacaoTributo:   (string) ($dados['identificacao_tributo'] ?? '02'),
            referencia:             (string) ($dados['referencia'] ?? ''),
            numeroAtribuidoEmpresa: (string) ($dados['numero_atribuido_empresa'] ?? ''),
        );
    }

    /**
     * Interpreta uma data legada em DDMMAAAA.
     *
     * @throws ValidacaoException
     */
    private static function dataLegado(string $ddmmaaaa, string $campo): DateTimeImmutable
    {
        $data = DateTimeImmutable::createFromFormat('!dmY', $ddmmaaaa);

        if ($data === false || $data->format('dmY') !== $ddmmaaaa) {
            throw ValidacaoException::campo($campo, sprintf('data inválida (esperado DDMMAAAA): "%s"', $ddmmaaaa));
        }

        return $data;
    }
}
