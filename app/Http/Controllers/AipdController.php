<?php

namespace App\Http\Controllers;

use App\Models\Aipd;
use App\Models\Team;
use App\Support\AnalysesImpact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Les analyses d'impact (cahier §3.8), module « Audit et analyse d'impact » de l'offre Pro.
 */
class AipdController extends Controller
{
    /** La liste des AIPD, et les fiches qui semblent en demander une. */
    public function index(Request $request, Team $current_team): Response
    {
        $this->verifierAcces($request, $current_team, verifierModule: false);

        $actif = AnalysesImpact::moduleActif($current_team);

        $aipds = ! $actif ? collect() : $current_team->aipds()
            ->with('traitement:id,nom,version')
            ->latest()
            ->get()
            ->map(fn (Aipd $a) => [
                'id' => $a->id,
                'fiche' => $a->traitement->nom,
                'statut' => $a->statut,
                'aReexaminer' => AnalysesImpact::aReexaminer($a),
                'reexamenLe' => $a->reexamen_le?->format('d/m/Y'),
                'creeeLe' => $a->created_at->format('d/m/Y'),
            ]);

        $fiches = ! $actif ? collect() : $current_team->traitements()->with('aipds')->get()->map(fn ($f) => [
            'id' => $f->id,
            'nom' => $f->nom,
            'manquante' => AnalysesImpact::manquantePour($f),
            // L'AIPD déjà en cours pour cette fiche, s'il y en a une : on la continue au lieu d'en ouvrir une autre
            'aipdEnCours' => $f->aipds->firstWhere('statut', 'en_cours')?->id,
        ]);

        return Inertia::render('aipd/index', [
            'slug' => $current_team->slug,
            'moduleActif' => $actif,
            'aipds' => $aipds,
            'fiches' => $fiches->values(),
            'peutGerer' => AnalysesImpact::peutGerer($request->user(), $current_team),
        ]);
    }

    /** Ouvre une AIPD sur une fiche. */
    public function store(Request $request, Team $current_team): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless(AnalysesImpact::peutGerer($request->user(), $current_team), 403);

        $request->validate(['traitement_id' => ['required', 'integer']]);

        $aipd = AnalysesImpact::creer($request->user(), $current_team, $request->integer('traitement_id'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Analyse d'impact ouverte."]);

        return to_route('aipd.show', [$current_team->slug, $aipd->id]);
    }

    /** Une AIPD : le contenu, la grille, le plan d'action, l'avis du DPO, la consultation. */
    public function show(Request $request, Team $current_team, Aipd $aipd): Response
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($aipd->team_id === $current_team->id, 404);

        $aipd->load(['team', 'traitement:id,nom,version', 'risques', 'actions.responsable:id,name', 'auteurAvis:id,name']);
        $user = $request->user();
        $echeance = AnalysesImpact::echeanceConsultation($aipd);

        return Inertia::render('aipd/show', [
            'slug' => $current_team->slug,
            'aipd' => [
                'id' => $aipd->id,
                'statut' => $aipd->statut,
                'fiche' => ['id' => $aipd->traitement->id, 'nom' => $aipd->traitement->nom],
                'versionFiche' => $aipd->version_fiche,
                'versionActuelle' => $aipd->traitement->version ?? 1,
                'declencheurs' => $aipd->declencheurs ?? [],
                'conception' => $aipd->conception ?? [],
                'description' => $aipd->description,
                'necessite' => $aipd->necessite,
                'consultationPersonnes' => $aipd->consultation_personnes,
                'avisDpo' => $aipd->avis_dpo,
                'avisDpoLe' => $aipd->avis_dpo_le?->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i'),
                'avisDpoPar' => $aipd->auteurAvis?->name,
                'consultationDeposeeLe' => $aipd->consultation_deposee_le?->format('d/m/Y'),
                'consultationProrogee' => $aipd->consultation_prorogee,
                'consultationReponseLe' => $aipd->consultation_reponse_le?->format('d/m/Y'),
                'consultationReponse' => $aipd->consultation_reponse,
                'reexamenLe' => $aipd->reexamen_le?->format('d/m/Y'),
            ],
            'risques' => $aipd->risques->map(fn ($r) => [
                'id' => $r->id,
                'libelle' => $r->libelle,
                'gravite' => $r->gravite,
                'vraisemblance' => $r->vraisemblance,
                'mesures' => $r->mesures,
                'graviteResiduelle' => $r->gravite_residuelle,
                'vraisemblanceResiduelle' => $r->vraisemblance_residuelle,
                'eleve' => $r->estEleve(),
                'residuelEleve' => $r->residuelEleve(),
            ]),
            'actions' => $aipd->actions->map(fn ($a) => [
                'id' => $a->id,
                'libelle' => $a->libelle,
                'responsable' => $a->responsable?->name,
                'echeance' => $a->echeance?->format('d/m/Y'),
                'faiteLe' => $a->faite_le?->format('d/m/Y'),
                'enRetard' => $a->estEnRetard(),
            ]),
            'consultationRequise' => AnalysesImpact::consultationRequise($aipd),
            'echeanceConsultation' => $echeance?->format('d/m/Y'),
            'consultationDepassee' => $echeance !== null && $aipd->consultation_reponse_le === null && $echeance->lt(today()),
            'manques' => AnalysesImpact::manques($aipd),
            'aReexaminer' => AnalysesImpact::aReexaminer($aipd),
            'peutGerer' => AnalysesImpact::peutGerer($user, $current_team) && ! $aipd->estTerminee(),
            'peutDonnerAvis' => AnalysesImpact::peutDonnerAvis($user, $current_team) && ! $aipd->estTerminee(),
            'listes' => [
                'declencheurs' => $this->options(AnalysesImpact::declencheurs()),
                'conception' => $this->options(config('aipd.conception', [])),
                'echelle' => $this->options(config('aipd.echelle', [])),
            ],
            'membres' => $current_team->members()->get(['users.id', 'users.name'])->map(fn ($m) => ['id' => $m->id, 'name' => $m->name]),
            'aujourdhui' => today()->format('Y-m-d'),
        ]);
    }

    /** Une action sur l'AIPD. */
    public function action(Request $request, Team $current_team, Aipd $aipd): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($aipd->team_id === $current_team->id, 404);
        abort_unless(AnalysesImpact::peutGerer($request->user(), $current_team), 403);

        $request->validate([
            'action' => ['required', Rule::in([
                'enregistrer', 'ajouter_risque', 'supprimer_risque', 'ajouter_action', 'terminer_action',
                'avis', 'deposer_consultation', 'proroger_consultation', 'reponse_consultation', 'terminer',
            ])],
        ]);

        $aipd->load(['team', 'risques', 'traitement']);

        match ($request->string('action')->toString()) {
            'enregistrer' => AnalysesImpact::enregistrer($aipd, $request->only(['declencheurs', 'conception', 'description', 'necessite', 'consultation_personnes'])),
            'ajouter_risque' => AnalysesImpact::ajouterRisque($aipd, $request->only(['libelle', 'gravite', 'vraisemblance', 'mesures', 'gravite_residuelle', 'vraisemblance_residuelle'])),
            'supprimer_risque' => AnalysesImpact::supprimerRisque($aipd, $request->integer('risque_id')),
            'ajouter_action' => AnalysesImpact::ajouterAction($aipd, $request->only(['libelle', 'responsable_id', 'echeance'])),
            'terminer_action' => AnalysesImpact::terminerAction($aipd, $request->integer('action_id')),
            'avis' => AnalysesImpact::donnerAvis($request->user(), $aipd, $request->input('avis_dpo')),
            'deposer_consultation' => AnalysesImpact::deposerConsultation($aipd, $request->input('date')),
            'proroger_consultation' => AnalysesImpact::prorogerConsultation($aipd),
            'reponse_consultation' => AnalysesImpact::enregistrerReponse($aipd, $request->input('date'), $request->input('consultation_reponse')),
            'terminer' => AnalysesImpact::terminer($aipd),
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Enregistré.']);

        return back();
    }

    // ---------- Aides ----------

    /** Espace d'organisation, droit de consulter, et module dans l'offre (sinon 403). */
    private function verifierAcces(Request $request, Team $team, bool $verifierModule = true): void
    {
        abort_if($team->is_personal, 404);
        abort_unless(AnalysesImpact::peutVoir($request->user(), $team), 403);

        if ($verifierModule) {
            abort_unless(AnalysesImpact::moduleActif($team), 403, "L'audit et l'analyse d'impact font partie de l'offre Pro.");
        }
    }

    private function options(array $liste): array
    {
        return collect($liste)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values()->all();
    }
}