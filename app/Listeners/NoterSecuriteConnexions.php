<?php

namespace App\Listeners;

use App\Enums\EvenementSecurite;
use App\Models\User;
use App\Support\JournalSecurite;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Note les connexions dans le journal de sécurité (Sitael et back-office).
 * Laravel trouve tout seul chaque méthode « handle… » grâce au type de l'événement.
 * Jamais l'adresse tapée ni le mot de passe : seulement le numéro du compte, s'il existe.
 */
class NoterSecuriteConnexions
{
    public function handleLogin(Login $event): void
    {
        JournalSecurite::noter(
            EvenementSecurite::ConnexionReussie,
            compteId: (int) $event->user->getAuthIdentifier(),
            auteurId: (int) $event->user->getAuthIdentifier(),
            details: ['souvenir' => $event->remember],
        );
    }

    public function handleFailed(Failed $event): void
    {
        $compte = $event->user;

        // Sitael passe par sa propre recherche du compte : on retrouve le numéro avec l'adresse tapée
        if ($compte === null && is_string($event->credentials['email'] ?? null)) {
            $compte = User::query()->where('email', Str::lower(trim($event->credentials['email'])))->first();
        }

        JournalSecurite::noter(
            EvenementSecurite::ConnexionEchouee,
            compteId: $compte ? (int) $compte->getAuthIdentifier() : null,
            details: ['compte_existe' => $compte !== null],
        );
    }

    public function handleLockout(Lockout $event): void
    {
        JournalSecurite::noter(EvenementSecurite::LimiteAtteinte, details: ['route' => 'connexion']);
    }

    public function handleDeuxFacteursEchec(TwoFactorAuthenticationFailed $event): void
    {
        JournalSecurite::noter(EvenementSecurite::DeuxFacteursEchec, compteId: (int) $event->user->getAuthIdentifier());
    }

    public function handleCodeSecours(RecoveryCodeReplaced $event): void
    {
        JournalSecurite::noter(EvenementSecurite::CodeSecoursUtilise, compteId: (int) $event->user->getAuthIdentifier());
    }
}
