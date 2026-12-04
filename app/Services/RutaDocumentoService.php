<?php

namespace App\Services;

use Carbon\Carbon;

// Único lugar que decide la carpeta de un documento en el disco 'documentos' (solo subidas nuevas).
class RutaDocumentoService
{
    public function carpetaHuerfano(?Carbon $fecha = null): string
    {
        $fecha ??= now();

        return "huerfanos/{$fecha->format('Y')}/{$fecha->format('m')}";
    }

    public function carpetaExpediente(int $expedienteId, ?Carbon $fecha = null): string
    {
        $fecha ??= now();

        return "expedientes/{$fecha->format('Y')}/{$fecha->format('m')}/{$expedienteId}";
    }

    public function carpetaSinoe(?Carbon $fecha = null): string
    {
        $fecha ??= now();

        return "sinoe/{$fecha->format('Y')}/{$fecha->format('m')}";
    }
}
