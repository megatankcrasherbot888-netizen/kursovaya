<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckIfBanned;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->web(append: [
            CheckIfBanned::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/yookassa',
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
