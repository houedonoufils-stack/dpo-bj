<?php

namespace App\Filament\Resources\Paiements\Pages;

use App\Filament\Resources\Paiements\PaiementResource;
use App\Models\Paiement;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

/** Back-office › Clients Sitael › Paiements › un paiement (lecture seule). */
class ViewPaiement extends ViewRecord
{
    protected static string $resource = PaiementResource::class;

    /** Seulement le reçu : pas de bouton « Modifier ». */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('recu')
                ->label('Télécharger le reçu')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (Paiement $record) => route('backoffice.recu', $record))
                ->visible(fn (Paiement $record) => $record->estPaye()),
        ];
    }
}