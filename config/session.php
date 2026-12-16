<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Controlador de sesión predeterminado
    |--------------------------------------------------------------------------
    |
    | Define dónde se guardan los datos de sesión de las solicitudes entrantes.
    | Laravel admite varios tipos de almacenamiento, incluida una base de datos.
    |
    | Valores compatibles: "file", "cookie", "database", "memcached", "redis",
    | "dynamodb", "array"
    |
    */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Duración de la sesión
    |--------------------------------------------------------------------------
    |
    | Indica cuántos minutos puede permanecer inactiva una sesión. La opción
    | expire_on_close permite que venza al cerrar el navegador.
    |
    */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
    |--------------------------------------------------------------------------
    | Cifrado de sesiones
    |--------------------------------------------------------------------------
    |
    | Al activar esta opción, Laravel cifra los datos de sesión antes de
    | guardarlos. Puedes seguir usando las sesiones de la misma manera.
    |
    */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
    |--------------------------------------------------------------------------
    | Ubicación de los archivos de sesión
    |--------------------------------------------------------------------------
    |
    | Define el directorio donde el controlador "file" guarda los archivos de
    | sesión. Puedes cambiarlo si necesitas almacenarlos en otra ruta.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Conexión para las sesiones
    |--------------------------------------------------------------------------
    |
    | Los controladores "database" y "redis" pueden usar una conexión específica.
    | Debe coincidir con una conexión definida en la configuración de base de
    | datos.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Tabla de sesiones
    |--------------------------------------------------------------------------
    |
    | Con el controlador "database", esta opción indica la tabla que guarda las
    | sesiones.
    |
    */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
    |--------------------------------------------------------------------------
    | Almacén de caché para las sesiones
    |--------------------------------------------------------------------------
    |
    | Para los controladores de sesión que usan caché, este valor indica en qué
    | almacén definido se guardan los datos entre solicitudes.
    |
    | Se aplica a: "dynamodb", "memcached", "redis"
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Probabilidad de limpieza de sesiones
    |--------------------------------------------------------------------------
    |
    | Algunos controladores necesitan eliminar las sesiones vencidas. Estas
    | opciones indican la probabilidad de ejecutar la limpieza en cada solicitud.
    | Por defecto es 2 de cada 100.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Nombre de la cookie de sesión
    |--------------------------------------------------------------------------
    |
    | Define el nombre de la cookie de sesión. Cambiarlo por sí solo aporta poca
    | protección adicional.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Ruta de la cookie de sesión
    |--------------------------------------------------------------------------
    |
    | Define las rutas en las que está disponible la cookie. Suele ser la ruta
    | raíz de la aplicación.
    |
    */

    'path' => env('SESSION_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Dominio de la cookie de sesión
    |--------------------------------------------------------------------------
    |
    | Define los dominios y subdominios en los que se comparte la cookie. Por
    | defecto se limita al host que la emite.
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Cookies exclusivas de HTTPS
    |--------------------------------------------------------------------------
    |
    | Si activas esta opción, el navegador solo envía la cookie de sesión al
    | servidor a través de una conexión HTTPS.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | Acceso exclusivo por HTTP
    |--------------------------------------------------------------------------
    |
    | Si activas esta opción, JavaScript no puede leer el valor de la cookie. La
    | cookie se utiliza mediante solicitudes HTTP.
    |
    */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Cookies SameSite
    |--------------------------------------------------------------------------
    |
    | Controla cómo se envían las cookies en solicitudes entre sitios y ayuda a
    | mitigar ataques CSRF. El valor predeterminado es "lax".
    |
    | Consulta:
    | https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
    |
    | Valores compatibles: "lax", "strict", "none", null
    |
    */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
    |--------------------------------------------------------------------------
    | Cookies particionadas
    |--------------------------------------------------------------------------
    |
    | Vincula la cookie al sitio principal en un contexto entre sitios. Los
    | navegadores aceptan cookies particionadas con Secure y el atributo SameSite
    | en "none".
    |
    */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

    /*
    |--------------------------------------------------------------------------
    | Serialización de sesiones
    |--------------------------------------------------------------------------
    |
    | Laravel usa JSON por defecto. La opción "php" permite guardar objetos PHP
    | en la sesión, pero puede facilitar ataques mediante cadenas de objetos si
    | se filtra APP_KEY.
    |
    | Valores compatibles: "json", "php"
    |
    */

    'serialization' => 'json',

    'block' => true,
    'block_lock_seconds' => 30,

];
