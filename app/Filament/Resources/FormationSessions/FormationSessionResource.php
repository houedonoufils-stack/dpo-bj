<?php

namespace App\Filament\Resources\FormationSessions;

use App\Enums\AccesAdmin;
use App\Filament\Resources\FormationSessions\Pages\CreateFormationSession;
use App\Filament\Resources\FormationSessions\Pages\EditFormationSession;
use App\Filament\Resources\FormationSessions\Pages\ListFormationSessions;
use App\Filament\Resources\FormationSessions\Pages\ViewFormationSession;
use App\Filament\Resources\FormationSessions\Schemas\FormationSessionForm;
use App\Filament\Resources\FormationSessions\Schemas\FormationSessionInfolist;
use App\Filament\Resources\FormationSessions\Tables\FormationSessionsTable;
use App\Models\FormationSession;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class FormationSessionResource extends Resource
{
    protected static ?string $model = FormationSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    /**
     * L'admin qui a l'accès Académie voit toutes les sessions ; un formateur ne voit que les siennes.
     * Filament passe par cette requête pour la liste ET pour ouvrir une session :
     * la session d'un collègue renvoie donc « introuvable » (404).
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return User::connecteA(AccesAdmin::Academie)
            ? $query
            : $query->where('formateur_id', Auth::id());
    }

    /** La liste : l'admin qui a l'accès Académie, et les formateurs (leurs sessions seulement). */
    public static function canViewAny(): bool
    {
        return User::connecteA(AccesAdmin::Academie) || User::connecteEstFormateur();
    }

    // Seul l'admin (accès Académie) crée, modifie ou supprime des sessions ; le formateur consulte.
    public static function canCreate(): bool
    {
        return User::connecteA(AccesAdmin::Academie);
    }

    public static function canEdit(Model $record): bool
    {
        return User::connecteA(AccesAdmin::Academie);
    }

    public static function canDelete(Model $record): bool
    {
        return User::connecteA(AccesAdmin::Academie);
    }

    public static function canDeleteAny(): bool
    {
        return User::connecteA(AccesAdmin::Academie);
    }

    public static function form(Schema $schema): Schema
    {
        return FormationSessionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormationSessionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationSessionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\InscriptionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormationSessions::route('/'),
            'create' => CreateFormationSession::route('/create'),
            'view' => ViewFormationSession::route('/{record}'),
            'edit' => EditFormationSession::route('/{record}/edit'),
        ];
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Académie';
    }

    public static function getModelLabel(): string
    {
        return 'session';
    }

    public static function getPluralModelLabel(): string
    {
        return 'sessions';
    }
}