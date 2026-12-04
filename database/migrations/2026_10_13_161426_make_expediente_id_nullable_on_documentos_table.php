<?php

use App\Support\EsquemaBd;
use Illuminate\Database\Migrations\Migration;

// ->nullable()->change() reescribiria la columna y su FK: se cambia solo la nulabilidad.
return new class extends Migration
{
    public function up(): void
    {
        EsquemaBd::cambiarNulabilidad('documentos', 'expediente_id', true, 'BIGINT UNSIGNED');
    }

    public function down(): void
    {
        // Revertir solo es seguro sin documentos huerfanos (expediente_id NULL).
        EsquemaBd::cambiarNulabilidad('documentos', 'expediente_id', false, 'BIGINT UNSIGNED');
    }
};
