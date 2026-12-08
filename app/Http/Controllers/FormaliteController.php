<?php

namespace App\Http\Controllers;

use App\Enums\PermissionConformite;
use App\Models\Formalite;
use App\Models\Team;
use App\Support\Formalites;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Les dossiers de formalités APDP de l'organisation (cahier §3.2).
 */
class FormaliteController extends Controller
{
        /** La liste des dossiers, avec l'état du délai de l'art. 412 et les formulaires de l'offre. */
    public function index(Request $request, Team $current_team): Response
    {
        $this->verifierLecture($request, $current_team);

        $dossiers = Formalite::where('team_id', $current_team->id)
            ->withCount('traitements')
            ->latest()
            ->get()
            ->map(fn (Formalite $f) => [
                'id' => $f->id,
                'objet' => $f->objet,
                'regime' => Formalites::REGIMES[$f->regime]['label'],
                'categorie' => Formalites::CATEGORIES[$f->categorie],
                'statut' => $f->statut,
                'statutLibelle' => Formalites::ETAPES[$f->statut],
                'nbFiches' => $f->traitements_count,
                'deposeLe' => $f->depose_le?->format('d/m/Y'),
                'delai' => Formalites::etatDelai($f),
            ]);

        return Inertia::render('formalites/index', [
            'slug' => $current_team->slug,
            'dossiers' => $dossiers,
            'nbFichesDisponibles' => Formalites::fichesDisponibles($current_team)->count(),
            'peutGerer' => Formalites::peutGerer($request->user(), $current_team),

            // Les formulaires APDP de l'offre (page Tarifs)
            'formulaires' => [
                'utilises' => $current_team->formulairesUtilises(),
                'max' => $current_team->maxFormulaires(),
                'peutCreer' => $current_team->peutCreerFormulaire(),
                'message' => $current_team->messageLimiteFormulaires(),
            ],
        ]);
    }
    /** Le formulaire de création : les fiches validées qui peuvent entrer dans un dossier. */
    public function create(Request $request, Team $current_team): Response|RedirectResponse
    {
        $this->verifierGestion($request, $current_team);

        // Tous les formulaires de l'offre sont utilisés : retour à la liste, qui affiche le message
        if (! $current_team->peutCreerFormulaire()) {
            return to_route('formalites.index', $current_team->slug);
        }

        $fiches = Formalites::fichesDisponibles($current_team)->map(function ($fiche) {
            $regime = Formalites::regimeSuggere($fiche);

            return [
                'id' => $fiche->id,
                'nom' => $fiche->nom,
                'version' => $fiche->version ?? 1,
                'regimeSuggere' => $regime,
                'categorieSuggeree' => Formalites::categorieSuggeree($fiche, $regime),
            ];
        })->values();

        return Inertia::render('formalites/nouveau', [
            'slug' => $current_team->slug,
            'fiches' => $fiches,
            'regimes' => $this->options(array_map(fn ($r) => $r['label'].' ('.$r['article'].')', Formalites::REGIMES)),
            'categories' => $this->options(Formalites::CATEGORIES),
        ]);
    }

    /** Crée le dossier. */
    public function store(Request $request, Team $current_team): RedirectResponse
    {
        $this->verifierGestion($request, $current_team);

        $donnees = $request->validate([
            'fiches' => ['required', 'array', 'min:1'],
            'fiches.*' => ['integer'],
            'objet' => ['required', 'string', 'max:200'],
            'regime' => ['required', Rule::in(array_keys(Formalites::REGIMES))],
            'categorie' => ['required', Rule::in(array_keys(Formalites::CATEGORIES))],
        ]);

        $formalite = Formalites::creer(
            $request->user(),
            $current_team,
            array_map('intval', $donnees['fiches']),
            $donnees['objet'],
            $donnees['regime'],
            $donnees['categorie'],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dossier créé.']);

        return to_route('formalites.show', [$current_team->slug, $formalite->id]);
    }

    /** Un dossier : ses fiches, son suivi façon colis et les étapes possibles. */
    public function show(Request $request, Team $current_team, Formalite $formalite): Response
    {
        $this->verifierLecture($request, $current_team);
        abort_unless($formalite->team_id === $current_team->id, 404);

        $formalite->load(['traitements', 'evenements.auteur']);
        $regime = Formalites::REGIMES[$formalite->regime];

        return Inertia::render('formalites/show', [
            'slug' => $current_team->slug,
            'dossier' => [
                'id' => $formalite->id,
                'objet' => $formalite->objet,
                'regime' => $regime['label'],
                'article' => $regime['article'],
                'nomDecision' => $regime['decision'],
                'categorie' => Formalites::CATEGORIES[$formalite->categorie],
                'statut' => $formalite->statut,
                'statutLibelle' => Formalites::ETAPES[$formalite->statut],
                'modeDepot' => $formalite->mode_depot ? Formalites::MODES_DEPOT[$formalite->mode_depot] : null,
                'referenceApdp' => $formalite->reference_apdp,
                'numeroDecision' => $formalite->numero_decision,
                'echeance' => Formalites::echeance($formalite)?->format('d/m/Y'),
                'delai' => Formalites::etatDelai($formalite),
            ],
            'fiches' => $formalite->traitements->map(fn ($t) => [
                'id' => $t->id,
                'nom' => $t->nom,
                'versionDossier' => $t->pivot->version,
                'versionActuelle' => $t->version ?? 1,
            ]),
            'suivi' => $formalite->evenements->map(fn ($e) => [
                'etape' => $e->etape,
                'libelle' => Formalites::ETAPES[$e->etape],
                'date' => $e->date_etape->format('d/m/Y'),
                'note' => $e->note,
                'auteur' => $e->auteur?->name,
            ]),
            'actions' => Formalites::actionsPossibles($request->user(), $formalite),
            'modesDepot' => $this->options(Formalites::MODES_DEPOT),
        ]);
    }

    /** Fait avancer le dossier d'une étape. */
    public function etape(Request $request, Team $current_team, Formalite $formalite): RedirectResponse
    {
        $this->verifierGestion($request, $current_team);
        abort_unless($formalite->team_id === $current_team->id, 404);

        $request->validate([
            'action' => ['required', Rule::in(['deposer', 'accuser', 'proroger', 'decider'])],
            'date' => ['required', 'date'],
            'mode_depot' => ['nullable', 'string'],
            'reference_apdp' => ['nullable', 'string', 'max:100'],
            'decision' => ['nullable', 'string'],
            'numero_decision' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        Formalites::appliquer(
            $request->user(),
            $formalite,
            $request->string('action')->toString(),
            $request->only(['date', 'mode_depot', 'reference_apdp', 'decision', 'numero_decision', 'note']),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Étape enregistrée.']);

        return back();
    }

    // ---------- Contrôles d'accès ----------

    /** Espace d'organisation seulement, et droit de consulter. */
    private function verifierLecture(Request $request, Team $team): void
    {
        abort_if($team->is_personal, 404);
        abort_unless($request->user()->aPermissionConformite($team, PermissionConformite::Consulter), 403);
    }

    /** Pour agir : le responsable ou le DPO. */
    private function verifierGestion(Request $request, Team $team): void
    {
        abort_if($team->is_personal, 404);
        abort_unless(Formalites::peutGerer($request->user(), $team), 403);
    }

    /** Transforme ['cle' => 'Libellé'] en liste pour un <select>. */
    private function options(array $liste): array
    {
        return collect($liste)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all();
    }
}