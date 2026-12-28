<?php

namespace App\Http\Controllers;

use App\Enums\TeamPermission;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La page « Votre organisation est en cours de vérification » (décision du boss, 22/12).
 *
 * Trois cas : en attente de l'équipe dpo.bj, refusée (avec le motif), ou acceptée
 * mais sans offre payée (pour les membres qui ne gèrent pas l'abonnement).
 */
class AttenteOrganisationController extends Controller
{
    public function __invoke(Request $request, Team $current_team): Response|RedirectResponse
    {
        $team = $current_team;

        // Tout est en ordre : on va travailler
        if ($team->is_personal || $team->accesOuvert()) {
            return to_route('dashboard', ['current_team' => $team->slug]);
        }

        $gereAbonnement = $request->user()->hasTeamPermission($team, TeamPermission::UpdateTeam);

        // Acceptée : celui qui gère l'abonnement va directement choisir son offre
        if ($team->estAcceptee() && $gereAbonnement) {
            return to_route('abonnement.show', ['team' => $team->slug]);
        }

        return Inertia::render('organisation/attente', [
            'team' => ['name' => $team->name, 'slug' => $team->slug],
            'situation' => match (true) {
                $team->estRefusee() => 'refusee',
                $team->estAcceptee() => 'sans_abonnement',
                default => 'en_attente',
            },
            'motif' => $team->estRefusee() ? $team->motif_refus : null,
            'creeeLe' => $team->created_at?->format('d/m/Y'),
            'lienContact' => route('site.contact'),
        ]);
    }
}
