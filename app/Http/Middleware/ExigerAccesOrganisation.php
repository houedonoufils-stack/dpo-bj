<?php

namespace App\Http\Middleware;

use App\Enums\TeamPermission;
use App\Models\Team;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * L'accès à une organisation dans Sitael (décision du boss, 22/12) :
 *
 * 1. elle doit être acceptée par l'équipe dpo.bj, sinon la page d'attente ;
 * 2. pour travailler (registre, dossiers…), il faut aussi une offre payée :
 *    le titulaire et l'administrateur de compte vont à la page Abonnement,
 *    les autres membres à la page d'attente.
 *
 * Paramètre « validation » : on vérifie seulement le point 1 (pages Abonnement, Mon organisation).
 * À placer après EnsureTeamMembership, qui vérifie que la personne est membre.
 */
class ExigerAccesOrganisation
{
    public function handle(Request $request, Closure $next, ?string $niveau = null): Response
    {
        $team = $request->route('current_team') ?? $request->route('team');

        if (is_string($team)) {
            $team = Team::where('slug', $team)->first();
        }

        // Espace personnel (apprenant) ou organisation introuvable : rien à contrôler ici
        if (! $team instanceof Team || $team->is_personal) {
            return $next($request);
        }

        $attente = route('organisation.attente', ['current_team' => $team->slug]);

        if (! $team->estAcceptee()) {
            return redirect($attente);
        }

        if ($niveau === 'validation' || $team->accesOuvert()) {
            return $next($request);
        }

        // Acceptée mais sans offre payée
        if ($request->user()?->hasTeamPermission($team, TeamPermission::UpdateTeam)) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Choisissez et payez votre offre pour commencer à travailler dans Sitael.']);

            return redirect()->route('abonnement.show', ['team' => $team->slug]);
        }

        return redirect($attente);
    }
}
