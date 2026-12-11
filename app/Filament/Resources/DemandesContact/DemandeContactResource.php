<?php

namespace App\Filament\Resources\DemandesContact;

use App\Enums\AccesAdmin;
use App\Enums\StatutDemande;
use App\Filament\Resources\DemandesContact\Pages\ListDemandesContact;
use App\Filament\Resources\DemandesContact\Pages\ViewDemandeContact;
use App\Filament\Resources\DemandesContact\Schemas\DemandeContactInfolist;
use App\Filament\Resources\DemandesContact\Tables\DemandesContactTable;
use App\Models\DemandeContact;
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
 * Back-office › Support › Demandes de contact.
 * L'admin suit les demandes (statut). Il ne modifie jamais ce que la personne a écrit.
 */
class DemandeContactResource extends Resource
{
    protected static ?string $model = DemandeContact::class;

    /** Réservé à l'admin (canAccess) : pas de Policy à consulter. */
    protected static bool $shouldSkipAuthorization = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Support';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Demandes de contact';

    protected static ?string $modelLabel = 'demande de contact';

    protected static ?string $pluralModelLabel = 'demandes de contact';

    protected static ?string $slug = 'demandes-contact';

    public static function canAccess(): bool
    {
        return User::connecteA(AccesAdmin::Demandes);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    /** Pas de suppression à la main : la suppression est automatique après 3 ans. */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** Le petit chiffre à côté du menu : les demandes nouvelles. */
    public static function getNavigationBadge(): ?string
    {
        $nouvelles = DemandeContact::query()->where('statut', StatutDemande::Nouvelle->value)->count();

        return $nouvelles > 0 ? (string) $nouvelles : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Demandes nouvelles, à traiter';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('traiteePar');
    }

    public static function infolist(Schema $schema): Schema
    {
        return DemandeContactInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DemandesContactTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDemandesContact::route('/'),
            'view' => ViewDemandeContact::route('/{record}'),
        ];
    }
}