<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // cliente_id ya no es obligatorio en BD: expedientes de SINOE no tienen cliente aún (se vincula después); la creación manual sigue validándolo vía StoreExpedienteRequest.
        Schema::table('expedientes', function (Blueprint $table) {
            $table->dropForeign(['cliente_id']);
        });

        Schema::table('expedientes', function (Blueprint $table) {
            $table->foreignId('cliente_id')->nullable()->change();
        });

        Schema::table('expedientes', function (Blueprint $table) {
            $table->foreign('cliente_id')->references('id')->on('clientes')->nullOnDelete();

            $table->enum('origen', ['manual', 'sinoe'])->default('manual')->after('descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('expedientes', function (Blueprint $table) {
            $table->dropColumn('origen');
            $table->dropForeign(['cliente_id']);
        });

        Schema::table('expedientes', function (Blueprint $table) {
            $table->foreignId('cliente_id')->nullable(false)->change();
        });

        Schema::table('expedientes', function (Blueprint $table) {
            $table->foreign('cliente_id')->references('id')->on('clientes')->cascadeOnDelete();
        });
    }
};
