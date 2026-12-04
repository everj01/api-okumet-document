<?php

namespace App\Services;

use App\Events\NotificacionCreada;
use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

// Único punto que crea y emite notificaciones en tiempo real para cualquier parte del sistema.
class Notificador
{
    public function enviar(User $usuario, string $tipo, string $titulo, string $mensaje, array $data = []): Notificacion
    {
        $notificacion = Notificacion::create([
            'usuario_id' => $usuario->id,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'data' => $data,
        ]);

        // Notificación ya guardada: si Reverb falla, se ve al refrescar en vez de perderse.
        try {
            broadcast(new NotificacionCreada($notificacion));
        } catch (Throwable $e) {
            Log::warning('notificacion.broadcast_fallo', ['notificacion_id' => $notificacion->id, 'mensaje' => $e->getMessage()]);
        }

        return $notificacion;
    }
}
