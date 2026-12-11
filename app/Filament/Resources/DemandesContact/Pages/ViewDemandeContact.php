<?php

namespace App\Filament\Resources\DemandesContact\Pages;

use App\Enums\StatutDemande;
use App\Filament\Resources\DemandesContact\DemandeContactResource;
use App\Models\DemandeContact;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

/** Back-office › Support › une demande : lecture, et changement du statut seulement. */
class ViewDemandeContact extends ViewRecord
{
    protected static string $resource = DemandeContactResource::class;

    public function getTitle(): string
    {
        return 'Demande de contact n° '.$this->getRecord()->getKey();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('repondre')
                ->label('Répondre par e-mail')
                ->icon('heroicon-o-envelope')
                ->url(fn (DemandeContact $record) => 'mailto:'.$record->email
                    .'?subject='.rawurlencode('Votre demande sur dpo.bj')),

            $this->boutonStatut('en_cours', StatutDemande::EnCours, 'Marquer en cours', 'warning'),
            $this->boutonStatut('traitee', StatutDemande::Traitee, 'Marquer traitée', 'success'),
            $this->boutonStatut('sans_suite', StatutDemande::SansSuite, 'Sans suite', 'gray')
                ->requiresConfirmation()
                ->modalDescription('La demande sera close sans réponse. Vous pourrez la rouvrir avec « Marquer en cours ».'),

            Action::make('retirer_prospection')
                ->label('Retirer la prospection')
                ->color('gray')
                ->visible(fn (DemandeContact $record) => $record->consentement_prospection)
                ->requiresConfirmation()
                ->modalHeading('La personne retire son accord ?')
                ->modalDescription('Elle ne recevra plus nos offres. La preuve de son accord d\'origine et la date du retrait sont gardées.')
                ->action(function (DemandeContact $record) {
                    $record->retirerProspection();

                    Notification::make()->title('Prospection retirée')->success()->send();
                }),
        ];
    }

    /** Un bouton qui change le statut ; caché quand la demande a déjà ce statut. */
    private function boutonStatut(string $nom, StatutDemande $statut, string $libelle, string $couleur): Action
    {
        return Action::make($nom)
            ->label($libelle)
            ->color($couleur)
            ->outlined()
            ->visible(fn (DemandeContact $record) => $record->statut !== $statut)
            ->action(function (DemandeContact $record) use ($statut) {
                $record->changerStatut($statut, Auth::user());

                Notification::make()->title('Statut : '.$statut->label())->success()->send();
            });
    }
}