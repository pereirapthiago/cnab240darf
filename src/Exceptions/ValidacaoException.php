<?php
declare(strict_types=1);

namespace Atlantic\Cnab240\Exceptions;

use InvalidArgumentException;

/**
 * Erro de validação de um dado de entrada do pacote.
 *
 * Estende {@see InvalidArgumentException} para manter compatibilidade com
 * chamadores que já capturam essa exceção padrão. A mensagem sempre nomeia
 * o campo e a regra violada, permitindo que o serviço consumidor trate o erro
 * sem conhecer as regras internas do layout CNAB.
 */
class ValidacaoException extends InvalidArgumentException
{
    public static function campo(string $campo, string $motivo): self
    {
        return new self(sprintf('Campo "%s" inválido: %s.', $campo, $motivo));
    }
}
