<?php

namespace App\Observers\Auditoria;

use Illuminate\Database\Eloquent\Model;

class InvitacionAuditoriaObserver extends AuditoriaObserverBase
{
    protected function modulo(): string
    {
        return 'usuarios';
    }

    protected function etiqueta(Model $modelo): string
    {
        return "una invitación para {$modelo->email}";
    }
}
