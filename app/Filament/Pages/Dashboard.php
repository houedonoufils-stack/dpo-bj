<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\HtmlString;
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
       /** La date en petit et en bleu, puis « Bonjour, Dero », comme dans Sitael. */
    public function getHeading(): string|Htmlable
    {
        $prenom = Str::of((string) Auth::user()?->name)->before(' ')->toString();
        $date = now()->translatedFormat('l j F Y');

        return new HtmlString(
            '<span style="display:block;font-family:\'IBM Plex Mono\',ui-monospace,monospace;font-size:14px;font-weight:500;letter-spacing:0;color:#0284c7;margin-bottom:6px">'
            .e($date).'</span>'
            .e($prenom !== '' ? "Bonjour, {$prenom}" : 'Bonjour')
        );
    }

    public function getSubheading(): string|Htmlable|null
    {
        return User::connecteEstFormateur() ? null : 'Vue globale de Sitael et de l\'Académie';
    }
}