<?php

namespace App\Filament\Widgets;

use App\Models\FormationSession;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/** Tableau de bord du formateur : ses notifications et ses prochaines sessions. */
class ColonneDroite extends Widget
{
    protected string $view = 'filament.widgets.colonne-droite';

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return User::connecteEstFormateur();
    }

    public function toutMarquerCommeLu(): void
    {
        /** @var User $utilisateur */
        $utilisateur = Auth::user();

        $utilisateur->unreadNotifications->markAsRead();
    }

    protected function getViewData(): array
    {
        /** @var User $utilisateur */
        $utilisateur = Auth::user();

        return [
            'notifications' => $utilisateur->notifications()->latest()->limit(5)->get(),
            'nonLues' => $utilisateur->unreadNotifications()->count(),
            'prochaines' => FormationSession::query()
                ->with('formation')
                ->withCount('inscriptions')
                ->where('formateur_id', $utilisateur->getKey())
                ->where('statut', 'planifiee')
                ->where('debut', '>', now())
                ->orderBy('debut')
                ->limit(3)
                ->get(),
        ];
    }
}