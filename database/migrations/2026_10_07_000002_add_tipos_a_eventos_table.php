<?php

use App\Support\EsquemaBd;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TIPOS_ANTERIORES = ['audiencia', 'vencimiento', 'reunion', 'otro'];

    private const TIPOS_NUEVOS = [
        'audiencia', 'vencimiento', 'reunion', 'otro',
        'plazo_absolver', 'plazo_apelar', 'actuacion_prueba',
        'sentencia_1_instancia', 'sentencia_2_instancia',
    ];

    public function up(): void
    {
        EsquemaBd::redefinirEnum('eventos', 'tipo', self::TIPOS_NUEVOS, 'audiencia');
    }

    public function down(): void
    {
        // Antes de volver al enum corto, cualquier evento con un tipo nuevo pasa a 'otro' para no romper el down().
        DB::table('eventos')->whereNotIn('tipo', self::TIPOS_ANTERIORES)->update(['tipo' => 'otro']);

        EsquemaBd::redefinirEnum('eventos', 'tipo', self::TIPOS_ANTERIORES, 'audiencia');
    }
};
