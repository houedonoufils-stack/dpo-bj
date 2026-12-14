<?php

namespace App\Http\Middleware;

use App\Enums\EvenementSecurite;
use App\Models\User;
use App\Support\JournalSecurite;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Déconnexion automatique après un temps sans activité (décisions du 14/12/2026) :
 * - back-office (admin, formateurs) : 10 minutes ;
 * - Sitael (clients) : 15 minutes.
 *
 * « Activité » = une vraie action de la personne : ouvrir une page, cliquer, remplir un champ.
 * Les appels automatiques du back-office (la cloche, les chiffres qui se rafraîchissent) ne comptent pas.
 *
 * « Se souvenir de moi » est retiré : une session ouverte par ce cookie est fermée tout de suite.
 *
 * Branché dans le groupe « web » (Sitael, et les clics du back-office qui passent par Livewire)
 * et dans le panneau Filament (les pages du back-office).
 */
class DeconnecterApresInactivite
{
    public const MINUTES_BACK_OFFICE = 10;

    public const MINUTES_SITAEL = 15;

    public const CLE = 'derniere_activite';

    public static function minutesPour(User $user): int
    {
        return $user->estDuBackOffice() ? self::MINUTES_BACK_OFFICE : self::MINUTES_SITAEL;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $minutes = self::minutesPour($user);
        $maintenant = now()->getTimestamp();
        $derniere = (int) $request->session()->get(self::CLE, 0);

        // Session rouverte par l'ancien cookie « Se souvenir de moi » : il n'est plus accepté
        $parCookie = Auth::viaRemember();
        $inactif = $derniere > 0 && $maintenant - $derniere > $minutes * 60;

        if ($parCookie || $inactif) {
            if ($inactif) {
                JournalSecurite::noter(EvenementSecurite::DeconnexionInactivite, (int) $user->getKey(), [
                    'minutes' => $minutes,
                ]);
            }

            return $this->deconnecter($request, $user, $minutes, $inactif);
        }

        if ($derniere === 0 || self::estUneActivite($request)) {
            $request->session()->put(self::CLE, $maintenant);
        }

        return $next($request);
    }

    private function deconnecter(Request $request, User $user, int $minutes, bool $inactif): Response
    {
        $backOffice = $user->estDuBackOffice();

        Auth::logout(); // efface aussi le cookie « Se souvenir de moi »
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = $inactif
            ? 'Vous avez été déconnecté après '.$minutes.' minutes sans activité. Reconnectez-vous pour continuer.'
            : 'Votre session a expiré. Reconnectez-vous pour continuer.';

        if ($backOffice) {
            Notification::make()->title($message)->warning()->persistent()->send();

            // Un clic dans une page (Livewire) : 419 = « page expirée », la page se recharge vers la connexion
            if ($request->hasHeader('X-Livewire')) {
                return response('', 419);
            }

            return redirect()->to(url('/admin/login'));
        }

        // Sitael : le message s'affiche en haut de la page de connexion
        return redirect()->route('login')->with('status', $message);
    }

    /**
     * Vrai si la demande vient d'une action de la personne, faux pour un appel automatique.
     * Un appel automatique de Livewire (wire:poll, chargement différé) n'envoie ni champ modifié
     * ni autre méthode que « $refresh » / « __lazyLoad ».
     */
    public static function estUneActivite(Request $request): bool
    {
        if (! $request->hasHeader('X-Livewire')) {
            return true; // une page ouverte, une action de Sitael, un téléchargement
        }

        foreach ((array) $request->input('components', []) as $composant) {
            if (! empty($composant['updates'] ?? [])) {
                return true;
            }

            foreach ((array) ($composant['calls'] ?? []) as $appel) {
                if (! in_array($appel['method'] ?? '', ['$refresh', '__lazyLoad', '__dispatch'], true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
