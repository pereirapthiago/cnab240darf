<?php

namespace Atlantic\Cnab240\Helpers;

class UtilHelper
{

    /**
     * Remover Acentuação
     *
     * @param $texto
     * @return string
     */
    static function removerAcentuacao($texto)
    {
        // Converte caracteres acentuados para suas versões sem acento
        $texto = iconv('UTF-8', 'ASCII//TRANSLIT', $texto);

        // Remove outros caracteres especiais como apóstrofos, pontos, vírgulas, etc.
        $texto = preg_replace('/[^a-zA-Z0-9 ]/', '', $texto);

        return $texto;
    }

    /**
     * Corta um texto no limite de posições do campo do layout.
     *
     * Usa mb_substr (caracteres) e não substr (bytes) de propósito: cortar no
     * meio de um caractere multibyte deixaria um byte inválido, e o
     * iconv() de {@see self::removerAcentuacao()} devolve false para UTF-8
     * inválido — o campo viraria string vazia no arquivo.
     *
     * Como a remoção de acentuação acontece depois, na montagem da linha, o
     * corte aqui é por caractere; se algum acento traduzir para mais de um
     * caractere ASCII, o substr final do RemessaAbstract garante o tamanho.
     */
    public static function truncar(string $valor, int $limite): string
    {
        return mb_substr($valor, 0, $limite);
    }
}
