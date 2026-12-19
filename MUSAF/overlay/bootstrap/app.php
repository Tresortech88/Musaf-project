<?php

use App\Http\Middleware\CaptureAffiliateRef;
use App\Http\Middleware\EnsureRole;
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
        $middleware->trustProxies(at: '*'); // derrière Nginx ou ngrok
        $middleware->web(append: [CaptureAffiliateRef::class]);
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->validateCsrfTokens(except: ['cinetpay/*']); // notification et retour envoyés par CinetPay
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
