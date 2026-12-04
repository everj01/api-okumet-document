<?php

use App\Support\EsquemaBd;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const VIEJAS = [
        'login', 'login_fallido', 'logout', 'creado', 'actualizado',
        'eliminado', 'exportacion', 'reporte', 'super_admin',
        'password_olvidada', 'password_restablecida',
    ];

    private const NUEVAS = [...self::VIEJAS, 'resuelto'];

    public function up(): void
    {
        EsquemaBd::redefinirEnum('auditorias', 'accion', self::NUEVAS);
    }

    public function down(): void
    {
        EsquemaBd::redefinirEnum('auditorias', 'accion', self::VIEJAS);
    }
};
