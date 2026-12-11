<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Enums\StatutAbonnement;
use App\Models\Team;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Tableau de bord de l'admin : les organisations dont l'abonnement finit dans les 30 jours
 * et qui n'ont pas encore renouvelé.
 */
class AbonnementsQuiExpirent extends TableWidget
{
    protected static ?int $sort = 13;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::TableauDeBord);
    }

    public function table(Table $table): Table
    {
        $aujourdhui = now()->toDateString();
        $dans30Jours = now()->addDays(30)->toDateString();
        $actif = StatutAbonnement::Actif->value;

        return $table
            ->heading('Abonnements qui expirent dans les 30 jours')
            ->query(fn () => Team::query()
                ->where('is_personal', false)
                // Un abonnement actif finit dans les 30 jours…
                ->whereHas('abonnements', fn ($q) => $q->where('statut', $actif)
                    ->whereDate('fin_le', '>=', $aujourdhui)
                    ->whereDate('fin_le', '<=', $dans30Jours))
                // … et aucun autre ne prend le relais après (pas encore renouvelé)
                ->whereDoesntHave('abonnements', fn ($q) => $q->where('statut', $actif)
                    ->whereDate('fin_le', '>', $dans30Jours))
                ->withMax(['abonnements as fin_abonnement' => fn ($q) => $q->where('statut', $actif)], 'fin_le')
                ->orderBy('fin_abonnement'))
            ->columns([
                TextColumn::make('name')->label('Organisation')->weight('bold'),
                TextColumn::make('offre')
                    ->label('Offre')
                    ->state(fn (Team $team) => $team->abonnementActif()?->nomOffre() ?? '—'),
                TextColumn::make('fin_abonnement')->label('Fin')->date('d/m/Y'),
            ])
            ->paginated(false)
            ->emptyState(new \Illuminate\Support\HtmlString('<div style="padding:18px 24px;color:#475569;font-size:14px">✓ Aucun abonnement n\'expire dans les 30 prochains jours.</div>'));
    }
}