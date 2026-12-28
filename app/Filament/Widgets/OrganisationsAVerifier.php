<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Enums\StatutValidation;
use App\Filament\Resources\Organisations\OrganisationResource;
use App\Models\Team;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\HtmlString;

/**
 * Tableau de bord de l'admin : les nouvelles organisations qui attendent l'accord de l'équipe dpo.bj
 * (décision du boss, 22/12). La plus ancienne en premier.
 */
class OrganisationsAVerifier extends TableWidget
{
    protected static ?int $sort = 11;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::Organisations);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('À vérifier : nouvelles organisations')
            ->query(fn () => Team::query()
                ->where('is_personal', false)
                ->where('validation', StatutValidation::EnAttente->value)
                ->oldest())
            ->columns([
                TextColumn::make('name')->label('Organisation')->weight('bold'),
                TextColumn::make('created_at')->label('Créée le')->dateTime('d/m/Y à H:i'),
            ])
            ->recordActions([
                Action::make('ouvrir')
                    ->label('Vérifier')
                    ->url(fn (Team $record) => OrganisationResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated(false)
            ->emptyState(new HtmlString('<div style="padding:18px 24px;color:#475569;font-size:14px">✓ Aucune organisation à vérifier.</div>'));
    }
}
