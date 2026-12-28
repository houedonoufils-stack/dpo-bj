<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Enums\StatutAbonnement;
use App\Models\Team;
use App\Models\User;
use App\Support\IndicateursPlateforme;
use App\Support\Reglages;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\HtmlString;

/**
 * Tableau de bord de l'admin : les essais qui finissent bientôt, à relancer (seuil dans les Réglages).
 * L'essai gratuit est supprimé (22/12) : ce bloc ne s'affiche plus que s'il reste d'anciens essais en cours.
 */
class EssaisARelancer extends TableWidget
{
    protected static ?int $sort = 12;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::TableauDeBord)
            && IndicateursPlateforme::essaisEnCours(now())->exists();
    }

    public function table(Table $table): Table
    {
        $jours = (int) Reglages::get('alertes.essai_relance_jours');

        return $table
            ->heading('À relancer : essais qui finissent dans '.$jours.' jour(s) ou moins')
            ->query(fn () => IndicateursPlateforme::essaisEnCours(now())
                ->where('essai_jusqu_au', '<=', now()->addDays($jours))
                ->withExists(['abonnements as offre_choisie' => fn ($q) => $q->where('statut', StatutAbonnement::EnAttente->value)])
                ->orderBy('essai_jusqu_au'))
            ->columns([
                TextColumn::make('name')->label('Organisation')->weight('bold'),
                TextColumn::make('essai_jusqu_au')->label('Fin d\'essai')->date('d/m/Y'),
                TextColumn::make('situation')
                    ->label('Situation')
                    ->state(fn (Team $team) => $team->offre_choisie ? 'Offre choisie, non payée' : 'Aucune offre choisie')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Offre choisie, non payée' ? 'warning' : 'gray'),
            ])
            ->paginated(false)
            ->emptyState(new HtmlString('<div style="padding:18px 24px;color:#475569;font-size:14px">✓ Aucun essai ne finit dans les '.$jours.' prochains jours.</div>'));
    }
}