<?php

namespace App\Filament\Resources\Comptes\Pages;

use App\Enums\AccesAdmin;
use App\Filament\Resources\Comptes\CompteResource;
use App\Filament\Resources\Comptes\Widgets\StatsComptes;
use App\Models\User;
use App\Notifications\InvitationAdministrateur;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

/** Back-office › Paramètres › Comptes : la liste. */
class ListComptes extends ListRecords
{
    protected static string $resource = CompteResource::class;

    public function getTitle(): string
    {
        return 'Comptes de la plateforme';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return "Une adresse = un seul compte. L'admin voit les informations du compte, jamais le contenu des organisations.";
    }

    protected function getHeaderWidgets(): array
    {
        return [StatsComptes::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ajouter_admin')
                ->label('Ajouter un administrateur')
                ->icon('heroicon-o-user-plus')
                // Seul l'administrateur principal ajoute un administrateur
                ->visible(fn () => User::connecteEstAdminPrincipal())
                ->modalHeading('Ajouter un administrateur')
                ->modalDescription('La personne reçoit un lien pour choisir son mot de passe. Elle aura accès à tout le back-office.')
                ->modalSubmitActionLabel('Créer et envoyer le lien')
                ->schema([
                    TextInput::make('name')
                        ->label('Nom et prénom')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('E-mail')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->rule('lowercase')
                        ->unique(table: 'users', column: 'email')
                        ->validationMessages([
                            'lowercase' => "L'adresse e-mail doit être écrite en minuscules.",
                            'unique' => 'Un compte existe déjà avec cette adresse. Une adresse = un seul compte.',
                        ]),
                ])
                ->action(function (array $data): void {
                    abort_unless(User::connecteEstAdminPrincipal(), 403);

                    $admin = new User;

                    // forceFill : le rôle n'est jamais rempli par un formulaire, seulement par le code
                    $admin->forceFill([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => Str::random(40),   // mot de passe aléatoire que personne ne connaît
                        'role_plateforme' => 'admin',
                        'admin_principal' => false,                   // un co-administrateur
                        'acces_admin' => array_map(fn (AccesAdmin $a) => $a->value, AccesAdmin::parDefaut()),
                        'email_verified_at' => now(),    // adresse confirmée par l'admin qui la saisit
                    ])->save();

                    $admin->notify(new InvitationAdministrateur($admin->creerJetonMotDePasse()));

                    Notification::make()
                        ->title('Administrateur créé. Un lien lui a été envoyé pour choisir son mot de passe.')
                        ->success()
                        ->send();
                }),
        ];
    }
}