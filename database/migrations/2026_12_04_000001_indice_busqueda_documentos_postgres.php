<?php

use App\Support\EsquemaBd;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * En MySQL el indice FULLTEXT de documentos funciona tal cual. En PostgreSQL hay que
 * cambiarlo por un GIN sobre to_tsvector: en espanol (no en el ingles por defecto de
 * Laravel) y con el texto recortado, porque un tsvector no admite mas de 1 MB
 * (el limite del recorte y su margen estan medidos en EsquemaBd::vectorBusquedaDocumentos()).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! EsquemaBd::esPostgres()) {
            return;
        }

        $tabla = EsquemaBd::tabla('documentos');

        DB::statement('DROP INDEX IF EXISTS "'.$tabla.'_nombre_texto_fulltext"');
        DB::statement('CREATE INDEX "'.$tabla.'_busqueda_gin" ON "'.$tabla.'" USING GIN ('.EsquemaBd::vectorBusquedaDocumentos().')');
    }

    public function down(): void
    {
        if (! EsquemaBd::esPostgres()) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS "'.EsquemaBd::tabla('documentos').'_busqueda_gin"');

        Schema::table('documentos', function (Blueprint $table) {
            $table->fullText(['nombre', 'texto']);
        });
    }
};
