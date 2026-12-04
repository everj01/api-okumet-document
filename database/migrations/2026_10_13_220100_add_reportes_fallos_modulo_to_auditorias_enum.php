<?php

use App\Support\EsquemaBd;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const VIEJAS = [
        'auth', 'clientes', 'expedientes', 'documentos', 'usuarios',
        'eventos', 'exportaciones', 'reportes', 'sistema_admin',
    ];

    private const NUEVAS = [...self::VIEJAS, 'reportes_fallos'];

    public function up(): void
    {
        EsquemaBd::redefinirEnum('auditorias', 'modulo', self::NUEVAS);
    }

    public function down(): void
    {
        EsquemaBd::redefinirEnum('auditorias', 'modulo', self::VIEJAS);
    }
};
