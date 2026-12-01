<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Tableau de bord du back-office, sur 3 colonnes :
 * le tableau des présences prend 2 colonnes, les notifications et sessions la 3e.
 */
class Dashboard extends BaseDashboard
{
    public function getColumns(): int|array
    {
        return ['md' => 3];
    }
}