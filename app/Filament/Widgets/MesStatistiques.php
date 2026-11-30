<?php

namespace App\Filament\Widgets;

use App\Models\FormationSession;
use App\Models\Inscription;
use App\Models\Presence;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/** Tableau de bord du formateur : ses propres chiffres, jamais ceux des collègues. */
class MesStatistiques extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return User::connecteEstFormateur();
    }

    protected function getStats(): array
    {
        $mesSessions = fn () => FormationSession::query()->where('formateur_id', Auth::id());

        $animees = $mesSessions()->where('statut', 'terminee')->count();
        $aVenir = $mesSessions()->where('statut', 'planifiee')->where('fin', '>=', now())->count();

        $inscrits = Inscription::query()
            ->where('statut', '!=', 'annule')
            ->whereHas('session', fn ($q) => $q->where('formateur_id', Auth::id()))
            ->count();

        // Taux de présence : journées « présent » sur l'ensemble des journées pointées
        $pointages = Presence::query()
            ->whereHas('inscription.session', fn ($q) => $q->where('formateur_id', Auth::id()));

        $total = (clone $pointages)->count();
        $presents = (clone $pointages)->where('statut', 'present')->count();
        $taux = $total > 0 ? round($presents / $total * 100).' %' : '—';

        return [
            Stat::make('Sessions animées', $animees)
                ->description('Sessions terminées')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color('success'),

            Stat::make('Mes sessions à venir', $aVenir)
                ->description('En cours ou pas encore commencées')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),

            Stat::make('Mes inscrits', $inscrits)
                ->description('Toutes mes sessions')
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->color('primary'),

            Stat::make('Taux de présence', $taux)
                ->description('Sur les journées pointées')
                ->descriptionIcon(Heroicon::OutlinedHandRaised)
                ->color('warning'),
        ];
    }
}