<?php

namespace App\Filament\Resources\Comptes\Tables;

use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** La liste de tous les comptes de la plateforme. */
class ComptesTable
{
    /** Double authentification active : Sitael (Fortify) ou back-office (Filament). */
    public static function deuxFacteurs(User $user): bool
    {
        return filled($user->two_factor_confirmed_at) || filled($user->getAppAuthenticationSecret());
    }

    /** « Désactivé », « E-mail non confirmé » ou « Actif ». */
    public static function etat(User $user): string
    {
        return match (true) {
            $user->estDesactive() => 'Désactivé',
            ! $user->hasVerifiedEmail() => 'E-mail non confirmé',
            default => 'Actif',
        };
    }

    public static function couleurEtat(string $etat): string
    {
        return match ($etat) {
            'Désactivé' => 'warning',
            'E-mail non confirmé' => 'gray',
            default => 'success',
        };
    }

    public static function couleurType(string $type): string
    {
        return match ($type) {
            'Administrateur' => 'primary',
            'Formateur' => 'warning',
            default => 'info',
        };
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Personne')
                    ->description(fn (User $record) => $record->email)
                    ->weight('semibold')
                    ->searchable(['name', 'email']),

                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->state(fn (User $record) => $record->typeCompte())
                    ->color(fn (string $state) => self::couleurType($state)),

                TextColumn::make('organisations_count')
                    ->label('Organisations')
                    ->formatStateUsing(fn (User $record, $state) => $record->estDuBackOffice()
                        ? '—'
                        : ((int) $state === 0 ? 'Aucune' : (string) $state)),

                TextColumn::make('created_at')
                    ->label('Inscrit le')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('derniere_connexion_le')
                    ->label('Dernière connexion')
                    ->since()
                    ->placeholder('jamais')
                    ->sortable(),

                TextColumn::make('etat')
                    ->label('État')
                    ->badge()
                    ->state(fn (User $record) => self::etat($record).(self::deuxFacteurs($record) ? ' · 2FA' : ''))
                    ->color(fn (User $record) => self::couleurEtat(self::etat($record))),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Type')
                    ->options([
                        'client' => 'Client Sitael',
                        'formateur' => 'Formateur',
                        'admin' => 'Administrateur',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'client' => $query->whereNull('role_plateforme'),
                        'formateur', 'admin' => $query->where('role_plateforme', $data['value']),
                        default => $query,
                    }),

                SelectFilter::make('etat')
                    ->label('État')
                    ->options([
                        'actif' => 'Actif',
                        'desactive' => 'Désactivé',
                        'non_confirme' => 'E-mail non confirmé',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'actif' => $query->whereNull('desactive_le')->whereNotNull('email_verified_at'),
                        'desactive' => $query->whereNotNull('desactive_le'),
                        'non_confirme' => $query->whereNull('desactive_le')->whereNull('email_verified_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('Voir'),
            ]);
    }
}