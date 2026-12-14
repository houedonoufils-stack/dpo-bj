<?php

namespace App\Observers;

use App\Enums\EvenementSecurite;
use App\Models\User;
use App\Support\JournalSecurite;

/**
 * Note dans le journal de sécurité chaque changement sensible d'un compte,
 * d'où qu'il vienne (Sitael, back-office, mot de passe oublié, code).
 * On note le fait, jamais la valeur (pas de mot de passe, pas d'adresse e-mail).
 */
class ObservateurSecuriteCompte
{
    public function created(User $user): void
    {
        if ($user->estDuBackOffice()) {
            JournalSecurite::noter(EvenementSecurite::CompteBackOfficeCree, $user->id, ['role' => $user->role_plateforme]);
        }
    }

    public function updated(User $user): void
    {
        $noter = fn (EvenementSecurite $e, array $details = []) => JournalSecurite::noter($e, $user->id, $details);

        if ($user->wasChanged('password')) {
            $noter(EvenementSecurite::MotDePasseModifie);
        }

        if ($user->wasChanged('email')) {
            $noter(EvenementSecurite::EmailModifie);
        }

        if ($user->wasChanged('desactive_le')) {
            $noter($user->desactive_le ? EvenementSecurite::CompteDesactive : EvenementSecurite::CompteReactive);
        }

        // Double authentification de Sitael (Fortify)
        if ($user->wasChanged('two_factor_confirmed_at') && $user->two_factor_confirmed_at !== null) {
            $noter(EvenementSecurite::DeuxFacteursActivee, ['porte' => 'sitael']);
        }

        if ($user->wasChanged('two_factor_secret') && $user->two_factor_secret === null) {
            $noter(EvenementSecurite::DeuxFacteursDesactivee, ['porte' => 'sitael']);
        }

        // Double authentification du back-office (Filament)
        if ($user->wasChanged('app_authentication_secret')) {
            $noter(
                $user->app_authentication_secret !== null ? EvenementSecurite::DeuxFacteursActivee : EvenementSecurite::DeuxFacteursDesactivee,
                ['porte' => 'back-office'],
            );
        }

        if ($user->wasChanged('role_plateforme')) {
            $noter(EvenementSecurite::RoleModifie, [
                'avant' => $user->getOriginal('role_plateforme') ?? 'aucun',
                'apres' => $user->role_plateforme ?? 'aucun',
            ]);
        }

        if ($user->wasChanged('admin_principal') && $user->admin_principal) {
            $noter(EvenementSecurite::PrincipalTransmis);
        }

        if ($user->wasChanged('acces_admin')) {
            $avant = (array) ($user->getOriginal('acces_admin') ?? []);
            $apres = (array) ($user->acces_admin ?? []);

            $noter(EvenementSecurite::AccesModifies, [
                'ajoutes' => array_values(array_diff($apres, $avant)),
                'retires' => array_values(array_diff($avant, $apres)),
            ]);
        }
    }

    public function deleted(User $user): void
    {
        JournalSecurite::noter(EvenementSecurite::CompteSupprime, $user->id);
    }
}
