<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une adresse = un seul compte. Un compte du back-office (admin, formateur) connecté
 * qui ouvre une page réservée de Sitael est renvoyé vers /admin.
 * Le site public (accueil, contact…) reste visible.
 */
class BloquerBackOfficeDansSitael
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! in_array($user->role_plateforme, User::ROLES_BACK_OFFICE, true)) {
            return $next($request);
        }

        $route = $request->route();
        $nom = (string) $route?->getName();

        // Le back-office lui-même, le reçu de l'admin et la déconnexion restent permis.
        if ($route === null
            || str_starts_with($nom, 'filament.')
            || str_starts_with($nom, 'backoffice.')
            || $nom === 'logout') {
            return $next($request);
        }

        // Seulement les pages réservées aux comptes connectés (celles de Sitael).
        $reservee = collect($route->gatherMiddleware())->contains(
            fn ($m) => is_string($m) && (str_starts_with($m, 'auth') || $m === 'verified' || str_contains($m, 'Authenticate'))
        );

        if (! $reservee) {
            return $next($request);
        }

        return $request->header('X-Inertia')
            ? Inertia::location(url('/admin'))
            : redirect('/admin');
    }
}