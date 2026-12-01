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
    ->withMiddleware(function (Middleware $middleware) {
        // Mendaftarkan alias 'role' untuk RoleMiddleware kita
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class
        ]);
        // Hindari 419 Page Expired saat user klik logout dengan session/token yang sudah kedaluwarsa
        $middleware->validateCsrfTokens(except: ['logout']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        
        //
    })->create();

    
