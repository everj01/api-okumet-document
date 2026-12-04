<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Resumen liviano para que la extensión reconcilie qué ya está sincronizado, sin cliente/abogado/historial.
class SinoeExpedienteResumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'codigo' => $this->codigo,
            'titulo' => $this->titulo,
            'documentos_count' => $this->whenCounted('documentos'),
            'numeros_notificacion' => $this->whenLoaded(
                'documentos',
                fn () => $this->documentos->pluck('numero_notificacion')->filter()->values()
            ),
        ];
    }
}
