<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitaciones', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('email', 150);
            $table->foreignId('rol_id')->constrained('roles');
            // Hash sha256 del token; el valor real solo viaja en el link del correo, nunca en BD.
            $table->string('token', 64)->unique();
            $table->foreignId('invitado_por')->constrained('users')->cascadeOnDelete();
            $table->timestamp('expira_en');
            $table->timestamp('aceptada_en')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitaciones');
    }
};
