<?php

namespace App\Http\Controllers;

use App\Enums\PermissionConformite;
use App\Models\Team;
use App\Support\Onboarding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

use App\Support\Registre;

/**
 * Onboarding d'une organisation (cahier des charges, section 4.3).
 *
 * Étape 1 : les 5 questions (secteur, taille, statut, implantation, DPO).
 * Étape 2 : les traitements types du secteur, à cocher.
 * Étape 3 (vos formalités) : viendra avec le registre des traitements.
 *
 * Réservé au titulaire et aux administrateurs du compte (droit « update » sur l'organisation).
 */
class OnboardingController extends Controller
{
    /** Étape 1 : les 5 questions. */
    public function questions(Request $request, Team $current_team): Response
    {
        $team = $this->organisation($current_team);

        // Réponses en cours de saisie (aperçu des déductions) ou réponses enregistrées
        $reponses = [
            'secteur' => $request->query('secteur', $team->secteur),
            'taille' => $request->query('taille', $team->taille),
            'statut' => $request->query('statut', $team->statut),
            'implantation' => $request->query('implantation', $team->implantation),
            'dpo' => $request->query('dpo', $team->dpo_designe),
        ];

        return Inertia::render('onboarding/questions', [
            'team' => $this->resume($team),
            'reponses' => [
                'secteur' => $team->secteur,
                'taille' => $team->taille,
                'statut' => $team->statut,
                'implantation' => $team->implantation,
                'dpo' => $team->dpo_designe,
            ],
            'deductions' => Onboarding::deductions(array_map(
                fn ($valeur) => is_string($valeur) ? $valeur : null,
                $reponses,
            )),
            'options' => [
                'secteurs' => Onboarding::options('secteurs'),
                'tailles' => Onboarding::options('tailles'),
                'statuts' => Onboarding::options('statuts'),
                'implantations' => Onboarding::options('implantations'),
                'dpo' => Onboarding::options('dpo'),
            ],
        ]);
    }

    /** Enregistre les 5 réponses, puis passe à l'étape 2. */
    public function enregistrerQuestions(Request $request, Team $current_team): RedirectResponse
    {
        $team = $this->organisation($current_team);

        $valide = $request->validate([
            'secteur' => ['required', Rule::in(array_keys(config('onboarding.secteurs')))],
            'taille' => ['required', Rule::in(array_keys(config('onboarding.tailles')))],
            'statut' => ['required', Rule::in(array_keys(config('onboarding.statuts')))],
            'implantation' => ['required', Rule::in(array_keys(config('onboarding.implantations')))],
            'dpo' => ['required', Rule::in(array_keys(config('onboarding.dpo')))],
        ], [
            '*.required' => 'Choisissez une réponse.',
            '*.in' => 'Cette réponse n\'est pas dans la liste.',
        ]);

        // Si le secteur change, les traitements cochés pour l'ancien secteur ne valent plus
        $traitements = $team->secteur === $valide['secteur'] ? $team->traitements_types : null;

        $team->update([
            'secteur' => $valide['secteur'],
            'taille' => $valide['taille'],
            'statut' => $valide['statut'],
            'implantation' => $valide['implantation'],
            'dpo_designe' => $valide['dpo'],
            'traitements_types' => $traitements,
        ]);

        return to_route('onboarding.traitements', ['current_team' => $team->slug]);
    }

    /** Étape 2 : les traitements types du secteur. */
    public function traitements(Team $current_team): Response|RedirectResponse
    {
        $team = $this->organisation($current_team);

        if (! $team->aReponduAuxQuestions()) {
            return to_route('onboarding.questions', ['current_team' => $team->slug]);
        }

        return Inertia::render('onboarding/traitements', [
            'team' => $this->resume($team),
            'traitements' => Onboarding::traitementsProposes($team->secteur),
            'coches' => $team->traitements_types ?? [],
            'resume' => [
                ['question' => 'Secteur', 'reponse' => config("onboarding.secteurs.{$team->secteur}")],
                ['question' => 'Taille', 'reponse' => config("onboarding.tailles.{$team->taille}")],
                ['question' => 'Statut', 'reponse' => config("onboarding.statuts.{$team->statut}")],
                ['question' => 'Établie au Bénin', 'reponse' => config("onboarding.implantations.{$team->implantation}")],
                ['question' => 'DPO désigné', 'reponse' => config("onboarding.dpo.{$team->dpo_designe}")],
            ],
        ]);
    }

    /** Enregistre les traitements cochés et termine l'onboarding. */
    public function enregistrerTraitements(Request $request, Team $current_team): RedirectResponse
    {
        $team = $this->organisation($current_team);

        if (! $team->aReponduAuxQuestions()) {
            return to_route('onboarding.questions', ['current_team' => $team->slug]);
        }

        $slugs = array_column(Onboarding::traitementsProposes($team->secteur), 'slug');

        $valide = $request->validate([
            'traitements' => ['present', 'array'],
            'traitements.*' => ['string', Rule::in($slugs)],
        ]);

                $team->update([
            'traitements_types' => array_values(array_unique($valide['traitements'])),
            'onboarding_termine_le' => $team->onboarding_termine_le ?? now(),
        ]);

        // Une fiche préremplie dans le registre pour chaque traitement coché (section 6.1)
        $creees = Registre::creerDepuisOnboarding($team, $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $creees > 0
                ? "Votre organisation est présentée : {$creees} fiche(s) créée(s) dans votre registre."
                : 'Votre organisation est présentée.',
        ]);

        return to_route('registre.index', ['current_team' => $team->slug]);
    }

       /**
     * Organisation (pas l'espace personnel) que l'utilisateur a le droit de présenter :
     * responsable du traitement ou DPO (cahier des charges, section 2.3).
     */
    private function organisation(Team $team): Team
    {
        abort_if($team->is_personal, 404);

        abort_unless(
            request()->user()->aPermissionConformite($team, PermissionConformite::PresenterOrganisation),
            403,
        );

        return $team;
    }

    /** @return array{name: string, slug: string} */
    private function resume(Team $team): array
    {
        return ['name' => $team->name, 'slug' => $team->slug];
    }
}