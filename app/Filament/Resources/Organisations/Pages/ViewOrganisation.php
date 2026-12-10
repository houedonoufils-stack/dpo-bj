<?php

namespace App\Filament\Resources\Organisations\Pages;

use App\Filament\Resources\Organisations\OrganisationResource;
use Filament\Resources\Pages\ViewRecord;

/** Back-office › Clients Sitael › Organisations › une organisation (lecture seule). */
class ViewOrganisation extends ViewRecord
{
    protected static string $resource = OrganisationResource::class;

    /** Pas de bouton « Modifier » : le back-office ne change jamais une organisation. */
    protected function getHeaderActions(): array
    {
        return [];
    }
}