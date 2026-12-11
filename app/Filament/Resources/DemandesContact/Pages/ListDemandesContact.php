<?php

namespace App\Filament\Resources\DemandesContact\Pages;

use App\Filament\Resources\DemandesContact\DemandeContactResource;
use App\Filament\Resources\DemandesContact\Widgets\StatsDemandesContact;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/** Back-office › Support › Demandes de contact : la liste. */
class ListDemandesContact extends ListRecords
{
    protected static string $resource = DemandeContactResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Messages reçus par le formulaire de contact de dpo.bj. Chaque demande est supprimée automatiquement 3 ans après sa réception.';
    }

    protected function getHeaderWidgets(): array
    {
        return [StatsDemandesContact::class];
    }

    /** Pas de bouton « Nouvelle demande ». */
    protected function getHeaderActions(): array
    {
        return [];
    }
}