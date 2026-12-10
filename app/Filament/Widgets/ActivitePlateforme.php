<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Support\IndicateursPlateforme;
use App\Support\Tarifs;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Tableau de bord de l'admin : l'argent encaissé, les essais en cours, les violations en cours.
 */
class ActivitePlateforme extends StatsOverviewWidget
{
    protected static ?int $sort = 11;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Activité';

    public static function canView(): bool
    {
        return User::connecteEstAdmin();
    }

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $a = IndicateursPlateforme::activite();

        return [
            Stat::make('Encaissé ce mois (TTC)', Tarifs::format($a['mois']['ttc']))
                ->description(self::paiements($a['mois']['nombre']).' · dont TVA '.Tarifs::format($a['mois']['tva']))
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),

            Stat::make('Encaissé en '.now()->year.' (TTC)', Tarifs::format($a['annee']['ttc']))
                ->description(self::paiements($a['annee']['nombre']).' · dont TVA '.Tarifs::format($a['annee']['tva']))
                ->descriptionIcon(Heroicon::OutlinedChartBar)
                ->color('primary'),

            Stat::make('Essais en cours', $a['essais_en_cours'])
                ->description($a['essais_bientot_finis'] > 0
                    ? "{$a['essais_bientot_finis']} finissent dans 3 jours ou moins : à relancer"
                    : 'Aucun ne finit dans les 3 prochains jours')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($a['essais_bientot_finis'] > 0 ? 'warning' : 'gray'),

            Stat::make('Violations en cours chez les clients', $a['violations_en_cours'])
                ->description($a['violations_en_cours'] > 0
                    ? 'Ligne prioritaire du support · nombre seulement'
                    : 'Aucune violation en cours')
                ->descriptionIcon(Heroicon::OutlinedShieldExclamation)
                ->color($a['violations_en_cours'] > 0 ? 'danger' : 'success'),
        ];
    }

    private static function paiements(int $nombre): string
    {
        return $nombre.' paiement'.($nombre > 1 ? 's' : '');
    }
}