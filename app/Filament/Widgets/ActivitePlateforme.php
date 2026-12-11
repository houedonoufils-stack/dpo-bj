<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Models\User;
use App\Support\IndicateursPlateforme;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;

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
        return User::connecteA(AccesAdmin::TableauDeBord);
    }

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $a = IndicateursPlateforme::activite();

        return [
            Stat::make('Encaissé ce mois (TTC)', self::montant($a['mois']['ttc']))
                ->description(self::paiements($a['mois']['nombre']).' · dont TVA '.self::fcfa($a['mois']['tva']))
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('gray'),

            Stat::make('Encaissé en '.now()->year.' (TTC)', self::montant($a['annee']['ttc']))
                ->description(self::paiements($a['annee']['nombre']).' · dont TVA '.self::fcfa($a['annee']['tva']))
                ->descriptionIcon(Heroicon::OutlinedChartBar)
                ->color('gray'),

            Stat::make('Essais en cours', $a['essais_en_cours'])
                ->description($a['essais_bientot_finis'] > 0
                    ? "{$a['essais_bientot_finis']} finissent dans 3 jours : à relancer"
                    : 'Aucun ne finit dans les 3 jours')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($a['essais_bientot_finis'] > 0 ? 'warning' : 'gray'),

            Stat::make('Violations en cours chez les clients', $a['violations_en_cours'])
                ->description($a['violations_en_cours'] > 0 ? 'Ligne prioritaire du support' : 'Aucune violation en cours')
                ->descriptionIcon(Heroicon::OutlinedShieldExclamation)
                ->color($a['violations_en_cours'] > 0 ? 'danger' : 'gray'),
        ];
    }

    /** « 236 000 » en grand, « FCFA » en petit : le montant tient sur une ligne. */
    private static function montant(int $fcfa): HtmlString
    {
        return new HtmlString(e(number_format($fcfa, 0, ',', ' '))
            .'<span style="font-family:\'Plus Jakarta Sans\',system-ui,sans-serif;font-size:.45em;-weight:600;color:#64748B;margin-left:.3em">FCFA</span>');
    }

    private static function fcfa(int $fcfa): string
    {
        return number_format($fcfa, 0, ',', ' ').' FCFA';
    }

    private static function paiements(int $nombre): string
    {
        return $nombre.' paiement'.($nombre > 1 ? 's' : '');
    }
}