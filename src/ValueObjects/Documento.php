<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\ValueObjects;

use Atlantic\Cnab240\Enums\TipoInscricao;
use Atlantic\Cnab240\Exceptions\ValidacaoException;

/**
 * Documento de inscrição (CPF ou CNPJ) já normalizado e validado.
 *
 * Aceita o documento com ou sem máscara (pontos, traços, barra) e guarda apenas
 * os dígitos. O tipo de inscrição é deduzido pelo tamanho: 11 dígitos = CPF,
 * 14 dígitos = CNPJ. Não valida dígito verificador (fora do escopo do pacote).
 */
final readonly class Documento
{
    private function __construct(
        public string $numero,
        public TipoInscricao $tipoInscricao,
    ) {
    }

    /**
     * Cria a partir de um CPF/CNPJ cru (com ou sem máscara).
     *
     * @throws ValidacaoException se não tiver 11 (CPF) ou 14 (CNPJ) dígitos.
     */
    public static function de(string $valor, string $campo = 'documento'): self
    {
        $digitos = preg_replace('/\D/', '', $valor) ?? '';
        $tipo = TipoInscricao::peloTamanho(strlen($digitos));

        if ($tipo === null) {
            throw ValidacaoException::campo(
                $campo,
                sprintf(
                    'deve conter 11 dígitos (CPF) ou 14 dígitos (CNPJ); recebido %d dígito(s)',
                    strlen($digitos)
                )
            );
        }

        return new self($digitos, $tipo);
    }
}
