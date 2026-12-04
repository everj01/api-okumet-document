<?php

use App\Http\Controllers\Api\AlmacenamientoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\ClaudeUsoController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\ConfiguracionController;
use App\Http\Controllers\Api\DocumentoController;
use App\Http\Controllers\Api\DocumentoIaController;
use App\Http\Controllers\Api\EtiquetaController;
use App\Http\Controllers\Api\EventoController;
use App\Http\Controllers\Api\ExportacionController;
use App\Http\Controllers\Api\IntegracionController;
use App\Http\Controllers\Api\InvitacionController;
use App\Http\Controllers\Api\ExpedienteController;
use App\Http\Controllers\Api\MovimientoController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\PanelController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\RecuperacionPasswordController;
use App\Http\Controllers\Api\ReporteFalloController;
use App\Http\Controllers\Api\SinoeController;
use App\Http\Controllers\Api\SuperAdmin\AuditoriaController;
use App\Http\Controllers\Api\SuperAdmin\DashboardController;
use App\Http\Controllers\Api\SuperAdmin\PlanController as SuperAdminPlanController;
use App\Http\Controllers\Api\SuperAdmin\ReporteController;
use App\Http\Controllers\Api\SuperAdmin\ReporteFalloController as SuperAdminReporteFalloController;
use App\Http\Controllers\Api\SuperAdmin\SuperAdminAuthController;
use App\Http\Controllers\Api\SuperAdmin\SuperAdminController;
use App\Http\Controllers\Api\SuperAdmin\SuscripcionController as SuperAdminSuscripcionController;
use App\Http\Controllers\Api\SuperAdmin\UsuarioEnLineaController;
use App\Http\Controllers\Api\SuscripcionController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\VerificacionController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::post('registro', [AuthController::class, 'registro'])->middleware('throttle:6,1');
Route::get('registro/ruc/{numero}', [IntegracionController::class, 'rucRegistro'])->middleware('throttle:6,1');

Route::post('password/olvide', [RecuperacionPasswordController::class, 'solicitar'])->middleware('throttle:6,1');
Route::post('password/restablecer', [RecuperacionPasswordController::class, 'restablecer'])->middleware('throttle:6,1');

// Públicas: quien recibe la invitación todavía no tiene cuenta, no hay token de sesión posible.
Route::get('invitaciones/{token}', [InvitacionController::class, 'show'])->middleware('throttle:10,1');
Route::post('invitaciones/{token}/aceptar', [InvitacionController::class, 'aceptar'])->middleware('throttle:6,1');

// /sistema_admin: ruta aparte para soporte técnico, nunca comparte guard con el login normal.
Route::prefix('sistema-admin')->group(function () {
    Route::post('clave', [SuperAdminAuthController::class, 'clave'])->middleware('throttle:6,1');
    Route::post('login', [SuperAdminAuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware(['auth:sanctum', 'super_admin'])->group(function () {
        Route::post('logout', [SuperAdminAuthController::class, 'logout']);
        Route::get('tenants', [SuperAdminController::class, 'tenants']);
        Route::get('usuarios', [SuperAdminController::class, 'usuarios']);
        Route::get('clientes', [SuperAdminController::class, 'clientes']);
        Route::get('expedientes', [SuperAdminController::class, 'expedientes']);
        Route::get('eventos', [SuperAdminController::class, 'eventos']);

        Route::get('dashboard', DashboardController::class);
        Route::get('logs', [AuditoriaController::class, 'logs']);
        Route::get('usuarios-en-linea', UsuarioEnLineaController::class);

        Route::get('reportes/{modulo}/columnas', [ReporteController::class, 'columnas']);
        Route::post('reportes', [ReporteController::class, 'store']);
        Route::get('reportes/{reporte}', [ReporteController::class, 'show']);
        Route::get('reportes/{reporte}/descargar', [ReporteController::class, 'descargar']);

        Route::get('reportes-fallos', [SuperAdminReporteFalloController::class, 'index']);
        Route::get('reportes-fallos/{reporteFallo}/captura', [SuperAdminReporteFalloController::class, 'captura']);
        Route::patch('reportes-fallos/{reporteFallo}/resolver', [SuperAdminReporteFalloController::class, 'resolver']);

        Route::get('planes', [SuperAdminPlanController::class, 'index']);
        Route::post('planes', [SuperAdminPlanController::class, 'store']);
        Route::put('planes/{plan}', [SuperAdminPlanController::class, 'update']);

        Route::get('tenants/{tenant}/suscripcion', [SuperAdminSuscripcionController::class, 'show']);
        Route::post('tenants/{tenant}/suscripcion/vencer', [SuperAdminSuscripcionController::class, 'marcarVencida']);
    });
});

Route::middleware(['auth:sanctum', 'tenant_user', 'actividad'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('yo', [AuthController::class, 'yo']);

    // Fuera de 'tenant_activo': con suscripción vencida el frontend igual debe poder mostrar el plan/catálogo para renovar.
    Route::get('suscripcion', [SuscripcionController::class, 'show']);
    Route::get('planes', [PlanController::class, 'index']);

    // okd-extension: validación SINOE/consentimiento ODA, fuera de 'tenant_activo' por ser pasos únicos, no features del producto.
    Route::post('sinoe/validar-abogado', [SinoeController::class, 'validarAbogado']);
    Route::post('sinoe/confirmar-acceso', [SinoeController::class, 'confirmarAcceso']);

    Route::middleware('tenant_activo')->group(function () {
        Route::put('perfil', [AuthController::class, 'actualizarDatos']);
        Route::put('perfil/password', [AuthController::class, 'cambiarPassword']);
        Route::post('perfil/foto', [AuthController::class, 'foto']);
        Route::delete('perfil/foto', [AuthController::class, 'quitarFoto']);

        Route::post('verificacion/reenviar', [VerificacionController::class, 'reenviar']);
        Route::post('verificacion/confirmar', [VerificacionController::class, 'confirmar']);

        Route::get('panel', PanelController::class);
        Route::get('catalogos', CatalogoController::class);
        Route::get('claude-usage', [ClaudeUsoController::class, 'show']);
        Route::get('almacenamiento-usage', [AlmacenamientoController::class, 'show']);

        Route::get('notificaciones', [NotificacionController::class, 'index']);
        Route::get('notificaciones/resumen', [NotificacionController::class, 'resumen']);
        Route::patch('notificaciones/{notificacion}/leer', [NotificacionController::class, 'leer']);
        Route::post('notificaciones/leer-todas', [NotificacionController::class, 'leerTodas']);

        Route::get('tenant', [TenantController::class, 'show']);
        Route::get('configuracion', [ConfiguracionController::class, 'show']);
        Route::middleware('rol:admin')->group(function () {
            Route::put('tenant', [TenantController::class, 'update']);
            Route::post('tenant/logo', [TenantController::class, 'logo']);
            Route::put('configuracion', [ConfiguracionController::class, 'update']);

            Route::post('exportaciones', [ExportacionController::class, 'store']);
            Route::get('exportaciones/{exportacion}', [ExportacionController::class, 'show']);
            Route::get('exportaciones/{exportacion}/descargar', [ExportacionController::class, 'descargar']);
        });

        Route::apiResource('clientes', ClienteController::class)->except('destroy');
        Route::apiResource('expedientes', ExpedienteController::class)->except('destroy');
        Route::post('expedientes/{expediente}/movimientos', [MovimientoController::class, 'store']);
        Route::post('expedientes/{expediente}/documentos', [DocumentoController::class, 'store']);

        Route::post('documentos/extraer-previa', [DocumentoIaController::class, 'extraerPrevia']);
        Route::get('documentos', [DocumentoController::class, 'index']);
        Route::post('documentos', [DocumentoController::class, 'storeSinExpediente']);
        Route::get('documentos/{documento}', [DocumentoController::class, 'show']);
        Route::get('documentos/{documento}/archivo', [DocumentoController::class, 'archivo']);
        Route::post('documentos/{documento}/resumen', [DocumentoIaController::class, 'resumen']);
        Route::post('documentos/{documento}/preguntas', [DocumentoIaController::class, 'preguntar']);
        Route::post('documentos/{documento}/extraccion', [DocumentoIaController::class, 'extraccion']);
        Route::post('documentos/{documento}/asignar-expediente', [DocumentoController::class, 'asignarExpediente']);
        Route::put('documentos/{documento}/etiquetas', [DocumentoController::class, 'sincronizarEtiquetas']);

        Route::get('etiquetas', [EtiquetaController::class, 'index']);
        Route::post('etiquetas', [EtiquetaController::class, 'store']);
        Route::put('etiquetas/{etiqueta}', [EtiquetaController::class, 'update']);
        Route::delete('etiquetas/{etiqueta}', [EtiquetaController::class, 'destroy']);

        Route::post('reportes-fallos', [ReporteFalloController::class, 'store']);

        // Sincroniza expedientes SINOE (origen='sinoe'); el PDF se sirve por la ruta normal de documentos.
        Route::get('sinoe/expedientes', [SinoeController::class, 'index']);
        Route::post('sinoe/expedientes', [SinoeController::class, 'guardarExpediente']);

        Route::get('integraciones/dniruc/{tipo}/{numero}', [IntegracionController::class, 'dniRuc']);

        Route::apiResource('eventos', EventoController::class)->except(['show', 'destroy']);

        Route::middleware('rol:admin,abogado')->group(function () {
            Route::delete('clientes/{cliente}', [ClienteController::class, 'destroy']);
            Route::delete('expedientes/{expediente}', [ExpedienteController::class, 'destroy']);
            Route::delete('movimientos/{movimiento}', [MovimientoController::class, 'destroy']);
            Route::delete('documentos/{documento}', [DocumentoController::class, 'destroy']);
            Route::delete('eventos/{evento}', [EventoController::class, 'destroy']);
        });

        // Antes del apiResource: usuarios/{usuario} matchea cualquier string y se tragaría estas rutas.
        Route::middleware('rol:admin')->group(function () {
            Route::post('usuarios/invitar', [InvitacionController::class, 'store']);
            Route::get('usuarios/invitaciones', [InvitacionController::class, 'index']);
            Route::delete('usuarios/invitaciones/{invitacion}', [InvitacionController::class, 'destroy']);
            Route::post('usuarios/invitaciones/{invitacion}/reenviar', [InvitacionController::class, 'reenviar']);
        });

        Route::middleware('rol:admin')->apiResource('usuarios', UsuarioController::class)->except('store');

        Route::middleware('rol:admin')->post('recordatorios/enviar', function () {
            Artisan::call('okd:recordatorios');

            return response()->json(['mensaje' => trim(Artisan::output())]);
        });
    });
});
