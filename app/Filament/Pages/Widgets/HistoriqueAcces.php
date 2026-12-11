<?php

namespace App\Filament\Pages\Widgets;

use App\Models\AccesHistorique;
use App\Models\User;
use App\Support\AccesAdministrateurs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Sous la page des accès : qui a changé quoi, quand. */
class HistoriqueAcces extends TableWidget
{
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return User::connecteEstAdminPrincipal();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Historique des accès')
            ->query(fn () => AccesHistorique::query()->with(['admin', 'modifiePar'])->latest('created_at')->latest('id'))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y à H:i'),
                TextColumn::make('modifiePar.name')->label('Par')->placeholder('—'),
                TextColumn::make('admin.name')->label('Administrateur')->placeholder('—'),
                TextColumn::make('changement')
                    ->label('Changement')
                    ->state(fn (AccesHistorique $record) => AccesAdministrateurs::resume($record)),
            ])
            ->paginated([10])
            ->emptyStateHeading('Aucun changement d\'accès pour l\'instant');
    }
}
