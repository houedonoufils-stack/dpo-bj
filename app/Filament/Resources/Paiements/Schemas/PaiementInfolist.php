<?php

namespace App\Filament\Resources\Paiements\Schemas;

use App\Enums\StatutPaiement;
use App\Filament\Resources\Organisations\OrganisationResource;
use App\Filament\Resources\Paiements\Tables\PaiementsTable;
use App\Models\Paiement;
use App\Support\Tarifs;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** La fiche d'un paiement. Aucun numéro de téléphone ni de carte : Sitael ne les reçoit jamais. */
class PaiementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Le paiement')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('numero')->label('N° de reçu')->placeholder('Pas de reçu (paiement non réussi)'),
                        TextEntry::make('statut')
                            ->label('Statut')
                            ->badge()
                            ->formatStateUsing(fn (StatutPaiement $state) => $state->label())
                            ->color(fn (StatutPaiement $state) => PaiementsTable::couleur($state)),
                        TextEntry::make('moyen')
                            ->label('Moyen')
                            ->formatStateUsing(fn (?string $state) => PaiementsTable::MOYENS[$state] ?? $state)
                            ->placeholder('—'),
                        TextEntry::make('montant_ht')->label('Montant HT')->formatStateUsing(fn (int $state) => Tarifs::format($state)),
                        TextEntry::make('tva')->label('TVA')->formatStateUsing(fn (int $state) => Tarifs::format($state)),
                        TextEntry::make('montant_ttc')->label('Montant TTC')->formatStateUsing(fn (int $state) => Tarifs::format($state))->weight('bold'),
                        TextEntry::make('fedapay_id')->label('Référence FedaPay')->copyable()->placeholder('—'),
                        TextEntry::make('created_at')->label('Créé le')->dateTime('d/m/Y à H:i'),
                        TextEntry::make('paye_le')->label('Payé le')->dateTime('d/m/Y à H:i')->placeholder('—'),
                    ]),

                Section::make('L\'organisation et l\'abonnement')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('team.name')
                            ->label('Organisation')
                            ->url(fn (Paiement $record) => $record->team
                                ? OrganisationResource::getUrl('view', ['record' => $record->team])
                                : null)
                            ->color('primary'),
                        TextEntry::make('offre')
                            ->label('Offre')
                            ->state(fn (Paiement $record) => $record->abonnement?->nomOffre()),
                        TextEntry::make('periode')
                            ->label('Période couverte')
                            ->state(fn (Paiement $record) => $record->periode_debut && $record->periode_fin
                                ? $record->periode_debut->format('d/m/Y').' → '.$record->periode_fin->format('d/m/Y')
                                : null)
                            ->placeholder('—'),
                    ]),
            ]);
    }
}