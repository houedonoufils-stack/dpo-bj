<?php

namespace App\Filament\Resources\Comptes\Pages;

use App\Filament\Resources\Comptes\CompteResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Back-office › Paramètres › un compte : lecture, désactivation, réactivation, suppression encadrée. */
class ViewCompte extends ViewRecord
{
    protected static string $resource = CompteResource::class;

    public function getTitle(): string
    {
        return 'Compte n° '.$this->getRecord()->getKey();
    }

    /** Ce qu'on ne fait jamais : agir sur son propre compte, ou sur le dernier administrateur actif. */
    public static function raisonProtege(User $compte): ?string
    {
        if ($compte->is(Auth::user())) {
            return 'Vous ne pouvez pas agir sur votre propre compte.';
        }

        if ($compte->estAdmin() && ! $compte->estDesactive()) {
            $autresAdminsActifs = User::query()
                ->where('role_plateforme', 'admin')
                ->whereNull('desactive_le')
                ->whereKeyNot($compte->getKey())
                ->exists();

            if (! $autresAdminsActifs) {
                return "C'est le dernier administrateur actif.";
            }
        }

        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('desactiver')
                ->label('Désactiver')
                ->color('warning')
                ->icon('heroicon-o-no-symbol')
                ->visible(fn (User $record) => ! $record->estDesactive())
                ->disabled(fn (User $record) => self::raisonProtege($record) !== null)
                ->tooltip(fn (User $record) => self::raisonProtege($record))
                ->modalHeading('Désactiver ce compte ?')
                ->modalDescription('Il ne pourra plus se connecter et ses sessions ouvertes seront fermées. Rien n\'est effacé.')
                ->modalSubmitActionLabel('Désactiver')
                ->schema([
                    Textarea::make('motif')
                        ->label('Motif')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Par exemple : « demande du titulaire », « compte compromis ». Pas de donnée sensible.'),
                ])
                ->action(function (User $record, array $data): void {
                    if ($raison = self::raisonProtege($record)) {
                        Notification::make()->title($raison)->danger()->send();

                        return;
                    }

                    $record->desactiver(Auth::user(), $data['motif']);

                    Notification::make()->title('Compte désactivé')->success()->send();
                }),

            Action::make('reactiver')
                ->label('Réactiver')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (User $record) => $record->estDesactive())
                ->requiresConfirmation()
                ->modalHeading('Réactiver ce compte ?')
                ->modalDescription('Il pourra de nouveau se connecter.')
                ->action(function (User $record): void {
                    $record->reactiver();

                    Notification::make()->title('Compte réactivé')->success()->send();
                }),

            Action::make('supprimer')
                ->label('Supprimer')
                ->color('danger')
                ->icon('heroicon-o-trash')
                ->disabled(fn (User $record) => self::raisonProtege($record) !== null || $record->raisonNonSupprimable() !== null)
                ->tooltip(fn (User $record) => self::raisonProtege($record) ?? $record->raisonNonSupprimable())
                ->modalHeading('Supprimer définitivement ce compte ?')
                ->modalDescription('Cette action ne peut pas être annulée. Le compte et son espace personnel sont effacés.')
                ->modalSubmitActionLabel('Supprimer définitivement')
                ->schema([
                    TextInput::make('confirmation')
                        ->label('Pour confirmer, retapez l\'adresse e-mail du compte')
                        ->required()
                        ->in(fn (): array => [$this->getRecord()->email])
                        ->validationMessages(['in' => "L'adresse ne correspond pas."]),
                ])
                ->action(function (User $record): void {
                    // On revérifie au moment de supprimer : jamais sur la seule foi du bouton
                    if ($raison = self::raisonProtege($record) ?? $record->raisonNonSupprimable()) {
                        Notification::make()->title($raison)->danger()->send();

                        return;
                    }

                    try {
                        DB::transaction(function () use ($record) {
                            // Son espace personnel d'abord (il ne contient pas de données de client)
                            $record->teams()->where('teams.is_personal', true)->get()->each->delete();
                            $record->delete();
                        });
                    } catch (QueryException) {
                        Notification::make()
                            ->title('Suppression impossible')
                            ->body("Ce compte apparaît encore dans l'historique d'une organisation. Désactivez-le à la place.")
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()->title('Compte supprimé')->success()->send();

                    $this->redirect(CompteResource::getUrl('index'));
                }),
        ];
    }
}