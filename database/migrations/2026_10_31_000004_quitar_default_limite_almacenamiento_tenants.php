<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // El límite por defecto ahora viene del plan; esta columna vuelve a ser solo excepción manual.
    private const LIMITE_MB_POR_DEFECTO_ANTERIOR = 2048;

    public function up(): void
    {
        $tabla = DB::getTablePrefix().'tenants';

        DB::statement("ALTER TABLE {$tabla} ALTER COLUMN limite_almacenamiento_mb DROP DEFAULT");

        // Seguro limpiar: ningún tenant tiene aún un override manual real.
        DB::table('tenants')
            ->where('limite_almacenamiento_mb', self::LIMITE_MB_POR_DEFECTO_ANTERIOR)
            ->update(['limite_almacenamiento_mb' => null]);
    }

    public function down(): void
    {
        $tabla = DB::getTablePrefix().'tenants';

        DB::statement("ALTER TABLE {$tabla} ALTER COLUMN limite_almacenamiento_mb SET DEFAULT ".self::LIMITE_MB_POR_DEFECTO_ANTERIOR);
    }
};
