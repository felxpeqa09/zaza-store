<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Valores predeterminados de autenticación
    |--------------------------------------------------------------------------
    |
    | Define el guard de autenticación y el gestor de recuperación de contraseñas
    | predeterminados de la aplicación.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Guards de autenticación
    |--------------------------------------------------------------------------
    |
    | Puedes definir los guards de la aplicación. La configuración incluida usa
    | sesiones y el proveedor de usuarios de Eloquent. Cada guard tiene un
    | proveedor que obtiene usuarios de la base de datos u otro sistema de
    | almacenamiento.
    |
    | Valores compatibles: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'admin' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Proveedores de usuarios
    |--------------------------------------------------------------------------
    |
    | Cada guard usa un proveedor para obtener usuarios. La configuración
    | incluida usa Eloquent. Si gestionas varias tablas o modelos, puedes asignar
    | un proveedor a cada guard.
    |
    | Valores compatibles: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Recuperación de contraseñas
    |--------------------------------------------------------------------------
    |
    | Estas opciones definen la tabla de tokens, el proveedor que obtiene
    | usuarios, el tiempo de vigencia en minutos y el intervalo mínimo en
    | segundos entre solicitudes de un nuevo token. Una vigencia breve reduce el
    | tiempo en que un token expuesto puede usarse.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 720,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Vigencia de la confirmación de contraseña
    |--------------------------------------------------------------------------
    |
    | Determina cuántos segundos pasan antes de volver a pedir la contraseña. El
    | valor predeterminado equivale a tres horas.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
