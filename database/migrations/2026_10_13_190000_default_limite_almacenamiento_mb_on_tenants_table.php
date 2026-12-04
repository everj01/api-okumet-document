<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Default temporal mientras no hay planes/suscripciones; null sigue valiendo como "sin límite".
    private const LIMITE_MB_POR_DEFECTO = 2048;

    public function up(): void
    {
        $tabla = DB::getTablePrefix().'tenants';

        DB::statement("ALTER TABLE {$tabla} ALTER COLUMN limite_almacenamiento_mb SET DEFAULT ".self::LIMITE_MB_POR_DEFECTO);

        DB::table('tenants')
            ->whereNull('limite_almacenamiento_mb')
            ->update(['limite_almacenamiento_mb' => self::LIMITE_MB_POR_DEFECTO]);
    }

    public function down(): void
    {
        $tabla = DB::getTablePrefix().'tenants';

        DB::statement("ALTER TABLE {$tabla} ALTER COLUMN limite_almacenamiento_mb DROP DEFAULT");
    }
};
