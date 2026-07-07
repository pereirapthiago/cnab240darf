<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Dtos\Remessa;

/**
 * Representa um tributo (DARF) a ser pago em um lote de remessa.
 *
 * Valores monetários são expressos em centavos (inteiro). Ex.: 250050 = R$ 2.500,50.
 * Datas seguem o formato DDMMAAAA.
 *
 * Esta DTO unifica a entrada dos dois bancos: cada gerador mapeia estes campos
 * para os nomes de campo do seu respectivo layout.
 */
final readonly class TributoDto
{
    public function __construct(
        public string $cpf,
        public string $contribuinte,
        public string $periodoApuracao,
        public string $dataVencimento,
        public string $dataPagamento,
        public int $valorPrincipal,
        public int $valorTotal,
        public int $valorJuros = 0,
        public int $valorMulta = 0,
        public string $codigoReceita = '0190',
        public string $identificacaoTributo = '02',
        public string $tipoInscricao = '1',
        public string $referencia = '',
        public string $numeroAtribuidoEmpresa = '',
    ) {
    }

    /**
     * Cria a DTO a partir do array legado de um item de $dadosLotes.
     *
     * @param array<string, mixed> $dados
     */
    public static function fromArray(array $dados): self
    {
        return new self(
            cpf: (string) ($dados['cpf'] ?? ''),
            contribuinte: (string) ($dados['contribuinte'] ?? ''),
            periodoApuracao: (string) ($dados['periodo_apuracao'] ?? ''),
            dataVencimento: (string) ($dados['data_vencimento'] ?? ''),
            dataPagamento: (string) ($dados['data_pagamento'] ?? ''),
            valorPrincipal: (int) ($dados['valor_principal'] ?? 0),
            valorTotal: (int) ($dados['valor_total'] ?? 0),
            valorJuros: (int) ($dados['valor_juros'] ?? 0),
            valorMulta: (int) ($dados['valor_multa'] ?? 0),
            codigoReceita: (string) ($dados['codigo_receita'] ?? '0190'),
            identificacaoTributo: (string) ($dados['identificacao_tributo'] ?? '02'),
            tipoInscricao: (string) ($dados['tipo_inscricao'] ?? '1'),
            referencia: (string) ($dados['referencia'] ?? ''),
            numeroAtribuidoEmpresa: (string) ($dados['numero_atribuido_empresa'] ?? ''),
        );
    }
}
