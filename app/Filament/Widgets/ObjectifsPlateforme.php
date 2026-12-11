<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Models\User;
use App\Support\IndicateursPlateforme;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;

/**
 * Tableau de bord de l'admin : les 6 objectifs à 12 mois (cibles dans config/objectifs.php).
 */
class ObjectifsPlateforme extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Objectifs à 12 mois';

    protected ?string $description = 'Cibles à ajuster après l\'étude de marché (config/objectifs.php).';

    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::TableauDeBord);
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $o = IndicateursPlateforme::objectifs();

        return [
            $this->carte('Organisations clientes actives', $o['organisations_actives'], fn ($v) => self::nombre($v), fn ($c) => self::nombre($c)),
            $this->carte('Conversion essai → abonnement', $o['conversion_essai'], fn ($v) => "{$v} %", fn ($c) => "{$c} %"),
            $this->carte('Délai moyen pour un premier plan de formalités', $o['delai_premier_plan_jours'], fn ($v) => str_replace('.', ',', (string) $v).' j', fn ($c) => "max. {$c} j", auPlus: true),
            $this->carte('Dossiers APDP préparés dans l\'outil', $o['dossiers_apdp'], fn ($v) => self::nombre($v), fn ($c) => self::nombre($c)),
            $this->carte('Violations notifiées dans les 72 h', $o['violations_72h'], fn ($v) => "{$v} %", fn ($c) => "{$c} %"),
            $this->carte('Taux de résiliation mensuel', $o['resiliation_mensuelle'], fn ($v) => "{$v} %", fn ($c) => "max. {$c} %", auPlus: true),
        ];
    }

    /**
     * Une carte : la valeur en grand, la cible en petit et en gris, une barre, puis un badge et le détail.
     *
     * @param  array{valeur: int|float|null, cible: int|float, atteint: bool|null, detail: string}  $i
     */
    private function carte(string $titre, array $i, callable $valeur, callable $cible, bool $auPlus = false): Stat
    {
        $sansDonnees = $i['valeur'] === null;
        $atteint = $i['atteint'] === true;

        $grand = $sansDonnees ? '—' : e($valeur($i['valeur']));
        $petit = '<span style="font-family:\'Plus Jakarta Sans\',system-ui,sans-serif;font-size:.5em;font-weight:600;color:#64748B;margin-left:.35em">/ '.e($cible($i['cible'])).'</span>';

        // Remplissage de la barre : jusqu'à la cible (ou, pour « au plus », 100 % quand on reste dessous)
        $pourcent = match (true) {
            $sansDonnees => 0,
            $atteint => 100,
            $auPlus => (int) min(100, round($i['cible'] * 100 / max($i['valeur'], 0.0001))),
            default => (int) min(100, round($i['valeur'] * 100 / max($i['cible'], 1))),
        };
        $couleurBarre = $atteint ? '#16A34A' : '#0284C7';

        [$badge, $fondBadge, $texteBadge] = match (true) {
            $sansDonnees => ['Pas encore de données', '#F1F5F9', '#475569'],
            $atteint => ['Atteint', '#DCFCE7', '#166534'],
            default => ['En cours', '#E0F2FE', '#075985'],
        };

        $description = '<span style="display:block;height:6px;background:#F1F5F9;border-radius:99px;overflow:hidden;margin:4px 0 10px">'
            .'<span style="display:block;height:6px;width:'.$pourcent.'%;background:'.$couleurBarre.'"></span></span>'
            .'<span style="display:inline-block;font-size:11px;font-weight:700;padding:1px 8px;border-radius:99px;background:'.$fondBadge.';color:'.$texteBadge.';margin-right:6px">'.$badge.'</span>'
            .'<span style="color:#475569">'.e($sansDonnees ? 'Cible : '.$cible($i['cible']) : $i['detail']).'</span>';

        return Stat::make($titre, new HtmlString($grand.$petit))
            ->description(new HtmlString($description))
            ->color('gray');
    }

    private static function nombre(int|float $n): string
    {
        return number_format($n, 0, ',', ' ');
    }
}