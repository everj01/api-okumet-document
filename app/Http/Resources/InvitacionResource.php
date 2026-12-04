<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvitacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'email' => $this->email,
            'rol' => $this->whenLoaded('rol', fn () => [
                'id' => $this->rol->id,
                'nombre' => $this->rol->nombre,
            ]),
            'invitado_por' => $this->whenLoaded('invitadoPor', fn () => $this->invitadoPor->name),
            'expira_en' => $this->expira_en?->toDateTimeString(),
            'creado_en' => $this->created_at?->toDateTimeString(),
        ];
    }
}
