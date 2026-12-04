<?php

namespace App\Services;

use App\Models\Documento;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use Illuminate\Validation\ValidationException;

// Calcula el almacenamiento vía SUM en caliente (sin contador aparte); hard delete mantiene el SUM exacto.
class AlmacenamientoService
{
    private const BYTES_POR_MB = 1024 * 1024;

    /**
     * @throws ValidationException si el tenant tiene límite y los bytes entrantes lo superarían.
     */
    public function verificarEspacioPara(Tenant $tenant, int $bytesEntrantes, string $campo): void
    {
        $limiteMb = $this->limiteMb($tenant);

        if ($limiteMb === null) {
            return;
        }

        $limiteBytes = $limiteMb * self::BYTES_POR_MB;
        $usadoBytes = $this->usadoBytes($tenant);

        if ($usadoBytes + $bytesEntrantes > $limiteBytes) {
            $restanteMb = max(0, floor(($limiteBytes - $usadoBytes) / self::BYTES_POR_MB));

            throw ValidationException::withMessages([
                $campo => ["No hay espacio de almacenamiento suficiente: quedan {$restanteMb} MB de {$limiteMb} MB disponibles."],
            ]);
        }
    }

    /**
     * @return array{usado_mb: float, limite_mb: int|null, restante_mb: float|null}
     */
    public function estado(Tenant $tenant): array
    {
        $usadoMb = round($this->usadoBytes($tenant) / self::BYTES_POR_MB, 2);
        $limiteMb = $this->limiteMb($tenant);

        return [
            'usado_mb' => $usadoMb,
            'limite_mb' => $limiteMb,
            'restante_mb' => $limiteMb === null ? null : max(0, round($limiteMb - $usadoMb, 2)),
        ];
    }

    // limite_almacenamiento_mb es excepción manual; si no está, el límite viene del plan activo.
    private function limiteMb(Tenant $tenant): ?int
    {
        return $tenant->limite_almacenamiento_mb ?? $tenant->suscripcionActual()?->plan?->limite_almacenamiento_mb;
    }

    private function usadoBytes(Tenant $tenant): int
    {
        return (int) Documento::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->sum('tamano');
    }
}
