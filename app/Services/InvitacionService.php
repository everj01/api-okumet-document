<?php

namespace App\Services;

use App\Mail\InvitacionMail;
use App\Models\Invitacion;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitacionService
{
    private const DIAS_VIGENCIA = 7;

    private const SEGUNDOS_ENTRE_REENVIOS = 60;

    public function invitar(User $admin, string $email, int $rolId): Invitacion
    {
        $tenant = $admin->tenant;

        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['Ese correo ya tiene una cuenta en la plataforma.'],
            ]);
        }

        if (Invitacion::where('email', $email)->pendientes()->exists()) {
            throw ValidationException::withMessages([
                'email' => ['Ya hay una invitación pendiente para ese correo.'],
            ]);
        }

        $this->verificarCupo($tenant);

        $tokenCrudo = Str::random(64);

        $invitacion = Invitacion::create([
            'email' => $email,
            'rol_id' => $rolId,
            'token' => hash('sha256', $tokenCrudo),
            'invitado_por' => $admin->id,
            'expira_en' => now()->addDays(self::DIAS_VIGENCIA),
        ]);

        $this->enviarCorreo($invitacion->load('rol'), $tokenCrudo);

        return $invitacion;
    }

    public function reenviar(Invitacion $invitacion): void
    {
        if ($invitacion->aceptada_en !== null) {
            throw ValidationException::withMessages([
                'invitacion' => ['Esta invitación ya fue aceptada.'],
            ]);
        }

        if ($invitacion->updated_at->diffInSeconds(now()) < self::SEGUNDOS_ENTRE_REENVIOS) {
            throw ValidationException::withMessages([
                'invitacion' => ['Espera un momento antes de reenviar de nuevo.'],
            ]);
        }

        $tokenCrudo = Str::random(64);

        $invitacion->update([
            'token' => hash('sha256', $tokenCrudo),
            'expira_en' => now()->addDays(self::DIAS_VIGENCIA),
        ]);

        $this->enviarCorreo($invitacion->load('rol'), $tokenCrudo);
    }

    public function previsualizar(string $token): Invitacion
    {
        $invitacion = $this->buscarVigente($token);

        if (! $invitacion) {
            throw ValidationException::withMessages([
                'token' => ['Este enlace no es válido o ya expiró.'],
            ]);
        }

        return $invitacion->load(['tenant', 'rol']);
    }

    /** @return array{0: User, 1: Invitacion} */
    public function aceptar(string $token, string $name, string $password): array
    {
        $invitacion = $this->buscarVigente($token);

        if (! $invitacion) {
            throw ValidationException::withMessages([
                'token' => ['Este enlace no es válido o ya expiró.'],
            ]);
        }

        if (User::where('email', $invitacion->email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['Ese correo ya tiene una cuenta en la plataforma.'],
            ]);
        }

        $usuario = new User([
            'name' => $name,
            'email' => $invitacion->email,
            'password' => $password,
            'rol_id' => $invitacion->rol_id,
            'activo' => true,
        ]);
        // Asignación directa: BelongsToTenant no puede autoasignarlo sin usuario autenticado en este request.
        $usuario->tenant_id = $invitacion->tenant_id;
        // El link ya es la prueba de que es dueño del correo: no hace falta otro paso de verificación.
        $usuario->email_verified_at = now();
        $usuario->save();

        $invitacion->update(['aceptada_en' => now()]);

        return [$usuario, $invitacion];
    }

    private function verificarCupo(Tenant $tenant): void
    {
        $limite = $tenant->suscripcionActual()?->plan?->limite_usuarios;

        if ($limite === null) {
            return;
        }

        $usuariosActivos = User::where('tenant_id', $tenant->id)->count();
        $invitacionesPendientes = Invitacion::where('tenant_id', $tenant->id)->pendientes()->count();

        if ($usuariosActivos + $invitacionesPendientes >= $limite) {
            throw ValidationException::withMessages([
                'email' => ["Tu plan permite hasta {$limite} usuarios (contando invitaciones pendientes). Cambia de plan para invitar a más gente."],
            ]);
        }
    }

    private function enviarCorreo(Invitacion $invitacion, string $tokenCrudo): void
    {
        $url = sprintf(
            '%s/invitacion/%s',
            rtrim(config('app.frontend_url'), '/'),
            $tokenCrudo,
        );

        Mail::to($invitacion->email)->send(new InvitacionMail($invitacion, $url, self::DIAS_VIGENCIA));
    }

    // Endpoint público sin usuario autenticado: TenantScope no filtra, busca en todos los tenants.
    private function buscarVigente(string $token): ?Invitacion
    {
        return Invitacion::pendientes()
            ->where('token', hash('sha256', $token))
            ->first();
    }
}
