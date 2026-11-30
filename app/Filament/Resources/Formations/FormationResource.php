<?php

namespace App\Filament\Resources\Formations;

use App\Filament\Resources\Formations\Pages\CreateFormation;
use App\Filament\Resources\Formations\Pages\EditFormation;
use App\Filament\Resources\Formations\Pages\ListFormations;
use App\Filament\Resources\Formations\Pages\ViewFormation;
use App\Filament\Resources\Formations\Schemas\FormationForm;
use App\Filament\Resources\Formations\Schemas\FormationInfolist;
use App\Filament\Resources\Formations\Tables\FormationsTable;
use App\Models\Formation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class FormationResource extends Resource
{
    protected static ?string $model = Formation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return FormationForm::configure($schema);
    }

        // Seul l'admin crée ou modifie les formations ; le formateur consulte.
    public static function canCreate(): bool
    {
        return User::connecteEstAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return User::connecteEstAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return User::connecteEstAdmin();
    }

    public static function infolist(Schema $schema): Schema
    {
        return FormationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormations::route('/'),
            'create' => CreateFormation::route('/create'),
            'view' => ViewFormation::route('/{record}'),
            'edit' => EditFormation::route('/{record}/edit'),
        ];
    }


        public static function getNavigationGroup(): ?string
    {
        return 'Académie';
    }

    public static function getModelLabel(): string
    {
        return 'formation';
    }

    public static function getPluralModelLabel(): string
    {
        return 'formations';
    }
}
