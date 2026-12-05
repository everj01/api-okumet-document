# Okumet — Pendientes de migración y despliegue

## Objetivo para Claude

Revisa el repositorio y ayúdame a completar la migración del VPS de Hostinger a servicios gratuitos, manteniendo las funcionalidades existentes. Primero diagnostica los errores con evidencia; después aplica cambios mínimos y explica qué archivos modificaste. No elimines funcionalidades ni cambies la arquitectura sin justificarlo.

## Estado actual

- Astro (landing): `https://document.okumet.com` en Vercel.
- React + Vite: `https://document.okumet.com/app/` en otro proyecto Vercel, conectado mediante rewrites. Revisar acceso directo y recarga de rutas internas si queda algún fallo.
- Backend Laravel 12: `https://api.okumet.com` y `https://api-okumet-document.vercel.app`.
- Base de datos: migrada de MySQL a PostgreSQL en Supabase; Laravel ya fue configurado para el nuevo motor. Falta validar el acceso desde producción.
- DNS y correos: gestionados en Hostinger. No modificar nameservers ni registros de correo.
- PHP requerido por composer.json: `^8.2`. Dependencias relevantes: Sanctum, Reverb, Predis, OpenSpout, PDF Parser, Mercado Pago y Anthropic SDK.
- Vercel usa el runtime comunitario `vercel-php@0.9.0` en `api/index.php`, con rutas hacia ese punto de entrada y `outputDirectory: public`.
- El archivo `api/index.php` originalmente carga `../public/index.php`. Se propusieron ajustes de caché en `/tmp` y logging a stderr, pero no está confirmado que se hayan aplicado.

## P0 — Resolver error 500 del backend

La petición `OPTIONS https://api.okumet.com/api/login` llega a la función `api/index` y devuelve HTTP 500. El navegador muestra un error CORS por ausencia de `Access-Control-Allow-Origin`. Los logs disponibles solo muestran que el servidor PHP acepta y cierra la conexión; no muestran la excepción concreta.

- [ ] Revisar `vercel.json`, `api/index.php`, `public/index.php`, `bootstrap/app.php`, `composer.json` y `composer.lock`.
- [ ] Confirmar versión real de PHP, extensiones requeridas (especialmente `pdo_pgsql`) y que Composer instala y empaqueta `vendor` correctamente.
- [ ] Configurar `LOG_CHANNEL=stderr`, `APP_DEBUG=false` y revisar logs de compilación y ejecución. Si hace falta, añadir diagnóstico temporal seguro, sin exponer secretos ni trazas al cliente.
- [ ] Revisar rutas de escritura de Laravel: cachés de configuración, servicios, paquetes, eventos y rutas; vistas compiladas y demás archivos temporales. Usar `/tmp` solo para datos efímeros y crear directorios cuando corresponda.
- [ ] Revisar proveedores de servicios o middleware que dependan de Redis, Reverb, archivos o conexiones externas durante el arranque.
- [ ] Verificar variables de producción y hacer redeploy. Mantener la `APP_KEY` original; no generar una nueva sin evaluar los datos cifrados existentes.
- [ ] Probar un endpoint de salud sin dependencias de BD y después uno que compruebe PostgreSQL. No publicar información sensible.

## P1 — PostgreSQL y autenticación

- [ ] Validar conexión a Supabase desde el runtime de producción: host, puerto, usuario, contraseña, SSL y modo de conexión/pooler apropiado.
- [ ] Revisar consultas específicas de MySQL, tipos de datos, secuencias, migraciones, restricciones y consultas SQL raw que aún puedan ser incompatibles con PostgreSQL.
- [ ] Comprobar tablas necesarias para sesiones, caché y colas según los drivers elegidos. No ejecutar `migrate:fresh` ni borrar datos existentes.
- [ ] Una vez resuelto el 500, revisar `config/cors.php` y middleware CORS. Autorizar `https://document.okumet.com` y el origen local de desarrollo si corresponde.
- [ ] Determinar si Sanctum usa cookies o Bearer tokens. Configurar credenciales CORS, dominios stateful, sesiones, cookies y CSRF únicamente según el mecanismo real.
- [ ] Probar preflight OPTIONS (200/204 y cabeceras correctas), POST login, rutas autenticadas y logout desde React.

## P2 — Migrar archivos de Laravel a Supabase Storage

Actualmente se guardan archivos en `storage/app`. Vercel no ofrece almacenamiento local persistente; `/tmp` tampoco sirve para conservar documentos.

- [ ] Respaldar archivos originales del VPS antes de su vencimiento y conservar sus rutas y referencias en la BD.
- [ ] Inventariar usos de `Storage::disk('local')`, `Storage::disk('public')`, `storage_path()`, `file_put_contents`, `move`, `response()->download()` y procesos de PDF/Excel.
- [ ] Crear bucket privado en Supabase Storage para documentos de clientes. No exponer expedientes públicamente.
- [ ] Evaluar integración S3 compatible mediante `league/flysystem-aws-s3-v3` y configurar un disco dedicado en `config/filesystems.php` con credenciales del servidor, endpoint, región y path-style según Supabase.
- [ ] Adaptar subida, lectura, descarga, eliminación y generación de URLs firmadas, manteniendo autorización por usuario/tenant. No confiar en rutas enviadas por el cliente.
- [ ] Migrar archivos existentes y validar integridad y referencias. No borrar originales antes de verificar.
- [ ] Revisar límite de payload de Vercel Functions (verificar documentación vigente; tradicionalmente 4.5 MB). Para archivos grandes, evaluar subida/descarga directa con URLs firmadas de corta duración y validación posterior del backend.
- [ ] Usar `/tmp` para procesamiento temporal de PDF/Excel cuando sea necesario y limpiar archivos al finalizar.

## P3 — Reverb, Redis y procesos en segundo plano

- [ ] Identificar si Reverb, broadcasting, Redis, Jobs, queues y scheduler se usan realmente; la instalación de una dependencia no confirma su uso.
- [ ] Revisar `BROADCAST_CONNECTION`, `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER` y configuración de Redis.
- [ ] Vercel no es un VPS: no ejecutar `reverb:start`, workers permanentes ni procesos residentes dentro de una función. Evaluar alternativas externas o alojamiento tradicional para funciones que los necesiten.
- [ ] Si se requieren tareas asíncronas o periódicas, diseñar una solución compatible y comprobar reintentos e idempotencia. No desactivar funcionalidades silenciosamente.

## P4 — Validación final y decisión de alojamiento

- [ ] Probar login, permisos, aislamiento multi-tenant, módulos, subida/descarga de documentos, PDF/Excel, notificaciones y funcionalidades de tiempo real que existan.
- [ ] Revisar límites del runtime comunitario PHP y planes gratuitos, tiempos de ejecución, almacenamiento y transferencia. Vercel Hobby es para uso personal no comercial; comprobar elegibilidad de Okumet.
- [ ] Si Laravel no resulta viable en Vercel, evaluar Render + Docker u otro alojamiento compatible, manteniendo frontend en Vercel y PostgreSQL/Storage en Supabase. Verificar costos y limitaciones antes de decidir.
- [ ] Documentar variables en `.env.example` sin valores secretos. Nunca subir `.env`, claves S3, contraseñas ni `APP_KEY` a GitHub.
- [ ] Mantener respaldos de MySQL original, PostgreSQL y archivos hasta verificar la migración completa.

## Orden de trabajo solicitado

1. Diagnosticar y resolver el HTTP 500 con logs reales.
2. Validar PostgreSQL y autenticación/CORS.
3. Migrar archivos a Supabase Storage.
4. Resolver servicios adicionales y comprobar si Vercel es viable.
5. Realizar pruebas integrales y documentar configuración final.

Priorizar no perder datos, no romper correos ni frontend existente y evitar gastos innecesarios. Indicar qué cambios requieren configuración manual en Vercel o Supabase. No asumir que los ajustes sugeridos anteriormente ya están desplegados.
