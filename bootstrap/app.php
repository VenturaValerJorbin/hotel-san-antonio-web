<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['pagos/mercado-pago/webhook']);
        $middleware->prepend(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->alias(['rol' => \App\Http\Middleware\RequireRole::class, 'sesion.vigente' => \App\Http\Middleware\SessionVigente::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(fn (\Symfony\Component\HttpFoundation\Response $response) =>
            app(\App\Http\Middleware\SecurityHeaders::class)->apply($response, request()));
        //
    })->create();
