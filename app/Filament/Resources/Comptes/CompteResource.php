<?php

namespace App\Filament\Resources\Comptes;

use App\Enums\AccesAdmin;
use App\Filament\Resources\Comptes\Pages\ListComptes;
use App\Filament\Resources\Comptes\Pages\ViewCompte;
use App\Filament\Resources\Comptes\Schemas\CompteInfolist;
use App\Filament\Resources\Comptes\Tables\ComptesTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Back-office › Paramètres › Comptes : tous les comptes de la plateforme.
 * Informations du compte seulement, jamais le contenu des organisations.
 */
class CompteResource extends Resource
{
    protected static ?string $model = User::class;

    /** Réservé à l'admin (canAccess) : pas de Policy à consulter. */
    protected static bool $shouldSkipAuthorization = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Comptes';

    protected static ?string $modelLabel = 'compte';

    protected static ?string $pluralModelLabel = 'comptes';

    protected static ?string $slug = 'comptes';

    public static function canAccess(): bool
    {
        return User::connecteA(AccesAdmin::ComptesVoir);
    }

    /** La création d'un administrateur passe par le bouton de la liste (fichier 4). */
    public static function canCreate(): bool
    {
        return false;
    }

    /** L'admin ne modifie jamais le nom, l'e-mail ou le mot de passe d'un autre compte. */
    public static function canEdit(Model $record): bool
    {
        return false;
    }

    /** La suppression passe par le bouton de la fiche, avec ses règles (fichier 4). */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** Avec le nombre d'organisations (sans l'espace personnel). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount(['teams as organisations_count' => fn (Builder $q) => $q->where('teams.is_personal', false)]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CompteInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ComptesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComptes::route('/'),
            'view' => ViewCompte::route('/{record}'),
        ];
    }
}