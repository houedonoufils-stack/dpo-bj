<?php

namespace App\Filament\Resources\DemandesContact\Schemas;

use App\Enums\StatutDemande;
use App\Models\DemandeContact;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** La fiche d'une demande : ce que la personne a écrit (jamais modifiable), la prospection, le suivi. */
class DemandeContactInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('La demande')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('nom')->label('Nom'),
                        TextEntry::make('organisation')->label('Organisation'),
                        TextEntry::make('objet')
                            ->label('Objet')
                            ->formatStateUsing(fn (string $state) => DemandeContact::OBJETS[$state] ?? $state),
                        TextEntry::make('email')->label('E-mail')->copyable(),
                        TextEntry::make('telephone')->label('Téléphone')->placeholder('Non donné'),
                        TextEntry::make('created_at')->label('Reçue le')->dateTime('d/m/Y à H:i'),
                        TextEntry::make('message')
                            ->label('Message')
                            ->placeholder('Pas de message')
                            ->extraAttributes(['style' => 'white-space: pre-line'])
                            ->columnSpanFull(),
                    ]),

                Section::make('Prospection')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('accord')
                            ->label('Accord pour recevoir nos offres')
                            ->state(fn (DemandeContact $record) => self::accord($record))
                            ->color(fn (DemandeContact $record) => $record->consentement_prospection ? 'success' : 'gray')
                            ->weight('semibold'),
                        TextEntry::make('consentement_texte')
                            ->label('Texte affiché au moment de l\'accord')
                            ->visible(fn (DemandeContact $record) => filled($record->consentement_texte)),
                    ]),

                Section::make('Suivi')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('statut')
                            ->label('Statut')
                            ->badge()
                            ->formatStateUsing(fn (StatutDemande $state) => $state->label())
                            ->color(fn (StatutDemande $state) => $state->couleur()),
                        TextEntry::make('traiteePar.name')->label('Dernier changement par')->placeholder('—'),
                        TextEntry::make('traitee_le')->label('Close le')->dateTime('d/m/Y à H:i')->placeholder('—'),
                        TextEntry::make('suppression')
                            ->label('Suppression automatique le')
                            ->state(fn (DemandeContact $record) => $record->supprimeeLe()->format('d/m/Y')),
                    ]),
            ]);
    }

    /** « Acceptée le … », « Retirée le … » ou « Non acceptée ». */
    private static function accord(DemandeContact $demande): string
    {
        if ($demande->consentement_prospection) {
            return 'Acceptée le '.$demande->consentement_le?->format('d/m/Y à H:i');
        }

        if ($demande->prospection_retiree_le) {
            return 'Retirée le '.$demande->prospection_retiree_le->format('d/m/Y à H:i')
                .' (acceptée le '.$demande->consentement_le?->format('d/m/Y').')';
        }

        return 'Non acceptée';
    }
}