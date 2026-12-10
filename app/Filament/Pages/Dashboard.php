<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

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

    /** « Bonjour, Dero », comme dans Sitael. */
    public function getHeading(): string|Htmlable
    {
        $prenom = Str::of((string) Auth::user()?->name)->before(' ')->toString();

        return $prenom !== '' ? "Bonjour, {$prenom}" : 'Bonjour';
    }

    /** « Jeudi 10 décembre 2026 · Vue globale de Sitael et de l'Académie ». */
    public function getSubheading(): string|Htmlable|null
    {
        $date = now()->translatedFormat('l j F Y');

        return User::connecteEstFormateur()
            ? $date
            : $date.' · Vue globale de Sitael et de l\'Académie';
    }
}