<?php

namespace App\Mail;

use App\Models\Invitacion;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class InvitacionMail extends Mailable
{
    use Queueable, SerializesModels;

    private const ROLES_LEGIBLES = [
        'admin' => 'Administrador',
        'abogado' => 'Abogado',
        'asistente' => 'Asistente',
    ];

    public function __construct(
        public Invitacion $invitacion,
        public string $url,
        public int $diasVigencia,
    ) {}

    public function build(): self
    {
        $tenant = $this->invitacion->tenant;
        $rolNombre = $this->invitacion->rol->nombre;

        return $this->subject("Te invitaron a unirte a {$tenant->nombre_comercial}")
            ->view('emails.invitacion')
            ->with([
                'url' => $this->url,
                'nombreNegocio' => $tenant->nombre_comercial,
                'rolLegible' => self::ROLES_LEGIBLES[$rolNombre] ?? ucfirst($rolNombre),
                'diasVigencia' => $this->diasVigencia,
                'logoUrl' => $tenant->logo_path ? Storage::disk('logos')->url($tenant->logo_path) : null,
            ]);
    }
}
