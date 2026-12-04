<?php

use App\Support\EsquemaBd;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const VIEJAS = [
        'login', 'login_fallido', 'logout', 'creado', 'actualizado',
        'eliminado', 'exportacion', 'reporte', 'super_admin',
    ];

    private const NUEVAS = [...self::VIEJAS, 'password_olvidada', 'password_restablecida'];

    public function up(): void
    {
        EsquemaBd::redefinirEnum('auditorias', 'accion', self::NUEVAS);
    }

    public function down(): void
    {
        EsquemaBd::redefinirEnum('auditorias', 'accion', self::VIEJAS);
    }
};
