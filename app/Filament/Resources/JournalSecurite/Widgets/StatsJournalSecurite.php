<?php

namespace App\Filament\Resources\JournalSecurite\Widgets;

use App\Enums\EvenementSecurite;
use App\Models\JournalSecurite;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** En haut du journal : les dernières 24 heures. */
class StatsJournalSecurite extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $depuis = now()->subDay();
        $compter = fn (EvenementSecurite $e) => JournalSecurite::query()
            ->where('evenement', $e->value)
            ->where('created_at', '>=', $depuis)
            ->count();

        $echecs = $compter(EvenementSecurite::ConnexionEchouee);
        $blocages = $compter(EvenementSecurite::LimiteAtteinte);
        $refus = $compter(EvenementSecurite::AccesRefuse);
        $alertes = JournalSecurite::query()->where('niveau', 'alerte')->where('created_at', '>=', $depuis)->count();

        return [
            Stat::make('Connexions échouées', $echecs)
                ->description('Dernières 24 heures')
                ->color($echecs >= 20 ? 'warning' : 'gray'),

            Stat::make('Blocages (trop de tentatives)', $blocages)
                ->description('Une ligne par minute et par source')
                ->color($blocages > 0 ? 'warning' : 'gray'),

            Stat::make('Accès refusés', $refus)
                ->description('Pages interdites demandées')
                ->color($refus > 0 ? 'warning' : 'gray'),

            Stat::make('Alertes', $alertes)
                ->description($alertes > 0 ? 'À vérifier' : 'Aucune alerte')
                ->color($alertes > 0 ? 'danger' : 'success'),
        ];
    }
}
