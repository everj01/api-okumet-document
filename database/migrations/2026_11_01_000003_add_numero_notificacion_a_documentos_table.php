<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos', function (Blueprint $table) {
            // Id de la notificación SINOE que generó el documento; único por usuario.
            $table->string('numero_notificacion', 50)->nullable()->after('subido_por');
            $table->unique(['subido_por', 'numero_notificacion']);
        });
    }

    public function down(): void
    {
        Schema::table('documentos', function (Blueprint $table) {
            $table->dropUnique(['subido_por', 'numero_notificacion']);
            $table->dropColumn('numero_notificacion');
        });
    }
};
