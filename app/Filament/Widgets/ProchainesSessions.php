<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Filament\Resources\FormationSessions\FormationSessionResource;
use App\Models\FormationSession;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ProchainesSessions extends TableWidget
{
    protected static ?int $sort = 21;

    protected static bool $isLazy = false;

    // Le tableau prend toute la largeur
    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Prochaines sessions';

    // Le formateur a son propre bloc « Mes prochaines sessions » (ColonneDroite)
    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::Academie);
    }

    public function table(Table $table): Table
    {
        return $table
            // Pas de type de retour ici : limit() renvoie un Query\Builder (avertissement Intelephense)
            ->query(fn () => FormationSession::query()
                ->with(['formation', 'formateur'])
                ->withCount('inscriptions')
                ->where('statut', 'planifiee')
                ->where('fin', '>=', now())
                // Un formateur ne voit que ses propres sessions
                ->when(! User::connecteA(AccesAdmin::Academie), fn (Builder $q) => $q->where('formateur_id', Auth::id()))
                ->orderBy('debut')
                ->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('formation.titre')
                    ->label('Formation')
                    ->wrap(),

                TextColumn::make('debut')
                    ->label('Début')
                    ->dateTime('d/m/Y à H:i'),

                TextColumn::make('formateur.name')
                    ->label('Formateur')
                    ->placeholder('Non attribué'),

                TextColumn::make('inscriptions_count')
                    ->label('Inscrits')
                    ->badge(),
            ])
            ->recordUrl(fn (FormationSession $record): string => FormationSessionResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Aucune session programmée')
            ->emptyStateDescription('Les sessions planifiées apparaîtront ici.');
    }
}