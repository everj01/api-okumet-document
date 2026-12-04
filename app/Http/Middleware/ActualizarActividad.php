<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Alimenta "usuarios en línea" del super admin; usa query builder (no Eloquent) para no disparar observers, throttleado a 1/min.
class ActualizarActividad
{
    private const THROTTLE_SEGUNDOS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario instanceof User
            && (! $usuario->last_activity_at || $usuario->last_activity_at->diffInSeconds(now()) >= self::THROTTLE_SEGUNDOS)
        ) {
            User::whereKey($usuario->id)->update(['last_activity_at' => now()]);
        }

        return $next($request);
    }
}
