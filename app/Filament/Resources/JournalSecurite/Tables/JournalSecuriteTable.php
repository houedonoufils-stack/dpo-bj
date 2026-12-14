<?php

namespace App\Filament\Resources\JournalSecurite\Tables;

use App\Enums\AccesAdmin;
use App\Enums\EvenementSecurite;
use App\Filament\Resources\Comptes\CompteResource;
use App\Models\JournalSecurite;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Le tableau du journal de sécurité : le plus récent en premier. */
class JournalSecuriteTable
{
    public const ESPACES = [
        'site' => 'Site dpo.bj',
        'sitael' => 'Sitael',
        'back-office' => 'Back-office',
        'systeme' => 'Tâche automatique',
    ];

    /** « Compte n° 12 », avec le nom en dessous s'il existe encore. */
    private static function compte(mixed $id): ?string
    {
        return blank($id) ? null : 'Compte n° '.(int) $id;
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y à H:i:s')
                    ->sortable(),

                TextColumn::make('evenement')
                    ->label('Événement')
                    ->badge()
                    ->formatStateUsing(fn (EvenementSecurite $state) => $state->label())
                    ->color(fn (JournalSecurite $record) => EvenementSecurite::couleurNiveau($record->niveau)),

                TextColumn::make('espace')
                    ->label('Où')
                    ->formatStateUsing(fn (string $state) => self::ESPACES[$state] ?? $state),

                TextColumn::make('compte_id')
                    ->label('Compte concerné')
                    ->formatStateUsing(fn (mixed $state) => self::compte($state))
                    ->description(fn (JournalSecurite $record) => $record->compte_id === null
                        ? null
                        : ($record->compte?->name ?? 'compte supprimé'))
                    ->url(fn (JournalSecurite $record) => $record->compte && User::connecteA(AccesAdmin::ComptesVoir)
                        ? CompteResource::getUrl('view', ['record' => $record->compte])
                        : null)
                    ->placeholder('—'),

                TextColumn::make('auteur_id')
                    ->label('Par')
                    ->formatStateUsing(fn (mixed $state, JournalSecurite $record) => (int) $state === (int) $record->compte_id
                        ? 'lui-même'
                        : self::compte($state))
                    ->placeholder('non connecté'),

                TextColumn::make('source')
                    ->label('Source')
                    ->fontFamily(FontFamily::Mono)
                    ->formatStateUsing(fn (?string $state) => $state ? substr($state, 0, 8) : null)
                    ->tooltip('Empreinte de l\'adresse IP : même empreinte = même source. L\'adresse elle-même n\'est pas gardée.')
                    ->placeholder('—'),

                TextColumn::make('details')
                    ->label('Détails')
                    ->state(fn (JournalSecurite $record) => $record->resume())
                    ->wrap()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('niveau')
                    ->label('Niveau')
                    ->options([
                        'alerte' => 'Alerte',
                        'attention' => 'À surveiller',
                        'info' => 'Info',
                    ]),

                SelectFilter::make('evenement')
                    ->label('Événement')
                    ->multiple()
                    ->options(EvenementSecurite::options()),

                SelectFilter::make('espace')
                    ->label('Où')
                    ->options(self::ESPACES),

                SelectFilter::make('source')
                    ->label('Même source que…')
                    ->options(fn () => JournalSecurite::query()
                        ->whereNotNull('source')
                        ->where('created_at', '>=', now()->subDays(7))
                        ->distinct()
                        ->limit(200)
                        ->pluck('source', 'source')
                        ->map(fn (string $s) => substr($s, 0, 8))
                        ->all())
                    ->searchable(),

                Filter::make('periode')
                    ->schema([
                        DatePicker::make('du')->label('Du'),
                        DatePicker::make('au')->label('Au'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['du'] ?? null, fn (Builder $q, $du) => $q->whereDate('created_at', '>=', $du))
                        ->when($data['au'] ?? null, fn (Builder $q, $au) => $q->whereDate('created_at', '<=', $au))),
            ])
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Aucun événement pour ces filtres');
    }
}
