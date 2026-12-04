<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claude_usage_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            // Formato 'YYYY-MM', no date.
            $table->char('periodo', 7);
            $table->unsignedInteger('llamadas')->default(0);
            // Snapshot del límite al crear la fila: cambios de rol no afectan periodos ya creados.
            $table->unsignedInteger('limite');
            $table->timestamps();

            $table->unique(['usuario_id', 'periodo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claude_usage_counters');
    }
};
