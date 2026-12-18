<?php

use App\Http\Controllers\PulsProxyController;
use App\Http\Controllers\PulsVezaController;
use App\Http\Middleware\GospodarstvoSavjetnika;
use App\Http\Middleware\ZabiljeziAktivnost;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Puls statistika preko vlastite domene: bez web middlewarea (bez sesije, kolačića i CSRF-a)
            Route::get('/s/app.js', [PulsProxyController::class, 'skripta']);
            Route::post('/s/e', [PulsProxyController::class, 'dogadaj'])->middleware('throttle:120,1');
            // ID posjetitelja iz Pulsa: veza (sa sesijom, da se zna tko je prijavljen) i podaci za Puls (potpisano, bez sesije)
            Route::get('/s/veza', [PulsVezaController::class, 'veza'])->middleware(['web', 'throttle:120,1']);
            Route::get('/s/podaci', [PulsVezaController::class, 'podaci'])->middleware('throttle:300,1');
            Route::middleware('web')->group(__DIR__.'/../routes/gospodarstva.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Apple šalje POST s appleid.apple.com (form_post) i obavijesti server-server: bez CSRF tokena
        $middleware->validateCsrfTokens(except: ['auth/apple/callback', 'auth/apple/obavijesti']);
        $middleware->appendToGroup('web', ZabiljeziAktivnost::class);
        // savjetnik u klijentovom gospodarstvu (mora biti nakon ZabiljeziAktivnost: aktivnost se bilježi savjetniku)
        $middleware->appendToGroup('web', GospodarstvoSavjetnika::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
