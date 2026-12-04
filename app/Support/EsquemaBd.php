<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cambios de esquema sin equivalente en el Blueprint de Laravel, que se escriben
 * distinto en MySQL y en PostgreSQL (Supabase). Las migraciones los usan para
 * poder correr en los dos motores durante la transicion.
 */
class EsquemaBd
{
    public static function esPostgres(): bool
    {
        return Schema::getConnection()->getDriverName() === 'pgsql';
    }

    /** Nombre real de la tabla, con el prefijo configurado (DB_PREFIX). */
    public static function tabla(string $nombre): string
    {
        return Schema::getConnection()->getTablePrefix().$nombre;
    }

    /**
     * Redefine los valores admitidos por una columna de tipo "enum".
     * MySQL usa ENUM nativo; en PostgreSQL, $table->enum() genera varchar + CHECK,
     * asi que aca se reemplaza ese CHECK.
     *
     * @param  list<string>  $valores
     */
    public static function redefinirEnum(string $tabla, string $columna, array $valores, ?string $porDefecto = null): void
    {
        $tabla = self::tabla($tabla);
        $lista = (new Collection($valores))
            ->map(fn (string $valor) => "'".str_replace("'", "''", $valor)."'")
            ->implode(', ');

        if (! self::esPostgres()) {
            $default = $porDefecto === null ? '' : " DEFAULT '{$porDefecto}'";

            DB::statement("ALTER TABLE `{$tabla}` MODIFY COLUMN `{$columna}` ENUM({$lista}) NOT NULL{$default}");

            return;
        }

        foreach (self::checksDeColumna($tabla, $columna) as $nombre) {
            DB::statement("ALTER TABLE \"{$tabla}\" DROP CONSTRAINT \"{$nombre}\"");
        }

        DB::statement("ALTER TABLE \"{$tabla}\" ADD CONSTRAINT \"{$tabla}_{$columna}_check\" CHECK (\"{$columna}\"::text IN ({$lista}))");
        DB::statement("ALTER TABLE \"{$tabla}\" ALTER COLUMN \"{$columna}\" SET NOT NULL");

        if ($porDefecto !== null) {
            DB::statement("ALTER TABLE \"{$tabla}\" ALTER COLUMN \"{$columna}\" SET DEFAULT '{$porDefecto}'");
        }
    }

    /**
     * Hace una columna nullable (o la vuelve obligatoria) sin tocar sus llaves foraneas.
     * $tipoMysql es la definicion que MySQL exige repetir en el MODIFY (ej. 'BIGINT UNSIGNED').
     */
    public static function cambiarNulabilidad(string $tabla, string $columna, bool $nullable, string $tipoMysql): void
    {
        $tabla = self::tabla($tabla);

        if (self::esPostgres()) {
            $accion = $nullable ? 'DROP NOT NULL' : 'SET NOT NULL';

            DB::statement("ALTER TABLE \"{$tabla}\" ALTER COLUMN \"{$columna}\" {$accion}");

            return;
        }

        $nulo = $nullable ? 'NULL' : 'NOT NULL';

        DB::statement("ALTER TABLE `{$tabla}` MODIFY `{$columna}` {$tipoMysql} {$nulo}");
    }

    /** Expresion SQL para extraer el anio de una columna de fecha. */
    public static function anioDe(string $columna): string
    {
        return self::esPostgres()
            ? "EXTRACT(YEAR FROM {$columna})"
            : "YEAR({$columna})";
    }

    /** Expresion SQL que formatea una columna de fecha como 'YYYY-MM'. */
    public static function periodoMensualDe(string $columna): string
    {
        return self::esPostgres()
            ? "TO_CHAR({$columna}, 'YYYY-MM')"
            : "DATE_FORMAT({$columna}, '%Y-%m')";
    }

    /**
     * Esquema donde viven las extensiones de PostgreSQL (en Supabase es 'extensions').
     * Hace falta calificarlas: el search_path de la conexion solo incluye el esquema del proyecto.
     */
    public static function esquemaExtensiones(): string
    {
        return (string) config('database.esquema_extensiones', 'extensions');
    }

    /**
     * Expresion tsvector para la busqueda de documentos en PostgreSQL.
     *
     * Debe ser identica en el indice GIN y en el WHERE, o el indice no se usa.
     *
     * El recorte es obligatorio: un tsvector no puede pasar de 1 MB y el INSERT del
     * documento falla si se supera. Medido contra Supabase con el peor caso posible
     * (palabras de 4 letras, todas distintas): 400 000 caracteres dejan solo un 3 % de
     * margen, 300 000 dejan un 28 %. Los documentos mas largos se indexan hasta ahi;
     * el nombre del archivo se busca aparte y siempre completo.
     */
    public static function vectorBusquedaDocumentos(): string
    {
        return "to_tsvector('spanish', left(coalesce(\"nombre\", '') || ' ' || coalesce(\"texto\", ''), 300000))";
    }

    /** CHECK constraints de PostgreSQL que afectan a una columna. @return list<string> */
    private static function checksDeColumna(string $tabla, string $columna): array
    {
        $filas = DB::select(
            'SELECT c.conname
             FROM pg_constraint c
             JOIN pg_class t ON t.oid = c.conrelid
             JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY (c.conkey)
             WHERE c.contype = \'c\' AND pg_table_is_visible(t.oid) AND t.relname = ? AND a.attname = ?',
            [$tabla, $columna]
        );

        return array_values(array_map(fn (object $fila) => $fila->conname, $filas));
    }
}
