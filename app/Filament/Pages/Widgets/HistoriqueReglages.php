<?php

namespace App\Filament\Pages\Widgets;

use App\Enums\AccesAdmin;
use App\Models\ReglageHistorique;
use App\Models\User;
use App\Support\Reglages;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Sous la page Réglages : qui a changé quoi, quand, avant → après. */
class HistoriqueReglages extends TableWidget
{
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::Reglages);
    }

    public function table(Table $table): Table
    {
        $libelles = array_map(fn (array $d) => $d['libelle'], Reglages::definitions());

        return $table
            ->heading('Historique des changements')
            ->query(fn () => ReglageHistorique::query()->with('modifiePar')->latest('created_at')->latest('id'))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y à H:i'),
                TextColumn::make('modifiePar.name')->label('Par')->placeholder('—'),
                TextColumn::make('cle')
                    ->label('Réglage')
                    ->formatStateUsing(fn (string $state) => $libelles[$state] ?? $state),
                TextColumn::make('changement')
                    ->label('Avant → après')
                    ->state(fn (ReglageHistorique $record) => ($record->avant ?? '—').' → '.($record->apres ?? '—')),
            ])
            ->paginated([10])
            ->emptyStateHeading('Aucun changement pour l\'instant')
            ->emptyStateDescription('Toutes les valeurs sont celles par défaut.');
    }
}