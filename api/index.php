<?php

/*
 * Punto de entrada de Vercel.
 *
 * El sistema de archivos del despliegue es de SOLO LECTURA y lo unico escribible
 * es /tmp. Laravel necesita escribir tres cosas durante el arranque: el manifiesto
 * de paquetes (en RegisterFacades), el de servicios (en RegisterProviders) y las
 * vistas compiladas. Las dos primeras ocurren ANTES de que exista el servicio
 * 'view', asi que si una falla, Laravel intenta renderizar la vista del error 500,
 * no la encuentra, y el fallo real queda tapado por:
 *
 *     Target class [view] does not exist
 *
 * Las rutas se fijan aca, en PHP, y no solo en vercel.json, para que no dependan
 * de como el runtime entregue las variables de entorno.
 */

$raiz = dirname(__DIR__);
$cacheDelProyecto = $raiz.'/bootstrap/cache';

// En local no cambia nada: bootstrap/cache es escribible y VERCEL no esta definida.
$sistemaDeSoloLectura = getenv('VERCEL') !== false
    || isset($_SERVER['VERCEL'])
    || isset($_ENV['VERCEL'])
    || ! is_writable($cacheDelProyecto);

if ($sistemaDeSoloLectura) {
    // Tiene que empezar con '/': Laravel solo trata como absoluta una ruta que
    // arranque con '/' o '\' (Application::$absoluteCachePathPrefixes). Cualquier
    // otra cosa se la pega al basePath y acaba apuntando a una carpeta inexistente.
    $tmp = sys_get_temp_dir();
    $cache = (str_starts_with($tmp, '/') ? $tmp : '/tmp').'/okd-laravel';

    foreach ([$cache, $cache.'/views'] as $carpeta) {
        if (! is_dir($carpeta)) {
            @mkdir($carpeta, 0777, true);
        }
    }

    $rutas = [
        'APP_CONFIG_CACHE' => $cache.'/config.php',
        'APP_PACKAGES_CACHE' => $cache.'/packages.php',
        'APP_SERVICES_CACHE' => $cache.'/services.php',
        'APP_ROUTES_CACHE' => $cache.'/routes.php',
        'APP_EVENTS_CACHE' => $cache.'/events.php',
        'VIEW_COMPILED_PATH' => $cache.'/views',
    ];

    // Los tres canales: Laravel lee las variables via $_ENV, $_SERVER y getenv().
    foreach ($rutas as $clave => $valor) {
        $_ENV[$clave] = $valor;
        $_SERVER[$clave] = $valor;
        putenv("{$clave}={$valor}");
    }
}

/*
 * El punto de entrada vive en /api/index.php, asi que Symfony deduce que la
 * aplicacion esta montada bajo /api y recorta ese prefijo del path: una peticion
 * a /api/login le llega a Laravel como "login" y no encuentra la ruta.
 *
 * Peor aun, al dejar de empezar por "api/", shouldRenderJsonWhen() de
 * bootstrap/app.php deja de aplicar y Laravel responde el error en HTML, lo que
 * obliga a compilar una vista en un filesystem de solo lectura.
 *
 * Se finge que el script es /index.php para que no recorte nada.
 */
$_SERVER['SCRIPT_FILENAME'] = $raiz.'/public/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
unset($_SERVER['ORIG_SCRIPT_NAME']);

require $raiz.'/public/index.php';
