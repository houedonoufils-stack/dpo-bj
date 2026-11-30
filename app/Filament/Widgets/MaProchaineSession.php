<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\FormationSessions\FormationSessionResource;
use App\Models\FormationSession;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * Tableau de bord du formateur : sa session en cours ou la prochaine,
 * avec le lien de la visio.
 */
class MaProchaineSession extends Widget
{
    protected string $view = 'filament.widgets.ma-prochaine-session';

    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return User::connecteEstFormateur();
    }

    protected function getViewData(): array
    {
        $session = FormationSession::query()
            ->with('formation')
            ->withCount('inscriptions')
            ->where('formateur_id', Auth::id())
            ->where('statut', 'planifiee')
            ->where('fin', '>=', now())
            ->orderBy('debut')
            ->first();

        return [
            'session' => $session,
            'enCours' => $session?->debut->isPast() ?? false,
            'lienFiche' => $session ? FormationSessionResource::getUrl('view', ['record' => $session]) : null,
        ];
    }
}