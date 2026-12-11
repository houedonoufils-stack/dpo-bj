<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Enums\StatutPaiement;
use App\Models\Paiement;
use App\Models\User;
use App\Support\Tarifs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Tableau de bord de l'admin : les 5 derniers paiements FedaPay. */
class DerniersPaiements extends TableWidget
{
    protected static ?int $sort = 14;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::TableauDeBord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Derniers paiements')
            ->query(fn () => Paiement::query()->with(['team', 'abonnement'])->latest('id')->limit(5))
            ->columns([
                TextColumn::make('date')
                    ->label('Date')
                    ->state(fn (Paiement $p) => ($p->paye_le ?? $p->created_at)->format('d/m/Y')),
                TextColumn::make('team.name')->label('Organisation')->weight('bold'),
                TextColumn::make('offre')
                    ->label('Offre')
                    ->state(fn (Paiement $p) => $p->abonnement?->nomOffre() ?? '—'),
                TextColumn::make('montant_ttc')
                    ->label('Montant TTC')
                    ->formatStateUsing(fn (int $state) => Tarifs::format($state)),
                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (StatutPaiement $state) => $state->label())
                    ->color(fn (StatutPaiement $state) => match ($state) {
                        StatutPaiement::Paye => 'success',
                        StatutPaiement::EnAttente => 'info',
                        StatutPaiement::Refuse => 'danger',
                        StatutPaiement::Annule => 'gray',
                    }),
                TextColumn::make('numero')->label('Reçu')->placeholder('—'),
            ])
            ->paginated(false)
            ->emptyState(new \Illuminate\Support\HtmlString('<div style="padding:18px 24px;color:#475569;font-size:14px">Aucun paiement pour le moment.</div>'));
    }
}