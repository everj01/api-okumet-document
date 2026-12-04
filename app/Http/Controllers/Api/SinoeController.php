<?php

namespace App\Http\Controllers\Api;

use App\Events\ExpedienteActualizado;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expediente\SincronizarSinoeRequest;
use App\Http\Resources\ExpedienteResource;
use App\Http\Resources\SinoeExpedienteResumenResource;
use App\Http\Resources\UsuarioResource;
use App\Models\Documento;
use App\Models\Expediente;
use App\Services\AlmacenamientoService;
use App\Services\RutaDocumentoService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

// Soporta la extensión okd-extension: valida identidad SINOE, consentimiento ODA y sincroniza expedientes SINOE.
class SinoeController extends Controller
{
    public function validarAbogado(Request $request): JsonResponse
    {
        $usuario = $request->user();

        if (! $usuario->abogado_habilitado) {
            $usuario->update(['abogado_habilitado' => true]);
        }

        // Mismo shape que AuthController::login/yo (campo "usuario", no el resource envuelto en "data").
        return response()->json(['usuario' => new UsuarioResource($usuario)]);
    }

    public function confirmarAcceso(Request $request): JsonResponse
    {
        $usuario = $request->user();

        if (! $usuario->confirmar_oda) {
            $usuario->update(['confirmar_oda' => true]);
        }

        return response()->json(['usuario' => new UsuarioResource($usuario)]);
    }

    // Resumen de lo sincronizado: reconciliar estado en la extensión y avisar antes de subir duplicados.
    public function index(Request $request): AnonymousResourceCollection
    {
        $expedientes = Expediente::where('origen', Expediente::ORIGEN_SINOE)
            ->visiblePara($request->user())
            ->withCount('documentos')
            ->with(['documentos' => fn ($query) => $query->select(['id', 'expediente_id', 'numero_notificacion'])])
            ->latest()
            ->paginate($request->integer('por_pagina', 50))
            ->withQueryString();

        return SinoeExpedienteResumenResource::collection($expedientes);
    }

    // Expediente se busca/crea por codigo; idempotencia por notificación vive en Documento (resincronizar reemplaza).
    public function guardarExpediente(
        SincronizarSinoeRequest $request,
        AlmacenamientoService $almacenamiento,
        RutaDocumentoService $rutas,
    ): JsonResponse {
        $usuario = $request->user();
        $archivo = $request->file('documento');
        $numeroNotificacion = $request->validated('numero_notificacion');

        $documentoExistente = Documento::where('subido_por', $usuario->id)
            ->where('numero_notificacion', $numeroNotificacion)
            ->first();

        $almacenamiento->verificarEspacioPara(
            $usuario->tenant,
            $archivo->getSize() - ($documentoExistente?->tamano ?? 0),
            'documento',
        );

        $fechaNotificacion = Carbon::createFromFormat('d/m/Y H:i:s', $request->validated('fecha_notificacion'));
        $sumilla = $request->validated('sumilla');
        $codigo = $request->validated('numero_expediente');

        [$expediente, $expedienteNuevo] = DB::transaction(function () use ($codigo, $usuario, $request, $fechaNotificacion, $sumilla) {
            $expediente = Expediente::where('codigo', $codigo)->lockForUpdate()->first();

            if ($expediente) {
                return [$expediente, false];
            }

            return [
                Expediente::create([
                    'codigo' => $codigo,
                    'titulo' => Str::limit($sumilla, 180, ''),
                    'abogado_id' => $usuario->id,
                    'juzgado' => $request->validated('juzgado'),
                    'estado' => Expediente::ESTADOS[0],
                    'fecha_inicio' => $fechaNotificacion->toDateString(),
                    'anio' => $fechaNotificacion->year,
                    'descripcion' => $sumilla,
                    'origen' => Expediente::ORIGEN_SINOE,
                ]),
                true,
            ];
        });

        $ruta = $archivo->store($rutas->carpetaExpediente($expediente->id, $expediente->created_at), 'documentos');

        if ($documentoExistente) {
            $rutaVieja = $documentoExistente->ruta;
            $documentoExistente->update(['ruta' => $ruta, 'tamano' => $archivo->getSize()]);
            Storage::disk('documentos')->delete($rutaVieja);
        } else {
            $expediente->documentos()->create([
                'nombre' => "Resolución SINOE {$numeroNotificacion}",
                'ruta' => $ruta,
                'tamano' => $archivo->getSize(),
                'subido_por' => $usuario->id,
                'numero_notificacion' => $numeroNotificacion,
            ]);
        }

        $expediente->load(['cliente', 'abogado', 'documentos'])->loadCount('documentos');

        // Si Reverb falla no se revierte el guardado en BD: solo se pierde la actualización en vivo.
        try {
            broadcast(new ExpedienteActualizado($expediente, $expedienteNuevo ? 'creado' : 'actualizado'))->toOthers();
        } catch (Throwable $e) {
            Log::warning('sinoe.broadcast_fallo', ['expediente_id' => $expediente->id, 'mensaje' => $e->getMessage()]);
        }

        return (new ExpedienteResource($expediente))
            ->additional(['documento_actualizado' => (bool) $documentoExistente])
            ->response()
            ->setStatusCode($documentoExistente ? 200 : 201);
    }
}
