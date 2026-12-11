<?php

namespace App\Filament\Resources\Comptes\Schemas;

use App\Filament\Resources\Comptes\Tables\ComptesTable;
use App\Models\Membership;
use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** La fiche d'un compte : le compte, sa désactivation éventuelle, ses organisations (noms et rôles seulement). */
class CompteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Le compte')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')->label('Nom'),
                        TextEntry::make('email')->label('E-mail')->copyable(),
                        TextEntry::make('type')
                            ->label('Type')
                            ->badge()
                            ->state(fn (User $record) => $record->typeCompte())
                            ->color(fn (string $state) => ComptesTable::couleurType($state)),
                        TextEntry::make('email_verified_at')
                            ->label('E-mail confirmé')
                            ->state(fn (User $record) => $record->email_verified_at
                                ? 'Oui, le '.$record->email_verified_at->format('d/m/Y')
                                : 'Non'),
                        TextEntry::make('deux_facteurs')
                            ->label('Double authentification')
                            ->state(fn (User $record) => ComptesTable::deuxFacteurs($record) ? 'Activée' : 'Non activée'),
                        TextEntry::make('etat')
                            ->label('État')
                            ->badge()
                            ->state(fn (User $record) => ComptesTable::etat($record))
                            ->color(fn (string $state) => ComptesTable::couleurEtat($state)),
                        TextEntry::make('created_at')->label('Inscrit le')->dateTime('d/m/Y à H:i'),
                        TextEntry::make('derniere_connexion_le')->label('Dernière connexion')->dateTime('d/m/Y à H:i')->placeholder('Jamais'),
                    ]),

                Section::make('Désactivation')
                    ->visible(fn (User $record) => $record->estDesactive())
                    ->columns(3)
                    ->schema([
                        TextEntry::make('desactive_le')->label('Désactivé le')->dateTime('d/m/Y à H:i'),
                        TextEntry::make('desactivePar.name')->label('Par')->placeholder('—'),
                        TextEntry::make('desactive_motif')->label('Motif')->columnSpanFull(),
                    ]),

                Section::make('Organisations')
                    ->description('Noms et rôles seulement. Le contenu des organisations n\'est jamais affiché ici.')
                    ->visible(fn (User $record) => ! $record->estDuBackOffice())
                    ->schema([
                        TextEntry::make('organisations')
                            ->hiddenLabel()
                            ->state(fn (User $record) => self::organisations($record))
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->placeholder('Aucune organisation'),
                    ]),
            ]);
    }

    /**
     * « Clinique Exemple · Titulaire du compte · Responsable du traitement », une ligne par organisation.
     *
     * @return list<string>
     */
    private static function organisations(User $user): array
    {
        return $user->teamMemberships()
            ->with('team')
            ->get()
            ->filter(fn (Membership $m) => $m->team && ! $m->team->is_personal)
            ->map(fn (Membership $m) => collect([
                $m->team->name,
                $m->role?->label(),
                $m->role_conformite?->label(),
            ])->filter()->implode(' · '))
            ->values()
            ->all();
    }
}