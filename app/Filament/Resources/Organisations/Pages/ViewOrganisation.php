<?php

namespace App\Filament\Resources\Organisations\Pages;

use App\Enums\StatutValidation;
use App\Filament\Resources\Organisations\OrganisationResource;
use App\Models\Team;
use App\Support\ValidationOrganisations;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

/**
 * Back-office › Clients Sitael › Organisations › une organisation.
 *
 * Le back-office ne modifie jamais le contenu d'une organisation. Seule décision possible :
 * accepter ou refuser (avec un motif) une nouvelle organisation (décision du boss, 22/12).
 */
class ViewOrganisation extends ViewRecord
{
    protected static string $resource = OrganisationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('accepter')
                ->label('Accepter')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (Team $record) => $record->validation !== StatutValidation::Acceptee)
                ->requiresConfirmation()
                ->modalHeading('Accepter cette organisation ?')
                ->modalDescription('Le titulaire reçoit un e-mail. Il pourra choisir son offre, la payer, puis travailler dans Sitael.')
                ->modalSubmitActionLabel('Accepter')
                ->action(function (Team $record): void {
                    ValidationOrganisations::accepter($record, Auth::user());

                    Notification::make()->title('Organisation acceptée')->success()->send();
                }),

            Action::make('refuser')
                ->label('Refuser')
                ->color('danger')
                ->icon('heroicon-o-x-circle')
                ->visible(fn (Team $record) => $record->validation === StatutValidation::EnAttente)
                ->modalHeading('Refuser cette organisation ?')
                ->modalDescription('Le titulaire reçoit un e-mail et voit la raison dans Sitael. Vous pourrez l\'accepter plus tard.')
                ->modalSubmitActionLabel('Refuser')
                ->schema([
                    Textarea::make('motif')
                        ->label('Raison du refus (visible par le client)')
                        ->required()
                        ->maxLength(500)
                        ->helperText('Par exemple : « informations incomplètes, merci de nous contacter ». Pas de donnée sensible.'),
                ])
                ->action(function (Team $record, array $data): void {
                    ValidationOrganisations::refuser($record, Auth::user(), $data['motif']);

                    Notification::make()->title('Organisation refusée')->success()->send();
                }),
        ];
    }
}
