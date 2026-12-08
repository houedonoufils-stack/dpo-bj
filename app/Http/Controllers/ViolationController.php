<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\Violation;
use App\Support\Violations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Le registre des violations de données (cahier §3.9), module de l'offre Pro (page Tarifs).
 */
class ViolationController extends Controller
{
    /** La liste des violations, et le formulaire de déclaration rapide. */
    public function index(Request $request, Team $current_team): Response
    {
        $this->verifierAcces($request, $current_team, verifierModule: false);

        $actif = Violations::moduleActif($current_team);

        $violations = ! $actif ? collect() : $current_team->violations()
            ->withCount('traitements')
            ->latest('decouverte_le')
            ->get()
            ->map(fn (Violation $v) => [
                'id' => $v->id,
                'titre' => $v->titre,
                'decouverteLe' => $this->heureBenin($v->decouverte_le),
                'statut' => $v->statut,
                'niveauRisque' => $v->niveau_risque ? Violations::NIVEAUX_RISQUE[$v->niveau_risque] : null,
                'nbFiches' => $v->traitements_count,
                'compteARebours' => $v->estOuverte() ? Violations::compteARebours($v) : null,
            ]);

        return Inertia::render('violations/index', [
            'slug' => $current_team->slug,
            'moduleActif' => $actif,
            'violations' => $violations,
            'fiches' => $actif ? $current_team->traitements()->get(['id', 'nom']) : [],
            'maintenant' => now()->timezone('Africa/Porto-Novo')->format('Y-m-d\TH:i'),
        ]);
    }

    /** Déclare une violation (déclaration rapide). */
    public function store(Request $request, Team $current_team): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);

        $donnees = $request->validate([
            'titre' => ['required', 'string', 'max:200'],
            'decouverte_le' => ['required', 'string'],
            'description' => ['nullable', 'string', 'max:5000'],
            'fiches' => ['array'],
            'fiches.*' => ['integer'],
        ]);

        $violation = Violations::declarer(
            $request->user(),
            $current_team,
            $donnees['titre'],
            $donnees['decouverte_le'],
            $donnees['description'] ?? null,
            array_map('intval', $donnees['fiches'] ?? []),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Violation déclarée. Le compte à rebours de 72 h a démarré.']);

        return to_route('violations.show', [$current_team->slug, $violation->id]);
    }

    /** Une violation : qualification, compte à rebours, chronologie, notifications. */
    public function show(Request $request, Team $current_team, Violation $violation): Response
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($violation->team_id === $current_team->id, 404);

        $violation->load(['team', 'traitements:id,nom', 'evenements.auteur:id,name']);

        return Inertia::render('violations/show', [
            'slug' => $current_team->slug,
            'violation' => [
                'id' => $violation->id,
                'titre' => $violation->titre,
                'description' => $violation->description,
                'statut' => $violation->statut,
                'decouverteLe' => $this->heureBenin($violation->decouverte_le),
                'survenueLe' => $this->heureBenin($violation->survenue_le),
                'nature' => $violation->nature,
                'niveauRisque' => $violation->niveau_risque,
                'categoriesDonnees' => $violation->categories_donnees,
                'donneesSensibles' => $violation->donnees_sensibles,
                'categoriesPersonnes' => $violation->categories_personnes,
                'nbPersonnes' => $violation->nb_personnes,
                'consequences' => $violation->consequences,
                'mesuresCorrectives' => $violation->mesures_correctives,
                'retourExperience' => $violation->retour_experience,
                'notifieeApdpLe' => $this->heureBenin($violation->notifiee_apdp_le),
                'referenceApdp' => $violation->reference_apdp,
                'notifieePersonnesLe' => $this->heureBenin($violation->notifiee_personnes_le),
                'dispense' => $violation->dispense_personnes ? Violations::DISPENSES[$violation->dispense_personnes] : null,
                'justificationDispense' => $violation->justification_dispense,
            ],
            'compteARebours' => $violation->estOuverte() ? Violations::compteARebours($violation) : null,
            'personnesAInformer' => Violations::personnesAInformer($violation),
            'manques' => Violations::manquesAvantCloture($violation),
            'modeles' => [
                'apdp' => Violations::modeleApdp($violation),
                'personnes' => Violations::modelePersonnes($violation),
            ],
            'fiches' => $violation->traitements->map(fn ($t) => ['id' => $t->id, 'nom' => $t->nom]),
            'chronologie' => $violation->evenements->map(fn ($e) => [
                'id' => $e->id,
                'type' => $e->type,
                'libelle' => Violations::EVENEMENTS[$e->type] ?? $e->type,
                'le' => $this->heureBenin($e->survenu_le),
                'texte' => $e->texte,
                'auteur' => $e->auteur?->name,
            ]),
            'peutGerer' => Violations::peutGerer($request->user(), $current_team) && $violation->estOuverte(),
            'natures' => $this->options(Violations::NATURES),
            'niveauxRisque' => $this->options(Violations::NIVEAUX_RISQUE),
            'dispenses' => $this->options(Violations::DISPENSES),
            'maintenant' => now()->timezone('Africa/Porto-Novo')->format('Y-m-d\TH:i'),
        ]);
    }

    /** Une action sur la violation : qualifier, mesure, notifier l'APDP, informer, dispenser, clôturer. */
    public function action(Request $request, Team $current_team, Violation $violation): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($violation->team_id === $current_team->id, 404);
        abort_unless(Violations::peutGerer($request->user(), $current_team), 403);

        $request->validate([
            'action' => ['required', Rule::in(['qualifier', 'mesure', 'notifier_apdp', 'notifier_personnes', 'dispenser', 'cloturer'])],
        ]);

        $user = $request->user();

        match ($request->string('action')->toString()) {
            'qualifier' => Violations::qualifier($user, $violation, $request->only([
                'nature', 'niveau_risque', 'survenue_le', 'categories_donnees', 'donnees_sensibles',
                'categories_personnes', 'nb_personnes', 'consequences',
            ])),
            'mesure' => Violations::ajouterMesure($user, $violation, (string) $request->input('mesure')),
            'notifier_apdp' => Violations::notifierApdp($user, $violation, $request->input('date'), $request->input('reference_apdp')),
            'notifier_personnes' => Violations::notifierPersonnes($user, $violation, $request->input('date')),
            'dispenser' => Violations::dispenser($user, $violation, $request->input('dispense_personnes'), $request->input('justification_dispense')),
            'cloturer' => Violations::cloturer($user, $violation, $request->input('retour_experience')),
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Enregistré.']);

        return back();
    }

    // ---------- Aides ----------

    /** Espace d'organisation, droit de consulter, et module dans l'offre (sinon 403). */
    private function verifierAcces(Request $request, Team $team, bool $verifierModule = true): void
    {
        abort_if($team->is_personal, 404);
        abort_unless(Violations::peutDeclarer($request->user(), $team), 403);

        if ($verifierModule) {
            abort_unless(Violations::moduleActif($team), 403, "La gestion des violations fait partie de l'offre Pro.");
        }
    }

    /** Une date en heure du Bénin, pour l'affichage. */
    private function heureBenin($date): ?string
    {
        return $date?->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i');
    }

    private function options(array $liste): array
    {
        return collect($liste)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all();
    }
}