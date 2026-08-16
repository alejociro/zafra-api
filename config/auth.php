<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
|
| Dos guards separados por diseño (PLAN.md, MODELO-DATOS.md §3.1):
|
|   - `platform` → provider `platform_users` → App\Models\PlatformUser
|     Administradores del SaaS. Gestionan comercios, no ven datos operativos.
|
|   - `web` → provider `users` → App\Models\User
|     Usuarios de un comercio. Nunca alcanzan rutas de plataforma.
|
| Ambos usan sesión (Sanctum SPA), no tokens Bearer.
|
| Los guards se declaran aquí en el Hito 0, junto con las migraciones de
| `platform_users`, `merchants`, `users` y `roles`. Declararlos antes dejaría
| la configuración apuntando a clases inexistentes.
|
*/

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        //
    ],

    'providers' => [
        //
    ],

    'passwords' => [
        //
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
