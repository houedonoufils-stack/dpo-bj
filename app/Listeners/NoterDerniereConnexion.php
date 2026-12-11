<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/** À chaque connexion (Sitael ou back-office) : on note la date, rien d'autre (ni IP, ni appareil). */
class NoterDerniereConnexion
{
    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            // toBase() : ne touche pas à updated_at
            User::query()->whereKey($event->user->getKey())->toBase()->update(['derniere_connexion_le' => now()]);
        }
    }
}