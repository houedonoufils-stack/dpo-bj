<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Tableau de bord du back-office.
 * - Formateur : 3 colonnes (le tableau des présences prend 2 colonnes, notifications et sessions la 3e).
 * - Admin : 2 colonnes (les essais à relancer et les abonnements qui expirent côte à côte).
 */
class Dashboard extends BaseDashboard
{
    public function getColumns(): int|array
    {
        return User::connecteEstFormateur() ? ['md' => 3] : ['md' => 2];
    }
}