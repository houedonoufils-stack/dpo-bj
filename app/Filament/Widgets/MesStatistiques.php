<?php

namespace App\Filament\Widgets;

use App\Models\FormationSession;
use App\Models\Inscription;
use App\Models\Presence;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/** Tableau de bord du formateur : ses propres chiffres, jamais ceux des collègues. */
class MesStatistiques extends Widget
{
    protected string $view = 'filament.widgets.mes-statistiques';

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return User::connecteEstFormateur();
    }

    protected function getViewData(): array
    {
        $mesSessions = fn () => FormationSession::query()->where('formateur_id', Auth::id());

        $aVenir = $mesSessions()->where('statut', 'planifiee')->where('fin', '>=', now());
        $enCours = (clone $aVenir)->where('debut', '<=', now())->count();

        $pointages = Presence::query()
            ->whereHas('inscription.session', fn ($q) => $q->where('formateur_id', Auth::id()));
        $total = (clone $pointages)->count();
        $presents = (clone $pointages)->where('statut', 'present')->count();

        return [
            'animees' => $mesSessions()->where('statut', 'terminee')->count(),
            'aVenir' => $aVenir->count(),
            'enCours' => $enCours,
            'inscrits' => Inscription::query()
                ->where('statut', '!=', 'annule')
                ->whereHas('session', fn ($q) => $q->where('formateur_id', Auth::id()))
                ->count(),
            'taux' => $total > 0 ? (int) round($presents / $total * 100) : null,
        ];
    }
}