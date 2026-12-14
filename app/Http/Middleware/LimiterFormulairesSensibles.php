<?php

namespace App\Http\Middleware;

use App\Enums\EvenementSecurite;
use App\Support\JournalSecurite;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limite les essais sur les formulaires sensibles que Fortify ne limite pas lui-même.
 * (La connexion et la double authentification sont limitées dans FortifyServiceProvider.)
 *
 * Chaque règle : [nom de la route, champ où afficher le message, essais permis, durée en minutes, compter par].
 * « ip » : par adresse IP. « email » : par adresse e-mail saisie. « compte » : par utilisateur connecté.
 * Une même route peut avoir plusieurs règles : la plus stricte s'applique.
 */
class LimiterFormulairesSensibles
{
    public const REGLES = [
        // Création de comptes en masse par un robot
        ['register.store', 'email', 10, 60, 'ip'],
        // Envoi d'e-mails « mot de passe oublié » en masse
        ['password.email', 'email', 5, 15, 'ip'],
        ['password.email', 'email', 3, 60, 'email'],
        // Essais de liens de réinitialisation
        ['password.update', 'email', 10, 60, 'ip'],
        // Deviner le mot de passe d'une session ouverte
        ['password.confirm.store', 'password', 5, 5, 'compte'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post')) {
            return $next($request);
        }

        $regles = array_filter(self::REGLES, fn (array $r) => $request->routeIs($r[0]));

        foreach ($regles as [$route, $champ, $essais, $minutes, $par]) {
            $cle = $this->cle($request, $route, $par);

            if (RateLimiter::tooManyAttempts($cle, $essais)) {
                $minutesRestantes = max(1, (int) ceil(RateLimiter::availableIn($cle) / 60));

                JournalSecurite::noter(EvenementSecurite::LimiteAtteinte, details: ['route' => $route, 'par' => $par]);

                throw ValidationException::withMessages([
                    $champ => "Trop de tentatives. Réessayez dans {$minutesRestantes} minute".($minutesRestantes > 1 ? 's' : '').'.',
                ]);
            }
        }

        foreach ($regles as [$route, , , $minutes, $par]) {
            RateLimiter::hit($this->cle($request, $route, $par), $minutes * 60);
        }

        return $next($request);
    }

    private function cle(Request $request, string $route, string $par): string
    {
        $qui = match ($par) {
            'email' => Str::lower(trim((string) $request->input('email'))),
            'compte' => (string) $request->user()?->getAuthIdentifier(),
            default => (string) $request->ip(),
        };

        return 'formulaire|'.$route.'|'.$par.'|'.sha1($qui);
    }
}
