<?php

namespace App\Filament\Resources\Organisations;

use App\Enums\AccesAdmin;
use App\Filament\Resources\Organisations\Pages\ListOrganisations;
use App\Filament\Resources\Organisations\Pages\ViewOrganisation;
use App\Filament\Resources\Organisations\Schemas\OrganisationInfolist;
use App\Filament\Resources\Organisations\Tables\OrganisationsTable;
use App\Models\Team;
use App\Models\User;
use App\Support\ValidationOrganisations;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Back-office › Clients Sitael › Organisations.
 *
 * Réservé à l'admin, en LECTURE SEULE. On n'affiche que des informations de compte
 * et des NOMBRES : jamais le contenu des registres, violations ou AIPD des clients.
 */
class OrganisationResource extends Resource
{
    protected static ?string $model = Team::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Clients Sitael';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'organisation';

    protected static ?string $pluralModelLabel = 'organisations';

    protected static ?string $navigationLabel = 'Organisations';

    protected static ?string $slug = 'organisations';

    protected static ?string $recordTitleAttribute = 'name';

        /**
     * Ne pas utiliser TeamPolicy (faite pour Sitael : seuls les membres voient leur organisation).
     * L'accès au back-office est contrôlé par canAccess() : l'admin seulement.
     * Créer, modifier, supprimer : impossible, il n'y a ni page ni bouton pour le faire.
     */
    protected static bool $shouldSkipAuthorization = true;

    /** Jamais l'espace personnel : seulement les vraies organisations clientes. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_personal', false);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrganisationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrganisationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganisations::route('/'),
            'view' => ViewOrganisation::route('/{record}'),
        ];
    }

    // ---------- Les droits : l'admin regarde, personne ne modifie ----------
    // On remplace les règles de TeamPolicy (faites pour Sitael, où seuls les membres voient leur organisation).

    /** Le badge du menu : le nombre d'organisations qui attendent une vérification. */
    public static function getNavigationBadge(): ?string
    {
        $nombre = ValidationOrganisations::nombreEnAttente();

        return $nombre > 0 ? (string) $nombre : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Organisations à vérifier';
    }

    public static function canAccess(): bool
    {
        return User::connecteA(AccesAdmin::Organisations);
    }

    public static function canViewAny(): bool
    {
        return User::connecteA(AccesAdmin::Organisations);
    }

    public static function canView(Model $record): bool
    {
        return User::connecteA(AccesAdmin::Organisations);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}