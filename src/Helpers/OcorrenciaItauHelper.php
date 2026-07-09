<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Helpers;

/**
 * Decodificador da tabela de "Ocorrências" (NOTA 8) do manual técnico
 * SISPAG CNAB240 do Itaú (código 341) - maio/2022.
 *
 * Diferente do Bradesco (tabela FEBRABAN G059), o Itaú possui codificação
 * própria para as ocorrências. O campo ocupa as posições 231-240 (10 caracteres)
 * dos registros de detalhe/trailer e pode conter até 5 ocorrências, cada uma
 * com 2 caracteres.
 *
 * A API pública espelha a de {@see OcorrenciaBradescoHelper} para permitir que
 * o {@see \Atlantic\Cnab240\Leitura\RetornoReaderAbstract} escolha o decodificador
 * conforme o banco, sem alterar o comportamento dos demais.
 */
class OcorrenciaItauHelper
{
    public const STATUS_EFETIVADO    = 'efetivado';
    public const STATUS_AGENDADO     = 'agendado';
    public const STATUS_CANCELADO    = 'cancelado';
    public const STATUS_EXCLUIDO     = 'excluido';
    public const STATUS_REJEITADO    = 'rejeitado';
    public const STATUS_DESCONHECIDO = 'desconhecido';

    /**
     * Mapa código => descrição, conforme NOTA 8 do manual (maio/2022).
     *
     * @var array<string, string>
     */
    private const OCORRENCIAS = [
        '00' => 'Pagamento Efetuado',
        'AE' => 'Data de Pagamento Alterada',
        'AG' => 'Número do Lote Inválido',
        'AH' => 'Número Sequencial do Registro no Lote Inválido',
        'AI' => 'Produto Demonstrativo de Pagamento Não Contratado',
        'AJ' => 'Tipo de Movimento Inválido',
        'AL' => 'Código do Banco Favorecido Inválido',
        'AM' => 'Agência do Favorecido Inválida',
        'AN' => 'Conta Corrente do Favorecido Inválida',
        'AO' => 'Nome do Favorecido Inválido',
        'AP' => 'Data de Pagamento / Data de Validade / Hora de Lançamento / Arrecadação / Apuração Inválida',
        'AQ' => 'Quantidade de Registros Maior que 999999',
        'AR' => 'Valor Arrecadado / Lançamento Inválido',
        'BC' => 'Nosso Número Inválido',
        'BD' => 'Pagamento Agendado',
        'BE' => 'Pagamento Agendado com Forma Alterada para OP',
        'BI' => 'CNPJ / CPF do Favorecido no Segmento J-52 ou B Inválido / Documento Favorecido Inválido PIX',
        'BL' => 'Valor da Parcela Inválido',
        'CD' => 'CNPJ / CPF Informado Divergente do Cadastrado',
        'CE' => 'Pagamento Cancelado',
        'CF' => 'Valor do Documento Inválido / Valor Divergente do QR Code',
        'CG' => 'Valor do Abatimento Inválido',
        'CH' => 'Valor do Desconto Inválido',
        'CI' => 'CNPJ / CPF / Identificador / Inscrição Estadual / Inscrição no CAD / ICMS Inválido',
        'CJ' => 'Valor da Multa Inválido',
        'CK' => 'Tipo de Inscrição Inválida',
        'CL' => 'Valor do INSS Inválido',
        'CM' => 'Valor do COFINS Inválido',
        'CN' => 'Conta Não Cadastrada',
        'CO' => 'Valor de Outras Entidades Inválido',
        'CP' => 'Confirmação de OP Cumprida',
        'CQ' => 'Soma das Faturas Difere do Pagamento',
        'CR' => 'Valor do CSLL Inválido',
        'CS' => 'Data de Vencimento da Fatura Inválida',
        'DA' => 'Número de Dependentes Salário Família Inválido',
        'DB' => 'Número de Horas Semanais Inválido',
        'DC' => 'Salário de Contribuição INSS Inválido',
        'DD' => 'Salário de Contribuição FGTS Inválido',
        'DE' => 'Valor Total dos Proventos Inválido',
        'DF' => 'Valor Total dos Descontos Inválido',
        'DG' => 'Valor Líquido Não Numérico',
        'DH' => 'Valor Líquido Informado Difere do Calculado',
        'DI' => 'Valor do Salário-Base Inválido',
        'DJ' => 'Base de Cálculo IRRF Inválida',
        'DK' => 'Base de Cálculo FGTS Inválida',
        'DL' => 'Forma de Pagamento Incompatível com Holerite',
        'DM' => 'E-mail do Favorecido Inválido',
        'DV' => 'DOC / TED Devolvido pelo Banco Favorecido',
        'D0' => 'Finalidade do Holerite Inválida',
        'D1' => 'Mês de Competência do Holerite Inválido',
        'D2' => 'Dia da Competência do Holerite Inválido',
        'D3' => 'Centro de Custo Inválido',
        'D4' => 'Campo Numérico da Funcional Inválido',
        'D5' => 'Data Início de Férias Não Numérica',
        'D6' => 'Data Início de Férias Inconsistente',
        'D7' => 'Data Fim de Férias Não Numérico',
        'D8' => 'Data Fim de Férias Inconsistente',
        'D9' => 'Número de Dependentes IR Inválido',
        'EM' => 'Confirmação de OP Emitida',
        'EX' => 'Devolução de OP Não Sacada pelo Favorecido',
        'E0' => 'Tipo de Movimento Holerite Inválido',
        'E1' => 'Valor 01 do Holerite / Informe Inválido',
        'E2' => 'Valor 02 do Holerite / Informe Inválido',
        'E3' => 'Valor 03 do Holerite / Informe Inválido',
        'E4' => 'Valor 04 do Holerite / Informe Inválido',
        'FC' => 'Pagamento Efetuado através de Financiamento Compror',
        'FD' => 'Pagamento Efetuado através de Financiamento Descompror',
        'HA' => 'Erro no Lote',
        'HM' => 'Erro no Registro Header de Arquivo',
        'IB' => 'Valor do Documento Inválido',
        'IC' => 'Valor do Abatimento Inválido',
        'ID' => 'Valor do Desconto Inválido',
        'IE' => 'Valor da Mora Inválido',
        'IF' => 'Valor da Multa Inválido',
        'IG' => 'Valor da Dedução Inválido',
        'IH' => 'Valor do Acréscimo Inválido',
        'II' => 'Data de Vencimento Inválida / QR Code Expirado',
        'IJ' => 'Competência / Período Referência / Parcela Inválida',
        'IK' => 'Tributo Não Liquidável via SISPAG ou Não Conveniado com Itaú',
        'IL' => 'Código de Pagamento / Empresa / Receita Inválido',
        'IM' => 'Tipo x Forma Não Compatível',
        'IN' => 'Banco / Agência Não Cadastrados',
        'IO' => 'DAC / Valor / Competência / Identificador do Lacre Inválido / Identificação do QR Code Inválido',
        'IP' => 'DAC do Código de Barras Inválido / Erro na Validação do QR Code',
        'IQ' => 'Dívida Ativa ou Número de Etiqueta Inválido',
        'IR' => 'Pagamento Alterado',
        'IS' => 'Concessionária Não Conveniada com Itaú',
        'IT' => 'Valor do Tributo Inválido',
        'IU' => 'Valor da Receita Bruta Acumulada Inválido',
        'IV' => 'Número do Documento Origem / Referência Inválido',
        'IX' => 'Código do Produto Inválido',
        'LA' => 'Data de Pagamento de um Lote Alterada',
        'LC' => 'Lote de Pagamentos Cancelado',
        'NA' => 'Pagamento Cancelado por Falta de Autorização',
        'NB' => 'Identificação do Tributo Inválida',
        'NC' => 'Exercício (Ano Base) Inválido',
        'ND' => 'Código RENAVAM Não Encontrado / Inválido',
        'NE' => 'UF Inválida',
        'NF' => 'Código do Município Inválido',
        'NG' => 'Placa Inválida',
        'NH' => 'Opção / Parcela de Pagamento Inválida',
        'NI' => 'Tributo Já Foi Pago ou Está Vencido',
        'NR' => 'Operação Não Realizada',
        'PD' => 'Aquisição Confirmada (Risco Sacado)',
        'RJ' => 'Registro Rejeitado - Conta em Processo de Abertura ou Bloqueada',
        'RS' => 'Pagamento Disponível para Antecipação no Risco Sacado - Modalidade Risco Sacado Pós Autorizado',
        'SS' => 'Pagamento Cancelado por Insuficiência de Saldo / Limite Diário de Pagto Excedido',
        'TA' => 'Lote Não Aceito - Totais do Lote com Diferença',
        'TI' => 'Titularidade Inválida',
        'X1' => 'Forma Incompatível com Layout 010',
        'X2' => 'Número da Nota Fiscal Inválido',
        'X3' => 'Identificador de NF / CNPJ Inválido',
        'X4' => 'Forma 32 Inválida',
    ];

    /**
     * Códigos que representam pagamento efetivamente liquidado/confirmado.
     *
     * @var array<int, string>
     */
    private const CODIGOS_EFETIVADOS = ['00', 'CP', 'EM', 'FC', 'FD', 'PD'];

    /**
     * Códigos que representam agendamento/alteração aceitos (ainda não liquidados).
     *
     * @var array<int, string>
     */
    private const CODIGOS_AGENDADOS = ['BD', 'BE', 'AE', 'IR', 'LA', 'RS'];

    /**
     * Códigos de cancelamento.
     *
     * @var array<int, string>
     */
    private const CODIGOS_CANCELADOS = ['CE', 'LC', 'NA', 'SS'];

    /**
     * Códigos de exclusão bem-sucedida (o Itaú não define códigos específicos).
     *
     * @var array<int, string>
     */
    private const CODIGOS_EXCLUIDOS = [];

    /**
     * Retorna a descrição de um código de ocorrência.
     */
    public static function descrever(string $codigo): string
    {
        $codigo = strtoupper(trim($codigo));

        return self::OCORRENCIAS[$codigo] ?? 'Ocorrência não catalogada (' . $codigo . ')';
    }

    /**
     * Classifica um único código em um dos status de negócio.
     */
    public static function statusDoCodigo(string $codigo): string
    {
        $codigo = strtoupper(trim($codigo));

        if ($codigo === '') {
            return self::STATUS_DESCONHECIDO;
        }
        if (in_array($codigo, self::CODIGOS_EFETIVADOS, true)) {
            return self::STATUS_EFETIVADO;
        }
        if (in_array($codigo, self::CODIGOS_AGENDADOS, true)) {
            return self::STATUS_AGENDADO;
        }
        if (in_array($codigo, self::CODIGOS_CANCELADOS, true)) {
            return self::STATUS_CANCELADO;
        }
        if (in_array($codigo, self::CODIGOS_EXCLUIDOS, true)) {
            return self::STATUS_EXCLUIDO;
        }

        // Qualquer outro código catalogado representa erro/rejeição.
        return isset(self::OCORRENCIAS[$codigo]) ? self::STATUS_REJEITADO : self::STATUS_DESCONHECIDO;
    }

    /**
     * Divide o campo de ocorrências (10 caracteres, até 5 códigos de 2 caracteres)
     * e retorna a lista decodificada.
     *
     * @return array<int, array{codigo: string, descricao: string, status: string}>
     */
    public static function parseCampo(string $campo): array
    {
        $ocorrencias = [];

        foreach (str_split($campo, 2) as $codigo) {
            $codigo = strtoupper(trim($codigo));

            if ($codigo === '') {
                continue;
            }

            $ocorrencias[] = [
                'codigo'    => $codigo,
                'descricao' => self::descrever($codigo),
                'status'    => self::statusDoCodigo($codigo),
            ];
        }

        return $ocorrencias;
    }

    /**
     * Consolida uma lista de status em um único status de negócio,
     * respeitando a precedência: efetivado > agendado > cancelado > excluido > rejeitado.
     *
     * @param array<int, string> $statuses
     */
    public static function statusConsolidado(array $statuses): string
    {
        if ($statuses === []) {
            return self::STATUS_DESCONHECIDO;
        }

        $precedencia = [
            self::STATUS_EFETIVADO,
            self::STATUS_AGENDADO,
            self::STATUS_CANCELADO,
            self::STATUS_EXCLUIDO,
            self::STATUS_REJEITADO,
        ];

        foreach ($precedencia as $status) {
            if (in_array($status, $statuses, true)) {
                return $status;
            }
        }

        return self::STATUS_DESCONHECIDO;
    }
}
