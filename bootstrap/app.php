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
use App\Http\Middleware\EnTetesSecurite;
use App\Http\Middleware\LimiterFormulairesSensibles;
use App\Http\Middleware\DeconnecterApresInactivite;
use App\Http\Middleware\NoterRefus;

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
        // Consignes de sécurité au navigateur, sur TOUTES les réponses, y compris la page
        // « mot de passe du site de test » (401) et la redirection vers https : placé en premier
        $middleware->prepend(EnTetesSecurite::class);
        $middleware->validateCsrfTokens(except: [
            'webhooks/fedapay',
        ]);

        // Journal de sécurité : les pages refusées (403, 419, 429), sur toute la plateforme
        $middleware->append(NoterRefus::class);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetTeamUrlDefaults::class,
            // Un compte désactivé est déconnecté à sa prochaine page
            DeconnecterCompteDesactive::class,
            // Une adresse = un seul compte : un compte du back-office est renvoyé vers /admin
            BloquerBackOfficeDansSitael::class,
            // Limite les essais : inscription, mot de passe oublié, nouveau mot de passe
            LimiterFormulairesSensibles::class,
            // Déconnexion après inactivité : Sitael 15 min, back-office 10 min (ses clics passent par ici)
            DeconnecterApresInactivite::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();