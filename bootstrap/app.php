<?php

use App\Http\Middleware\{EnsureEndUser, EnsureAdmin};
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: [
            __DIR__ . '/../routes/v1/public.php',
            __DIR__ . '/../routes/api/v1/user.php',
            __DIR__ . '/../routes/api/v1/admin.php',

            // for v2 API routes
            __DIR__ . './../routes/v2/public.php',
            __DIR__ . '/../routes/api/v2/user.php',
            __DIR__ . '/../routes/api/v2/admin.php',
        ],
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'ensure.user'=>EnsureEndUser::class,
            'ensure.admin'=>EnsureAdmin::class
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
