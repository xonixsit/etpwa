<?php

use App\Http\Middleware\VerifyWaBearer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'wa/webhook',
            'inbound/record-send',
            'api/vtiger/whatsapp/*',
        ]);
        $middleware->redirectGuestsTo(fn () => '/login');
        $middleware->redirectUsersTo('/inbox');
        $middleware->alias(['wa.bearer' => VerifyWaBearer::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
