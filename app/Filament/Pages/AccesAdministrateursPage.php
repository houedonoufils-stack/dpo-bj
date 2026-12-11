<?php

namespace App\Filament\Pages;

use App\Enums\AccesAdmin;
use App\Filament\Pages\Widgets\HistoriqueAcces;
use App\Models\User;
use App\Support\AccesAdministrateurs;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Back-office › Paramètres › Accès des administrateurs.
 * Réservé à l'administrateur principal : il choisit ce que voit et fait chaque co-administrateur.
 */
class AccesAdministrateursPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.acces-administrateurs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Accès des administrateurs';

    protected static ?string $title = 'Accès des administrateurs';

    protected static ?string $slug = 'acces-administrateurs';

    public static function canAccess(): bool
    {
        return User::connecteEstAdminPrincipal();
    }

    public function getSubheading(): ?string
    {
        return 'Vous êtes l\'administrateur principal : vous choisissez ce que chaque co-administrateur peut voir et faire. Pour ajouter un administrateur : Paramètres › Comptes.';
    }

    public function table(Table $table): Table
    {
        $colonnes = [
            TextColumn::make('name')
                ->label('Administrateur')
                ->weight('semibold')
                ->description(fn (User $record) => ($record->estAdminPrincipal() ? 'Administrateur principal' : 'Co-administrateur')
                    .($record->estDesactive() ? ' · désactivé' : '')),
        ];

        foreach (AccesAdmin::cases() as $acces) {
            $colonnes[] = IconColumn::make('acces_'.$acces->value)
                ->label($acces->labelCourt())
                ->state(fn (User $record) => $record->estAdminPrincipal() || in_array($acces->value, $record->acces_admin ?? [], true))
                ->boolean()
                ->alignCenter();
        }

        return $table
            ->query(fn () => User::query()
                ->where('role_plateforme', 'admin')
                ->orderByDesc('admin_principal')
                ->orderBy('name'))
            ->columns($colonnes)
            ->recordActions([
                Action::make('modifier')
                    ->label('Modifier')
                    ->icon('heroicon-o-pencil-square')
                    ->visible(fn (User $record) => ! $record->estAdminPrincipal())
                    ->modalHeading(fn (User $record) => 'Accès de '.$record->name)
                    ->modalSubmitActionLabel('Enregistrer les accès')
                    ->fillForm(fn (User $record) => [
                        'acces' => array_map(fn (AccesAdmin $a) => $a->value, $record->accesAdmin()),
                    ])
                    ->schema([
                        CheckboxList::make('acces')
                            ->label('Ce que ce co-administrateur peut voir et faire')
                            ->options(AccesAdmin::options())
                            ->descriptions(collect(AccesAdmin::cases())->mapWithKeys(fn (AccesAdmin $a) => [$a->value => $a->description()])->all())
                            ->columns(2)
                            ->bulkToggleable(),
                    ])
                    ->action(function (User $record, array $data): void {
                        $n = AccesAdministrateurs::definir($record, $data['acces'] ?? [], Auth::user());

                        Notification::make()
                            ->title($n === 0 ? 'Aucun changement' : 'Accès enregistrés')
                            ->success()
                            ->send();
                    }),

                Action::make('nommer_principal')
                    ->label('Nommer principal')
                    ->icon('heroicon-o-star')
                    ->color('gray')
                    ->visible(fn (User $record) => ! $record->estAdminPrincipal() && ! $record->estDesactive() && $record->hasVerifiedEmail())
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record) => 'Nommer '.$record->name.' administrateur principal ?')
                    ->modalDescription('Il n\'y a qu\'un administrateur principal. Vous deviendrez co-administrateur (avec tous les accès), et seul le nouveau principal pourra ensuite changer les accès.')
                    ->modalSubmitActionLabel('Transmettre le rôle')
                    ->action(function (User $record): void {
                        AccesAdministrateurs::transmettrePrincipal($record, Auth::user());

                        Notification::make()->title('Rôle d\'administrateur principal transmis')->success()->send();

                        // Cette page est réservée au principal : on retourne au tableau de bord
                        $this->redirect(Dashboard::getUrl());
                    }),
            ])
            ->paginated(false);
    }

    protected function getFooterWidgets(): array
    {
        return [HistoriqueAcces::class];
    }
}
