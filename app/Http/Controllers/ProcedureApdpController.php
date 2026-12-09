<?php

namespace App\Http\Controllers;

use App\Models\ProcedureApdp;
use App\Models\Team;
use App\Support\ProceduresApdp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Contrôles et injonctions de l'APDP (cahier §3.12), module des offres Avancé et Pro.
 */
class ProcedureApdpController extends Controller
{
    /** La préparation au contrôle et la liste des procédures. */
    public function index(Request $request, Team $current_team): Response
    {
        $this->verifierAcces($request, $current_team, verifierModule: false);

        $actif = ProceduresApdp::moduleActif($current_team);

        $procedures = ! $actif ? collect() : $current_team->proceduresApdp()
            ->latest('recue_le')
            ->latest('id')
            ->get()
            ->map(fn (ProcedureApdp $p) => [
                'id' => $p->id,
                'type' => $p->libelle(),
                'article' => $p->reglage()['article'] ?? null,
                'objet' => $p->objet,
                'recueLe' => $p->recue_le->format('d/m/Y'),
                'statut' => $p->statut,
                'statutLibelle' => ProceduresApdp::STATUTS[$p->statut],
                'compteARebours' => ProceduresApdp::compteARebours($p),
            ]);

        return Inertia::render('procedures-apdp/index', [
            'slug' => $current_team->slug,
            'moduleActif' => $actif,
            'procedures' => $procedures,
            'pouvoirs' => $actif ? config('procedures_apdp.pouvoirs', []) : [],
            'procedureAccueil' => $actif ? ProceduresApdp::procedureAccueil($current_team) : null,
            'accueilRedige' => (bool) $current_team->procedure_accueil_controle,
            'types' => collect(ProceduresApdp::types())->map(fn ($r, $cle) => [
                'value' => $cle,
                'label' => $r['label'].' ('.$r['article'].')',
                'delaiDefaut' => $r['delai_defaut'],
                'delaiMax' => $r['delai_max'],
                'delaiFixe' => $r['delai_fixe'],
                'delaiRequis' => $r['delai_requis'],
            ])->values(),
            'peutGerer' => ProceduresApdp::peutGerer($request->user(), $current_team),
            'aujourdhui' => today()->format('Y-m-d'),
        ]);
    }

    /** Enregistre une procédure reçue de l'APDP. */
    public function store(Request $request, Team $current_team): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless(ProceduresApdp::peutGerer($request->user(), $current_team), 403);

        $procedure = ProceduresApdp::enregistrer(
            $request->user(),
            $current_team,
            $request->only(['type', 'objet', 'reference_apdp', 'recue_le', 'delai_jours']),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Procédure enregistrée.']);

        return to_route('procedures-apdp.show', [$current_team->slug, $procedure->id]);
    }

    /** Enregistre la procédure interne d'accueil d'un contrôle (§3.12). */
    public function accueil(Request $request, Team $current_team): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless(ProceduresApdp::peutGerer($request->user(), $current_team), 403);

        ProceduresApdp::enregistrerAccueil($current_team, $request->input('procedure_accueil'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Procédure d'accueil enregistrée."]);

        return back();
    }

    /** Une procédure : compte à rebours, chronologie, réponse, issue. */
    public function show(Request $request, Team $current_team, ProcedureApdp $procedure): Response
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($procedure->team_id === $current_team->id, 404);

        $procedure->load('evenements.auteur:id,name');
        $reglage = $procedure->reglage();

        return Inertia::render('procedures-apdp/show', [
            'slug' => $current_team->slug,
            'procedure' => [
                'id' => $procedure->id,
                'type' => $procedure->libelle(),
                'article' => $reglage['article'] ?? null,
                'libelleReponse' => $reglage['reponse'] ?? 'Réponse',
                'objet' => $procedure->objet,
                'referenceApdp' => $procedure->reference_apdp,
                'recueLe' => $procedure->recue_le->format('d/m/Y'),
                'delaiJours' => $procedure->delai_jours,
                'echeance' => $procedure->echeance?->format('d/m/Y'),
                'reponduLe' => $procedure->repondue_le?->format('d/m/Y'),
                'reponse' => $procedure->reponse,
                'issue' => $procedure->issue,
                'statut' => $procedure->statut,
                'statutLibelle' => ProceduresApdp::STATUTS[$procedure->statut],
                'recueLeIso' => $procedure->recue_le->format('Y-m-d'),
            ],
            'compteARebours' => ProceduresApdp::compteARebours($procedure),
            'chronologie' => $procedure->evenements->map(fn ($e) => [
                'id' => $e->id,
                'libelle' => ProceduresApdp::EVENEMENTS[$e->type] ?? $e->type,
                'le' => $e->survenu_le->format('d/m/Y'),
                'texte' => $e->texte,
                'auteur' => $e->auteur?->name,
            ]),
            'peutGerer' => ProceduresApdp::peutGerer($request->user(), $current_team) && $procedure->statut !== 'close',
            'aujourdhui' => today()->format('Y-m-d'),
        ]);
    }

    /** Une action : répondre, noter, clore. */
    public function action(Request $request, Team $current_team, ProcedureApdp $procedure): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($procedure->team_id === $current_team->id, 404);
        abort_unless(ProceduresApdp::peutGerer($request->user(), $current_team), 403);

        $request->validate(['action' => ['required', Rule::in(['repondre', 'noter', 'clore'])]]);

        $user = $request->user();

        match ($request->string('action')->toString()) {
            'repondre' => ProceduresApdp::repondre($user, $procedure, $request->input('date'), $request->input('reponse')),
            'noter' => ProceduresApdp::noter($user, $procedure, $request->input('note')),
            'clore' => ProceduresApdp::clore($user, $procedure, $request->input('issue')),
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Enregistré.']);

        return back();
    }

    // ---------- Aides ----------

    /** Espace d'organisation, droit de consulter, et module dans l'offre (sinon 403). */
    private function verifierAcces(Request $request, Team $team, bool $verifierModule = true): void
    {
        abort_if($team->is_personal, 404);
        abort_unless(ProceduresApdp::peutVoir($request->user(), $team), 403);

        if ($verifierModule) {
            abort_unless(ProceduresApdp::moduleActif($team), 403, "Le suivi des injonctions de l'APDP fait partie des offres Avancé et Pro.");
        }
    }
}