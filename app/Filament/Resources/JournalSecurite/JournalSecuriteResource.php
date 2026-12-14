<?php

namespace App\Filament\Resources\JournalSecurite;

use App\Enums\AccesAdmin;
use App\Filament\Resources\JournalSecurite\Pages\ListJournalSecurite;
use App\Filament\Resources\JournalSecurite\Tables\JournalSecuriteTable;
use App\Models\JournalSecurite;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Back-office › Paramètres › Journal de sécurité : lecture seule.
 * Personne ne peut créer, modifier ou effacer une ligne (même l'administrateur principal).
 */
class JournalSecuriteResource extends Resource
{
    protected static ?string $model = JournalSecurite::class;

    /** Réservé à l'accès « Journal de sécurité » (canAccess) : pas de Policy à consulter. */
    protected static bool $shouldSkipAuthorization = true;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Journal de sécurité';

    protected static ?string $modelLabel = 'événement';

    protected static ?string $pluralModelLabel = 'journal de sécurité';

    protected static ?string $slug = 'journal-securite';

    public static function canAccess(): bool
    {
        return User::connecteA(AccesAdmin::JournalSecurite);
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

    /** Le nombre d'alertes des dernières 24 h, sur le menu. */
    public static function getNavigationBadge(): ?string
    {
        $n = JournalSecurite::query()
            ->where('niveau', 'alerte')
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Alertes des dernières 24 heures';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['compte', 'auteur']);
    }

    public static function table(Table $table): Table
    {
        return JournalSecuriteTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJournalSecurite::route('/'),
        ];
    }
}
