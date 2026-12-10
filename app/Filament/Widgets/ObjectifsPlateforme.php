<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Support\IndicateursPlateforme;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Tableau de bord de l'admin : les 6 objectifs à 12 mois (cibles dans config/objectifs.php).
 */
class ObjectifsPlateforme extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Objectifs à 12 mois';

    protected ?string $description = 'Cibles proposées dans le cahier des charges, à ajuster après l\'étude de marché.';

    // Chiffres de l'entreprise : réservés à l'admin, jamais au formateur
    public static function canView(): bool
    {
        return User::connecteEstAdmin();
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $o = IndicateursPlateforme::objectifs();

        return [
            $this->carte(
                'Organisations clientes actives',
                $o['organisations_actives'],
                fn ($v) => self::nombre($v),
                fn ($c) => self::nombre($c),
            ),
            $this->carte(
                'Conversion essai → abonnement',
                $o['conversion_essai'],
                fn ($v) => "{$v} %",
                fn ($c) => "{$c} %",
            ),
            $this->carte(
                'Délai moyen pour un premier plan de formalités',
                $o['delai_premier_plan_jours'],
                fn ($v) => str_replace('.', ',', (string) $v).' j',
                fn ($c) => "≤ {$c} j",
            ),
            $this->carte(
                'Dossiers APDP préparés dans l\'outil',
                $o['dossiers_apdp'],
                fn ($v) => self::nombre($v),
                fn ($c) => self::nombre($c),
            ),
            $this->carte(
                'Violations notifiées dans les 72 h',
                $o['violations_72h'],
                fn ($v) => "{$v} %",
                fn ($c) => "{$c} %",
            ),
            $this->carte(
                'Taux de résiliation mensuel',
                $o['resiliation_mensuelle'],
                fn ($v) => "{$v} %",
                fn ($c) => "≤ {$c} %",
            ),
        ];
    }

    /**
     * Une carte : « valeur / cible », en vert si l'objectif est atteint.
     *
     * @param  array{valeur: int|float|null, cible: int|float, atteint: bool|null, detail: string}  $indicateur
     */
    private function carte(string $titre, array $indicateur, callable $valeur, callable $cible): Stat
    {
        if ($indicateur['valeur'] === null) {
            return Stat::make($titre, '—')
                ->description('Pas encore de données · cible : '.$cible($indicateur['cible']))
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('gray');
        }

        $atteint = $indicateur['atteint'] === true;

        return Stat::make($titre, $valeur($indicateur['valeur']).' / '.$cible($indicateur['cible']))
            ->description(($atteint ? 'Cible atteinte · ' : '').$indicateur['detail'])
            ->descriptionIcon($atteint ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedArrowTrendingUp)
            ->color($atteint ? 'success' : 'primary');
    }

    private static function nombre(int|float $n): string
    {
        return number_format($n, 0, ',', ' ');
    }
}