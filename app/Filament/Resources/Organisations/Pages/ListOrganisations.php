<?php

namespace App\Filament\Resources\Organisations\Pages;

use App\Filament\Resources\Organisations\OrganisationResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/** Back-office › Clients Sitael › Organisations : la liste. */
class ListOrganisations extends ListRecords
{
    protected static string $resource = OrganisationResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Informations de compte et nombres seulement : le contenu des registres, violations et AIPD n\'est jamais affiché ici.';
    }

    /** Pas de bouton « Nouvelle organisation » : elles se créent dans Sitael. */
    protected function getHeaderActions(): array
    {
        return [];
    }
}