<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Bloquea el tenant con suscripción vencida; login/logout/estado-suscripción quedan fuera para no perder la sesión.
class EnsureTenantActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario instanceof User && $usuario->tenant?->estaBloqueado()) {
            return response()->json([
                'message' => 'Tu suscripción venció. Renueva tu plan para seguir usando la plataforma.',
                'bloqueado' => true,
            ], 402);
        }

        return $next($request);
    }
}
