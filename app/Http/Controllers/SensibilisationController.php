<?php

namespace App\Http\Controllers;

use App\Models\Sensibilisation;
use App\Models\Team;
use App\Support\Sensibilisations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La page « Formation protection données » (cahier §3.12), offres Avancé et Pro.
 */
class SensibilisationController extends Controller
{
    public function index(Request $request, Team $current_team): Response
    {
        $team = $current_team;
        $this->verifierAcces($request, $team, verifierModule: false);

        $actif = Sensibilisations::moduleActif($team);

        return Inertia::render('sensibilisation/index', [
            'slug' => $team->slug,
            'moduleActif' => $actif,
            'peutGerer' => $actif && Sensibilisations::peutGerer($request->user(), $team),
            'indicateur' => $actif ? Sensibilisations::indicateur($team) : null,
            'sensibilisations' => $actif
                ? $team->sensibilisations()
                    ->orderByDesc('le')
                    ->orderByDesc('id')
                    ->limit(500)
                    ->get()
                    ->map(fn (Sensibilisation $s) => [
                        'id' => $s->id,
                        'personne' => $s->personne,
                        'service' => $s->service,
                        'theme' => $s->libelleTheme(),
                        'mode' => $s->libelleMode(),
                        'le' => $s->le->format('d/m/Y'),
                        'duree_heures' => $s->duree_heures,
                        'preuve' => $s->preuve,
                        'valide' => $s->estValide(),
                    ])
                : [],
            'themes' => config('formation.themes'),
            'modes' => config('formation.modes'),
            'ressources' => config('formation.ressources_apdp'),
            'videos' => config('formation.videos'),
            'academie' => url('/academie'),
        ]);
    }

    /** Une seule route POST pour toutes les actions de la page. */
    public function action(Request $request, Team $current_team): RedirectResponse
    {
        $team = $current_team;
        $this->verifierAcces($request, $team, verifierModule: true);

        abort_unless(Sensibilisations::peutGerer($request->user(), $team), 403);

        match ($request->string('action')->toString()) {
            'ajouter' => Sensibilisations::enregistrer($team, $request->user(), $request->all()),
            'supprimer' => Sensibilisations::supprimer(
                // Une ligne d'une autre organisation → 404
                $team->sensibilisations()->findOrFail($request->integer('id'))
            ),
            'effectif' => Sensibilisations::enregistrerEffectif($team, $request->input('effectif')),
            default => abort(404),
        };

        return back();
    }

    private function verifierAcces(Request $request, Team $team, bool $verifierModule): void
    {
        abort_unless(Sensibilisations::peutVoir($request->user(), $team), 403);

        if ($verifierModule) {
            abort_unless(Sensibilisations::moduleActif($team), 403);
        }
    }
}