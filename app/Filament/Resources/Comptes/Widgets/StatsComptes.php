<?php

namespace App\Filament\Resources\Comptes\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** En haut de la page Comptes. */
class StatsComptes extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $clients = User::query()->whereNull('role_plateforme');
        $nonConfirmes = (clone $clients)->whereNull('email_verified_at')->count();
        $admins = User::query()->where('role_plateforme', 'admin')->count();
        $formateurs = User::query()->where('role_plateforme', 'formateur')->count();
        $total = User::query()->count();
        $connectes = User::query()->where('derniere_connexion_le', '>=', now()->subDays(30))->count();
        $desactives = User::query()->whereNotNull('desactive_le')->count();

        return [
            Stat::make('Comptes clients Sitael', (clone $clients)->count())
                ->description($nonConfirmes > 0 ? 'Dont '.$nonConfirmes.' e-mail(s) non confirmé(s)' : 'Tous les e-mails sont confirmés')
                ->color('gray'),

            Stat::make('Équipe dpo.bj', $admins + $formateurs)
                ->description($admins.' administrateur(s) · '.$formateurs.' formateur(s)')
                ->color('gray'),

            Stat::make('Connectés ces 30 jours', $connectes)
                ->description('Sur '.$total.' comptes')
                ->color('gray'),

            Stat::make('Comptes désactivés', $desactives)
                ->description('Ne peuvent plus se connecter')
                ->color($desactives > 0 ? 'warning' : 'gray'),
        ];
    }
}