<?php

use App\Http\Middleware\IdleLogout;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function ($middleware) {
        // Handle CORS for API requests
        $middleware->prepend(HandleCors::class);
        $middleware->alias([
            'role'=>RoleMiddleware::class,
            'idle.logout'=>IdleLogout::class,
        ]);
        $middleware->redirectGuestsTo(fn()=> null);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'message'=>'Unauthorized',
            ], 401);
        });
    })
    ->create();
