<?php

namespace App\Http\Controllers;

use App\Enums\PermissionConformite;
use App\Models\Tache;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Les tâches de l'organisation (cahier §3.12 : affectation, échéance).
 */
class TacheController extends Controller
{
    public function index(Request $request, Team $current_team): Response
    {
        $this->organisation($request, $current_team);

        $user = $request->user();
        $voitTout = $this->pilote($request, $current_team);
        $vue = $voitTout && $request->query('vue') === 'toutes' ? 'toutes' : 'miennes';

        $taches = Tache::where('team_id', $current_team->id)
            ->when($vue === 'miennes', fn ($q) => $q->where('assigne_a', $user->id))
            ->with(['responsable:id,name', 'traitement:id,nom'])
            ->orderByRaw("case when statut = 'a_faire' then 0 else 1 end")
            ->orderBy('echeance')
            ->limit(200)
            ->get()
            ->map(fn (Tache $t) => [
                'id' => $t->id,
                'type' => $t->type,
                'titre' => $t->titre,
                'description' => $t->description,
                'responsable' => $t->responsable?->name ?? 'Personne',
                'echeance' => $t->echeance?->format('d/m/Y'),
                'enRetard' => $t->estEnRetard(),
                'terminee' => $t->statut === 'terminee',
                'termineeLe' => $t->terminee_le?->timezone('Africa/Porto-Novo')->format('d/m/Y'),
                'lienFiche' => $t->traitement_id ? "/{$current_team->slug}/registre/{$t->traitement_id}" : null,
                'peutTerminer' => $t->statut === 'a_faire' && ($t->assigne_a === $user->id || $voitTout),
            ]);

        return Inertia::render('taches/index', [
            'team' => ['name' => $current_team->name, 'slug' => $current_team->slug],
            'taches' => $taches,
            'vue' => $vue,
            'voitTout' => $voitTout,
        ]);
    }

    public function terminer(Request $request, Team $current_team, Tache $tache): RedirectResponse
    {
        $this->organisation($request, $current_team);
        abort_unless($tache->team_id === $current_team->id, 404);

        $user = $request->user();
        abort_unless($tache->assigne_a === $user->id || $this->pilote($request, $current_team), 403);

        if ($tache->statut !== 'a_faire') {
            throw ValidationException::withMessages(['tache' => 'Cette tâche est déjà terminée.']);
        }

        // Déposer un engagement : on demande la date du dépôt à l'APDP.
        $donnees = $request->validate([
            'depose_le' => [$tache->type === 'engagement_conformite' ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
        ], [
            'depose_le.required' => "Indiquez la date à laquelle l'engagement a été déposé à l'APDP.",
            'depose_le.before_or_equal' => 'La date de dépôt ne peut pas être dans le futur.',
        ]);

        $tache->update(['statut' => 'terminee', 'terminee_le' => now(), 'terminee_par' => $user->id]);

        if ($tache->engagement) {
            $tache->engagement->update(['statut' => 'depose', 'depose_le' => $donnees['depose_le']]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tâche terminée.']);

        return back();
    }

    /** Organisation seulement, et membre avec un rôle de conformité. */
    private function organisation(Request $request, Team $team): void
    {
        abort_if($team->is_personal, 404);
        abort_unless($request->user()->aPermissionConformite($team, PermissionConformite::Consulter), 403);
    }

    /** Le DPO et le responsable voient et pilotent toutes les tâches. */
    private function pilote(Request $request, Team $team): bool
    {
        $user = $request->user();

        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }
}