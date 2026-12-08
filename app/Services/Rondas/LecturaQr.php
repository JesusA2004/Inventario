<?php

namespace App\Services\Rondas;

/**
 * Interpreta el texto leído de una etiqueta. Acepta la URL pública que
 * imprime la etiqueta (…/a/{public_id}), el ULID crudo o, como respaldo de
 * captura manual, el código interno del activo.
 */
final class LecturaQr
{
    public const LONGITUD_MAXIMA = 500;

    public static function normalizar(string $valor): string
    {
        return mb_substr(trim($valor), 0, self::LONGITUD_MAXIMA);
    }

    /**
     * Devuelve el identificador candidato o null si el texto no se parece a
     * nada que pueda corresponder a un activo.
     */
    public static function extraer(string $valor): ?string
    {
        $valor = trim($valor);

        if ($valor === '') {
            return null;
        }

        if (preg_match('~/a/([^/?#\s]+)~', $valor, $coincidencia) === 1) {
            return $coincidencia[1];
        }

        // ULID (26) o cualquier código alfanumérico razonable (código interno).
        if (preg_match('~^[A-Za-z0-9][A-Za-z0-9._\-/]{1,49}$~', $valor) === 1) {
            return $valor;
        }

        return null;
    }

    public static function pareceUrl(string $valor): bool
    {
        return str_contains($valor, '/a/');
    }
}
