<?php

namespace App\Filament\Resources\Paiements\Tables;

use App\Enums\StatutPaiement;
use App\Models\Paiement;
use App\Support\PaiementFedapay;
use App\Support\Tarifs;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Support\Reglages;

/**
 * Le tableau des paiements FedaPay. Lecture seule : on télécharge un reçu, on redemande
 * l'état à FedaPay, on regarde le détail. On ne modifie jamais un paiement.
 */
class PaiementsTable
{
    /** Le moyen de paiement renvoyé par FedaPay, en clair (le même que sur le reçu). */
    public const MOYENS = [
        'mtn' => 'MTN MoMo',
        'mtn_open' => 'MTN MoMo',
        'moov' => 'Moov Money',
        'celtiis_bj' => 'Celtiis Cash',
        'card' => 'Carte',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('numero')
                    ->label('N° de reçu')
                    ->searchable()
                    ->weight(FontWeight::Bold)
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->state(fn (Paiement $record) => $record->paye_le ?? $record->created_at)
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('team.name')
                    ->label('Organisation')
                    ->searchable(),

                TextColumn::make('offre')
                    ->label('Offre')
                    ->state(fn (Paiement $record) => $record->abonnement?->nomOffre()),

                TextColumn::make('periode')
                    ->label('Période couverte')
                    ->state(fn (Paiement $record) => $record->periode_debut && $record->periode_fin
                        ? $record->periode_debut->format('d/m/Y').' → '.$record->periode_fin->format('d/m/Y')
                        : null)
                    ->placeholder('—'),

                TextColumn::make('montant_ttc')
                    ->label('Montant TTC')
                    ->formatStateUsing(fn (int $state) => Tarifs::format($state))
                    ->sortable()
                    ->summarize(
                        Sum::make()
                            ->label('Total payé')
                            ->query(fn ($query) => $query->where('statut', StatutPaiement::Paye->value))
                            ->formatStateUsing(fn ($state) => Tarifs::format((int) $state))
                    ),

                TextColumn::make('moyen')
                    ->label('Moyen')
                    ->formatStateUsing(fn (?string $state) => self::MOYENS[$state] ?? ucfirst(str_replace('_', ' ', (string) $state)))
                    ->placeholder('—'),

                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (StatutPaiement $state) => $state->label())
                    ->color(fn (StatutPaiement $state) => self::couleur($state))
                    // Un paiement resté « en cours » plus d'une heure est à vérifier
                    ->description(fn (Paiement $record) => $record->estEnAttente() && $record->created_at->lt(now()->subHours(Reglages::get('alertes.paiement_bloque_heures')))
                        ? 'depuis '.$record->created_at->diffForHumans(null, true)
                        : null),
 
                TextColumn::make('fedapay_id')
                    ->label('Référence FedaPay')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options(collect(StatutPaiement::cases())->mapWithKeys(fn (StatutPaiement $s) => [$s->value => $s->label()])->all()),

                SelectFilter::make('offre')
                    ->label('Offre')
                    ->options(collect(Tarifs::offres())->pluck('nom', 'slug')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('abonnement', fn ($q) => $q->where('offre', $data['value']))
                        : $query),

                Filter::make('periode')
                    ->label('Période')
                    ->schema([
                        DatePicker::make('du')->label('Du')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('au')->label('Au')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['du'] ?? null, fn ($q, $du) => $q->whereDate('created_at', '>=', $du))
                        ->when($data['au'] ?? null, fn ($q, $au) => $q->whereDate('created_at', '<=', $au))),
            ])
            ->recordActions([
                Action::make('recu')
                    ->label('Reçu PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Paiement $record) => route('backoffice.recu', $record))
                    ->visible(fn (Paiement $record) => $record->estPaye()),

                Action::make('verifier')
                    ->label('Vérifier')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->visible(fn (Paiement $record) => $record->estEnAttente() && $record->fedapay_id !== null)
                    ->action(function (Paiement $record) {
                        $apres = app(PaiementFedapay::class)->synchroniser($record);

                        Notification::make()
                            ->title($apres->estEnAttente()
                                ? 'Toujours en attente chez FedaPay'
                                : 'Paiement mis à jour : '.$apres->statut->label())
                            ->color($apres->estPaye() ? 'success' : 'info')
                            ->send();
                    }),

                ViewAction::make()->label('Détail'),
            ])
            ->emptyStateHeading('Aucun paiement pour le moment');
    }

    public static function couleur(StatutPaiement $statut): string
    {
        return match ($statut) {
            StatutPaiement::Paye => 'success',
            StatutPaiement::EnAttente => 'info',
            StatutPaiement::Refuse => 'danger',
            StatutPaiement::Annule => 'gray',
        };
    }
}