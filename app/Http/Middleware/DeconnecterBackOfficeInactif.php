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
 * Back-office : déconnexion automatique après MINUTES sans activité.
 *
 * « Activité » = une vraie action de la personne : ouvrir une page, cliquer sur un bouton,
 * remplir un champ. Les appels automatiques du back-office (la cloche qui se met à jour,
 * les chiffres qui se rafraîchissent) ne comptent PAS, sinon personne ne serait jamais déconnecté.
 *
 * Branché à deux endroits : dans le panneau Filament (les pages) et dans le groupe « web »
 * (les clics, qui passent par Livewire). Ne concerne que les comptes du back-office :
 * un client de Sitael n'est jamais touché (sa session dure SESSION_LIFETIME).
 */
class DeconnecterBackOfficeInactif
{
    /** Décision du 14/12/2026 : 10 minutes sans activité. */
    public const MINUTES = 10;

    public const CLE = 'backoffice.derniere_activite';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->estDuBackOffice()) {
            return $next($request);
        }

        $maintenant = now()->getTimestamp();
        $derniere = (int) $request->session()->get(self::CLE, 0);

        if ($derniere > 0 && $maintenant - $derniere > self::MINUTES * 60) {
            JournalSecurite::noter(EvenementSecurite::DeconnexionInactivite, (int) $user->getKey(), [
                'minutes' => self::MINUTES,
            ]);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            Notification::make()
                ->title('Vous avez été déconnecté après '.self::MINUTES.' minutes sans activité.')
                ->body('Reconnectez-vous pour continuer.')
                ->warning()
                ->persistent()
                ->send();

            // Un clic dans une page (Livewire) : 419 = « page expirée », la page se recharge vers la connexion
            if ($request->hasHeader('X-Livewire')) {
                return response('', 419);
            }

            return redirect()->to(url('/admin/login'));
        }

        if ($derniere === 0 || self::estUneActivite($request)) {
            $request->session()->put(self::CLE, $maintenant);
        }

        return $next($request);
    }

    /**
     * Vrai si la demande vient d'une action de la personne, faux pour un appel automatique.
     * Un appel automatique de Livewire (wire:poll, chargement différé) n'envoie ni champ modifié
     * ni autre méthode que « $refresh » / « __lazyLoad ».
     */
    public static function estUneActivite(Request $request): bool
    {
        if (! $request->hasHeader('X-Livewire')) {
            return true; // une page ouverte, un téléchargement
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
