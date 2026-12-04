<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * Coincidencia parcial de texto, igual en los dos motores.
 *
 * En MySQL la colacion utf8mb4_unicode_ci hace que LIKE ignore mayusculas y tildes.
 * PostgreSQL no tiene equivalente usable con LIKE (las colaciones no deterministas
 * de ICU no admiten patrones), asi que se resuelve con ILIKE + unaccent().
 */
class BusquedaTexto
{
    public static function aplicar(Builder $query, string $columna, string $texto): void
    {
        self::agregar($query, $columna, $texto, 'and');
    }

    public static function oAplicar(Builder $query, string $columna, string $texto): void
    {
        self::agregar($query, $columna, $texto, 'or');
    }

    private static function agregar(Builder $query, string $columna, string $texto, string $booleano): void
    {
        $patron = "%{$texto}%";

        if (! EsquemaBd::esPostgres()) {
            $booleano === 'or'
                ? $query->orWhereLike($columna, $patron)
                : $query->whereLike($columna, $patron);

            return;
        }

        $unaccent = EsquemaBd::esquemaExtensiones().'.unaccent';
        $sql = "{$unaccent}(\"{$columna}\"::text) ILIKE {$unaccent}(?)";

        $booleano === 'or'
            ? $query->orWhereRaw($sql, [$patron])
            : $query->whereRaw($sql, [$patron]);
    }
}
