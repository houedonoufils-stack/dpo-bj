<?php

namespace App\Filament\Resources\Paiements;

use App\Enums\AccesAdmin;
use App\Filament\Resources\Paiements\Pages\ListPaiements;
use App\Filament\Resources\Paiements\Pages\ViewPaiement;
use App\Filament\Resources\Paiements\Schemas\PaiementInfolist;
use App\Filament\Resources\Paiements\Tables\PaiementsTable;
use App\Models\Paiement;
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
 * Back-office › Clients Sitael › Paiements.
 *
 * Réservé à l'admin, en LECTURE SEULE : un paiement n'est jamais créé, modifié
 * ni marqué « payé » à la main. Seul FedaPay le confirme (retour ou webhook).
 */
class PaiementResource extends Resource
{
    protected static ?string $model = Paiement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Clients Sitael';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'paiement';

    protected static ?string $pluralModelLabel = 'paiements';

    protected static ?string $navigationLabel = 'Paiements';

    protected static ?string $slug = 'paiements';

    // Accès contrôlé par canAccess() (admin seulement) ; aucune page ni bouton pour créer ou modifier
    protected static bool $shouldSkipAuthorization = true;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['team', 'abonnement']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PaiementInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaiementsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaiements::route('/'),
            'view' => ViewPaiement::route('/{record}'),
        ];
    }
    
    public static function canAccess(): bool
    {
        return User::connecteA(AccesAdmin::Paiements);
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