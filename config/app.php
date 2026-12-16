<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nombre de la aplicación
    |--------------------------------------------------------------------------
    |
    | Laravel usa este nombre en las notificaciones y en otros elementos de la
    | interfaz.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Entorno de la aplicación
    |--------------------------------------------------------------------------
    |
    | Este valor identifica el entorno en que se ejecuta la aplicación y permite
    | configurar sus servicios según el entorno. Se define en el archivo ".env".
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Modo de depuración
    |--------------------------------------------------------------------------
    |
    | Al activar la depuración, los errores muestran un mensaje detallado y la
    | traza de ejecución. Al desactivarla, se muestra una página de error
    | genérica.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | URL de la aplicación
    |--------------------------------------------------------------------------
    |
    | Artisan usa esta URL para generar enlaces desde la consola. Debe
    | corresponder a la URL raíz de la aplicación.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Zona horaria de la aplicación
    |--------------------------------------------------------------------------
    |
    | Las funciones de fecha y hora de PHP usan esta zona horaria por defecto. La
    | tienda usa el horario de Bogotá.
    |
    */

    'timezone' => 'America/Bogota',

    /*
    |--------------------------------------------------------------------------
    | Configuración regional de la aplicación
    |--------------------------------------------------------------------------
    |
    | Los métodos de traducción de Laravel usan esta configuración regional por
    | defecto. Puedes elegir cualquiera para la que tengas traducciones.
    |
    */

    'locale' => env('APP_LOCALE', 'es'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Clave de cifrado
    |--------------------------------------------------------------------------
    |
    | Los servicios de cifrado de Laravel usan una clave aleatoria de 32
    | caracteres para proteger los valores cifrados. Genera la clave antes de
    | desplegar.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Controlador del modo de mantenimiento
    |--------------------------------------------------------------------------
    |
    | El controlador determina cómo Laravel gestiona el estado de mantenimiento.
    | La opción "cache" permite compartir el estado entre varios servidores.
    |
    | Controladores compatibles: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
