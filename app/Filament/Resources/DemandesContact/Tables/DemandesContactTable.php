<?php

namespace App\Filament\Resources\DemandesContact\Tables;

use App\Enums\StatutDemande;
use App\Models\DemandeContact;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use App\Support\Reglages;

/** La liste des demandes de contact. Par défaut : seulement celles à traiter. */
class DemandesContactTable
{
    /** Nouvelle depuis plus de 48 h : la promesse du formulaire n'est pas tenue. */
    public static function enRetard(DemandeContact $demande): bool
    {
        return $demande->statut === StatutDemande::Nouvelle
            && $demande->created_at->lt(now()->subDays(Reglages::get('alertes.demande_contact_jours')));
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Reçue le')
                    ->dateTime('d/m/Y')
                    ->description(fn (DemandeContact $record) => $record->created_at->diffForHumans())
                    ->color(fn (DemandeContact $record) => self::enRetard($record) ? 'warning' : null)
                    ->weight(fn (DemandeContact $record) => self::enRetard($record) ? 'bold' : null)
                    ->sortable(),

                TextColumn::make('nom')
                    ->label('Personne · organisation')
                    ->description(fn (DemandeContact $record) => $record->organisation)
                    ->weight('semibold')
                    ->searchable(['nom', 'organisation', 'email']),

                TextColumn::make('objet')
                    ->label('Objet')
                    ->formatStateUsing(fn (string $state) => DemandeContact::OBJETS[$state] ?? $state),

                TextColumn::make('prospection')
                    ->label('Prospection')
                    ->state(fn (DemandeContact $record) => $record->consentement_prospection ? 'Oui' : 'Non')
                    ->color(fn (string $state) => $state === 'Oui' ? 'success' : 'gray'),

                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (StatutDemande $state) => $state->label())
                    ->color(fn (StatutDemande $state) => $state->couleur()),

                TextColumn::make('traiteePar.name')
                    ->label('Traitée par')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options(StatutDemande::options())
                    ->multiple()
                    ->default([StatutDemande::Nouvelle->value, StatutDemande::EnCours->value]),

                SelectFilter::make('objet')
                    ->label('Objet')
                    ->options(DemandeContact::OBJETS),

                TernaryFilter::make('consentement_prospection')
                    ->label('Prospection')
                    ->placeholder('Toutes')
                    ->trueLabel('Acceptée')
                    ->falseLabel('Non acceptée'),
            ])
            ->recordActions([
                ViewAction::make()->label('Ouvrir'),
            ])
            ->emptyStateHeading('Aucune demande à afficher')
            ->emptyStateDescription('Avec le filtre par défaut, seules les demandes nouvelles ou en cours sont affichées.');
    }
} 