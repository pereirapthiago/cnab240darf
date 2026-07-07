<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Helpers;

/**
 * Decodificador da tabela G059 - "Códigos das Ocorrências para Retorno/Remessa"
 * do layout MULTIPAG CNAB240 do Bradesco.
 *
 * O campo de ocorrências ocupa as posições 231-240 (10 caracteres) dos registros
 * de detalhe/trailer e pode conter até 5 ocorrências, cada uma com 2 dígitos.
 */
class OcorrenciaBradescoHelper
{
    public const STATUS_EFETIVADO   = 'efetivado';
    public const STATUS_AGENDADO    = 'agendado';
    public const STATUS_CANCELADO   = 'cancelado';
    public const STATUS_EXCLUIDO    = 'excluido';
    public const STATUS_REJEITADO   = 'rejeitado';
    public const STATUS_DESCONHECIDO = 'desconhecido';

    /**
     * Mapa código => descrição, conforme tabela G059 do manual.
     *
     * @var array<string, string>
     */
    private const OCORRENCIAS = [
        '00' => 'Crédito ou Débito Efetivado',
        '01' => 'Insuficiência de Fundos - Débito Não Efetuado',
        '02' => 'Crédito ou Débito Cancelado pelo Pagador/Credor',
        '03' => 'Débito Autorizado pela Agência - Efetuado',
        'AA' => 'Controle Inválido',
        'AB' => 'Tipo de Operação Inválido',
        'AC' => 'Tipo de Serviço Inválido',
        'AD' => 'Forma de Lançamento Inválida',
        'AE' => 'Tipo/Número de Inscrição Inválido',
        'AF' => 'Código de Convênio Inválido',
        'AG' => 'Agência/Conta Corrente/DV Inválido',
        'AH' => 'Nº Sequencial do Registro no Lote Inválido',
        'AI' => 'Código de Segmento de Detalhe Inválido',
        'AJ' => 'Tipo de Movimento Inválido',
        'AK' => 'Código da Câmara de Compensação do Banco Favorecido/Depositário Inválido',
        'AL' => 'Código do Banco Favorecido Inoperante nesta data ou Depositário Inválido',
        'AM' => 'Agência Mantenedora da Conta Corrente do Favorecido Inválida',
        'AN' => 'Conta Corrente/DV do Favorecido Inválido',
        'AO' => 'Nome do Favorecido Não Informado',
        'AP' => 'Data Lançamento Inválido',
        'AQ' => 'Tipo/Quantidade da Moeda Inválido',
        'AR' => 'Valor do Lançamento Inválido',
        'AT' => 'Tipo/Número de Inscrição do Favorecido Inválido',
        'AU' => 'Logradouro do Favorecido Não Informado',
        'AV' => 'Nº do Local do Favorecido Não Informado',
        'AW' => 'Cidade do Favorecido Não Informada',
        'AX' => 'CEP/Complemento do Favorecido Inválido',
        'AY' => 'Sigla do Estado do Favorecido Inválida',
        'AZ' => 'Código/Nome do Banco Depositário Inválido',
        'BA' => 'Código/Nome da Agência Depositária Não Informado',
        'BB' => 'Seu Número Inválido',
        'BC' => 'Nosso Número Inválido',
        'BD' => 'Inclusão Efetuada com Sucesso',
        'BE' => 'Alteração Efetuada com Sucesso',
        'BF' => 'Exclusão Efetuada com Sucesso',
        'BG' => 'Agência/Conta Impedida Legalmente',
        'BH' => 'Empresa não pagou salário',
        'BI' => 'Falecimento do mutuário',
        'BJ' => 'Empresa não enviou remessa do mutuário',
        'BK' => 'Empresa não enviou remessa no vencimento',
        'BL' => 'Valor da parcela inválida',
        'BM' => 'Identificação do contrato inválida',
        'BN' => 'Operação de Consignação Incluída com Sucesso',
        'BO' => 'Operação de Consignação Alterada com Sucesso',
        'BP' => 'Operação de Consignação Excluída com Sucesso',
        'BQ' => 'Operação de Consignação Liquidada com Sucesso',
        'CA' => 'Código de Barras - Código do Banco Inválido',
        'CB' => 'Código de Barras - Código da Moeda Inválido',
        'CC' => 'Código de Barras - Dígito Verificador Geral Inválido',
        'CD' => 'Código de Barras - Valor do Título Divergente/Inválido',
        'CE' => 'Código de Barras - Campo Livre Inválido',
        'CF' => 'Valor do Documento Inválido',
        'CG' => 'Valor do Abatimento Inválido',
        'CH' => 'Valor do Desconto Inválido',
        'CI' => 'Valor de Mora Inválido',
        'CJ' => 'Valor da Multa Inválido',
        'CK' => 'Valor do IR Inválido',
        'CL' => 'Valor do ISS Inválido',
        'CM' => 'Valor do IOF Inválido',
        'CN' => 'Valor de Outras Deduções Inválido',
        'CO' => 'Valor de Outros Acréscimos Inválido',
        'CP' => 'Valor do INSS Inválido',
        'HA' => 'Lote Não Aceito',
        'HB' => 'Inscrição da Empresa Inválida para o Contrato',
        'HC' => 'Convênio com a Empresa Inexistente/Inválido para o Contrato',
        'HD' => 'Agência/Conta Corrente da Empresa Inexistente/Inválido para o Contrato',
        'HE' => 'Tipo de Serviço Inválido para o Contrato',
        'HF' => 'Conta Corrente da Empresa com Saldo Insuficiente',
        'HG' => 'Lote de Serviço Fora de Sequência',
        'HH' => 'Lote de Serviço Inválido',
        'HI' => 'Arquivo não aceito',
        'HJ' => 'Tipo de Registro Inválido',
    ];

    /**
     * Códigos que representam sucesso (pagamento efetivamente liquidado).
     *
     * @var array<int, string>
     */
    private const CODIGOS_EFETIVADOS = ['00', '03'];

    /**
     * Códigos que representam agendamento/alteração aceitos (ainda não liquidados).
     *
     * @var array<int, string>
     */
    private const CODIGOS_AGENDADOS = ['BD', 'BE', 'BN', 'BO', 'BQ'];

    /**
     * Códigos de cancelamento.
     *
     * @var array<int, string>
     */
    private const CODIGOS_CANCELADOS = ['02'];

    /**
     * Códigos de exclusão bem-sucedida.
     *
     * @var array<int, string>
     */
    private const CODIGOS_EXCLUIDOS = ['BF', 'BP'];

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
     * Divide o campo de ocorrências (10 caracteres, até 5 códigos de 2 dígitos)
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
