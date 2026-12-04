<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invitacion\AceptarInvitacionRequest;
use App\Http\Requests\Usuario\InvitarUsuarioRequest;
use App\Http\Resources\InvitacionResource;
use App\Http\Resources\UsuarioResource;
use App\Models\Invitacion;
use App\Services\InvitacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class InvitacionController extends Controller
{
    public function __construct(private readonly InvitacionService $invitaciones) {}

    // --- Tenant-facing (admin autenticado) ---

    public function store(InvitarUsuarioRequest $request): JsonResponse
    {
        $invitacion = $this->invitaciones->invitar(
            $request->user(),
            $request->validated('email'),
            $request->validated('rol_id'),
        );

        return (new InvitacionResource($invitacion->load('rol')))->response()->setStatusCode(201);
    }

    public function index(): AnonymousResourceCollection
    {
        $invitaciones = Invitacion::with(['rol', 'invitadoPor'])->pendientes()->latest()->get();

        return InvitacionResource::collection($invitaciones);
    }

    public function destroy(Invitacion $invitacion): JsonResponse
    {
        $invitacion->delete();

        return response()->json(['message' => 'Invitación cancelada.']);
    }

    public function reenviar(Invitacion $invitacion): JsonResponse
    {
        $this->invitaciones->reenviar($invitacion);

        return response()->json(['message' => 'Invitación reenviada.']);
    }

    // --- Públicos (sin sesión: quien recibe la invitación todavía no tiene cuenta) ---

    public function show(string $token): JsonResponse
    {
        $invitacion = $this->invitaciones->previsualizar($token);

        return response()->json([
            'email' => $invitacion->email,
            'tenant' => [
                'nombre_comercial' => $invitacion->tenant->nombre_comercial,
                'logo_url' => $invitacion->tenant->logo_path ? Storage::disk('logos')->url($invitacion->tenant->logo_path) : null,
            ],
            'rol' => ['nombre' => $invitacion->rol->nombre],
        ]);
    }

    public function aceptar(AceptarInvitacionRequest $request, string $token): JsonResponse
    {
        [$usuario] = $this->invitaciones->aceptar(
            $token,
            $request->validated('name'),
            $request->validated('password'),
        );

        return response()->json([
            'token' => $usuario->createToken('okd-web')->plainTextToken,
            'usuario' => new UsuarioResource($usuario->load(['rol', 'tenant'])),
        ]);
    }
}
