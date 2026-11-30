<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\FormationSessions\FormationSessionResource;
use App\Models\CodePresence;
use App\Models\FormationSession;
use App\Models\Presence;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Tableau de bord du formateur : « Bonjour », sa session en cours (ou la prochaine)
 * et le code de présence du jour.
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

    /** La session en cours du formateur, sinon sa prochaine session. */
    protected function session(): ?FormationSession
    {
        return FormationSession::query()
            ->with('formation')
            ->withCount('inscriptions')
            ->where('formateur_id', Auth::id())
            ->where('statut', 'planifiee')
            ->where('fin', '>=', now())
            ->orderBy('debut')
            ->first();
    }

    /** Bouton « Générer le code » : seulement pendant une session en cours. */
    public function genererCode(): void
    {
        $session = $this->session();

        if (! $session || $session->debut->isFuture()) {
            return;
        }

        /** @var User $formateur */
        $formateur = Auth::user();

        CodePresence::generer($session, $formateur);
    }

    protected function getViewData(): array
    {
        /** @var User $utilisateur */
        $utilisateur = Auth::user();
        $session = $this->session();
        $enCours = $session !== null && $session->debut->isPast();

        // Progression : jour X sur N (une journée = un jour de calendrier de la session)
        $totalJours = $session ? (int) $session->debut->copy()->startOfDay()->diffInDays($session->fin->copy()->startOfDay()) + 1 : 0;
        $jour = $enCours ? min($totalJours, (int) $session->debut->copy()->startOfDay()->diffInDays(today()) + 1) : 0;

        $codeDuJour = $enCours ? $session->codesPresence()->whereDate('jour', today())->first() : null;

        $saisis = $enCours
            ? Presence::query()
                ->whereDate('jour', today())
                ->where('methode', 'code')
                ->whereHas('inscription', fn ($q) => $q->where('formation_session_id', $session->getKey()))
                ->count()
            : 0;

        return [
            'prenom' => Str::before($utilisateur->name, ' '),
            'date' => now()->locale('fr')->translatedFormat('l j F Y'),
            'session' => $session,
            'enCours' => $enCours,
            'codeFormation' => $session ? strtoupper($session->formation->slug) : null,
            'jour' => $jour,
            'totalJours' => $totalJours,
            'pourcent' => $totalJours > 0 ? (int) round($jour / $totalJours * 100) : 0,
            'codeDuJour' => $codeDuJour,
            'codeAffiche' => $codeDuJour ? substr($codeDuJour->code, 0, 3).' '.substr($codeDuJour->code, 3) : null,
            'saisis' => $saisis,
            'lienFiche' => $session ? FormationSessionResource::getUrl('view', ['record' => $session]) : null,
        ];
    }
}