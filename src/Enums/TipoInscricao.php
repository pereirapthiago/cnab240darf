<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Enums;

/**
 * Tipo de inscrição do contribuinte/empresa, conforme o CNAB240.
 *
 * O valor do enum é exatamente o caractere gravado no arquivo (posição de
 * 1 dígito): 1 = CPF, 2 = CNPJ.
 */
enum TipoInscricao: string
{
    case CPF  = '1';
    case CNPJ = '2';

    /**
     * Deduz o tipo a partir da quantidade de dígitos do documento.
     */
    public static function peloTamanho(int $digitos): ?self
    {
        return match ($digitos) {
            11      => self::CPF,
            14      => self::CNPJ,
            default => null,
        };
    }

    public function rotulo(): string
    {
        return $this === self::CPF ? 'CPF' : 'CNPJ';
    }
}
