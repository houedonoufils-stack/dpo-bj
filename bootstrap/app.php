<?php

use App\Http\Middleware\BloquerBackOfficeDansSitael;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetTeamUrlDefaults;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use App\Http\Middleware\DeconnecterCompteDesactive;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        $middleware->prepend(\App\Http\Middleware\ProtegerRecette::class);
        $middleware->prepend(\App\Http\Middleware\ForcerHttps::class);
        $middleware->validateCsrfTokens(except: [
            'webhooks/fedapay',
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetTeamUrlDefaults::class,
            
                       SetTeamUrlDefaults::class,
            // Un compte désactivé est déconnecté à sa prochaine page
            DeconnecterCompteDesactive::class,
            // Une adresse = un seul compte : un compte du back-office est renvoyé vers /admin
            BloquerBackOfficeDansSitael::class,
        ]);
        
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();