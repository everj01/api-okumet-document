<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitacion extends Model
{
    use BelongsToTenant, HasUuid;

    protected $table = 'invitaciones';

    protected $fillable = ['email', 'rol_id', 'token', 'invitado_por', 'expira_en', 'aceptada_en'];

    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
            'aceptada_en' => 'datetime',
        ];
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    public function invitadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invitado_por');
    }

    public function scopePendientes(Builder $query): void
    {
        $query->whereNull('aceptada_en')->where('expira_en', '>=', now());
    }
}
