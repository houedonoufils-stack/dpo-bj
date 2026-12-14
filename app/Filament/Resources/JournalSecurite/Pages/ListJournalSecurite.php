<?php

namespace App\Filament\Resources\JournalSecurite\Pages;

use App\Filament\Resources\JournalSecurite\JournalSecuriteResource;
use App\Filament\Resources\JournalSecurite\Widgets\StatsJournalSecurite;
use App\Models\JournalSecurite;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/** Back-office › Paramètres › Journal de sécurité. */
class ListJournalSecurite extends ListRecords
{
    protected static string $resource = JournalSecuriteResource::class;

    public function getTitle(): string
    {
        return 'Journal de sécurité';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Site, Sitael et back-office. Des numéros et des codes seulement : ni e-mail, ni mot de passe, ni adresse IP. '
            .'Rien ne peut être modifié ni effacé ; les lignes de plus de '.JournalSecurite::CONSERVATION_MOIS.' mois partent automatiquement.';
    }

    protected function getHeaderWidgets(): array
    {
        return [StatsJournalSecurite::class];
    }
}
