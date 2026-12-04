<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Consentimiento de acceso a ODA; una vez en true no se vuelve a pedir.
            $table->boolean('confirmar_oda')->default(false)->after('abogado_habilitado');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('confirmar_oda');
        });
    }
};
