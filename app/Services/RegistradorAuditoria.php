<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

// Único punto de escritura de auditoría. CRUD toma el actor de la request; login/logout requiere actor explícito (sin sesión aún).
class RegistradorAuditoria
{
    public function registrar(
        string $accion,
        string $modulo,
        string $descripcion,
        ?string $actorNombre = null,
        ?string $actorEmail = null,
        ?int $usuarioId = null,
        ?int $tenantId = null,
    ): void {
        $actor = Auth::user();

        Auditoria::create([
            'usuario_id' => $usuarioId ?? ($actor instanceof User ? $actor->id : null),
            'tenant_id' => $tenantId ?? ($actor instanceof User ? $actor->tenant_id : null),
            'actor_nombre' => $actorNombre ?? $actor?->name,
            'actor_email' => $actorEmail ?? $actor?->email,
            'accion' => $accion,
            'modulo' => $modulo,
            'descripcion' => $descripcion,
            'ip' => request()?->ip(),
        ]);
    }
}
