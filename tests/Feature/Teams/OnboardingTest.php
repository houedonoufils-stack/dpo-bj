<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\Onboarding;
use Inertia\Testing\AssertableInertia as Assert;

/** Une organisation neuve avec son titulaire et un simple membre. */
function organisationNeuve(): array
{
    $titulaire = User::factory()->create();
    $membre = User::factory()->create();
    $organisation = Team::factory()->create(['name' => 'Clinique Exemple']);

    $organisation->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);
    $organisation->members()->attach($membre, ['role' => TeamRole::Member->value, 'role_conformite' => 'lecteur']);

    return [$organisation, $titulaire, $membre];
}

function reponsesClinique(): array
{
    return [
        'secteur' => 'sante',
        'taille' => '11-50',
        'statut' => 'prive',
        'implantation' => 'benin',
        'dpo' => 'non',
    ];
}

test("après la création d'une organisation, on arrive sur la page d'attente de vérification", function () {
    // L'onboarding vient après l'accord de l'équipe dpo.bj et le paiement (décision du boss, 22/12)
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('teams.store'), ['name' => 'Clinique Exemple']);

    $organisation = Team::where('name', 'Clinique Exemple')->firstOrFail();

    $response->assertRedirect(route('organisation.attente', ['current_team' => $organisation->slug]));
});

test('le titulaire voit les 5 questions', function () {
    [$organisation, $titulaire] = organisationNeuve();

    $this->actingAs($titulaire)
        ->get(route('onboarding.questions', ['current_team' => $organisation->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('onboarding/questions')
            ->where('team.slug', $organisation->slug)
            ->has('options.secteurs', count(config('onboarding.secteurs')))
            ->has('options.dpo', 3)
            ->where('deductions', []));
});

test("l'aperçu des déductions suit les réponses en cours", function () {
    [$organisation, $titulaire] = organisationNeuve();

    $this->actingAs($titulaire)
        ->get(route('onboarding.questions', ['current_team' => $organisation->slug, ...reponsesClinique()]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('deductions', fn ($deductions) => collect($deductions)->pluck('texte')->contains(
                fn ($texte) => str_contains($texte, 'art. 407'),
            )));
});

test('les réponses sont enregistrées, puis on passe aux traitements', function () {
    [$organisation, $titulaire] = organisationNeuve();

    $this->actingAs($titulaire)
        ->post(route('onboarding.questions.enregistrer', ['current_team' => $organisation->slug]), reponsesClinique())
        ->assertRedirect(route('onboarding.traitements', ['current_team' => $organisation->slug]));

    $organisation->refresh();

    expect($organisation->secteur)->toBe('sante')
        ->and($organisation->dpo_designe)->toBe('non')
        ->and($organisation->aReponduAuxQuestions())->toBeTrue()
        ->and($organisation->onboardingTermine())->toBeFalse();
});

test('une réponse manquante ou inventée est refusée', function () {
    [$organisation, $titulaire] = organisationNeuve();

    $this->actingAs($titulaire)
        ->post(route('onboarding.questions.enregistrer', ['current_team' => $organisation->slug]), [
            ...reponsesClinique(),
            'secteur' => 'casino',
            'dpo' => null,
        ])
        ->assertSessionHasErrors(['secteur', 'dpo']);

    expect($organisation->fresh()->secteur)->toBeNull();
});

test("l'étape 2 propose les traitements du secteur, puis les traitements communs", function () {
    [$organisation, $titulaire] = organisationNeuve();
    $organisation->update(['secteur' => 'sante', 'taille' => '11-50', 'statut' => 'prive', 'implantation' => 'benin', 'dpo_designe' => 'non']);

    $this->actingAs($titulaire)
        ->get(route('onboarding.traitements', ['current_team' => $organisation->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('onboarding/traitements')
            ->where('traitements.0.slug', 'dossier-patient')
            ->where('traitements.0.formalite', 'autorisation')
            ->has('traitements', count(Onboarding::traitementsProposes('sante')))
            ->where('resume.0.reponse', 'Santé'));
});

test("sans les réponses, l'étape 2 renvoie aux questions", function () {
    [$organisation, $titulaire] = organisationNeuve();

    $this->actingAs($titulaire)
        ->get(route('onboarding.traitements', ['current_team' => $organisation->slug]))
        ->assertRedirect(route('onboarding.questions', ['current_team' => $organisation->slug]));
});

test("les traitements cochés sont enregistrés et l'onboarding est terminé", function () {
    [$organisation, $titulaire] = organisationNeuve();
    $organisation->update(['secteur' => 'sante', 'taille' => '11-50', 'statut' => 'prive', 'implantation' => 'benin', 'dpo_designe' => 'non']);

    $this->actingAs($titulaire)
        ->post(route('onboarding.traitements.enregistrer', ['current_team' => $organisation->slug]), [
            'traitements' => ['dossier-patient', 'personnel-paie'],
        ])
            ->assertRedirect(route('registre.index', ['current_team' => $organisation->slug]));


    $organisation->refresh();

    expect($organisation->traitements_types)->toBe(['dossier-patient', 'personnel-paie'])
        ->and($organisation->onboardingTermine())->toBeTrue();
    
    // Une fiche préremplie dans le registre pour chaque traitement coché
    expect($organisation->traitements()->count())->toBe(2);
});

test("un traitement d'un autre secteur est refusé", function () {
    [$organisation, $titulaire] = organisationNeuve();
    $organisation->update(['secteur' => 'commerce', 'taille' => '1-10', 'statut' => 'prive', 'implantation' => 'benin', 'dpo_designe' => 'non']);

    $this->actingAs($titulaire)
        ->post(route('onboarding.traitements.enregistrer', ['current_team' => $organisation->slug]), [
            'traitements' => ['dossier-patient'],
        ])
        ->assertSessionHasErrors('traitements.0');

    expect($organisation->fresh()->onboardingTermine())->toBeFalse();
});

test("changer de secteur efface les traitements cochés pour l'ancien", function () {
    [$organisation, $titulaire] = organisationNeuve();
    $organisation->update([...collect(reponsesClinique())->except('dpo')->all(), 'dpo_designe' => 'non', 'traitements_types' => ['dossier-patient']]);

    $this->actingAs($titulaire)
        ->post(route('onboarding.questions.enregistrer', ['current_team' => $organisation->slug]), [
            ...reponsesClinique(),
            'secteur' => 'commerce',
        ]);

    expect($organisation->fresh()->traitements_types)->toBeNull();
});

test("un simple membre ne peut pas répondre à l'onboarding", function () {
    [$organisation, , $membre] = organisationNeuve();

    $this->actingAs($membre)
        ->get(route('onboarding.questions', ['current_team' => $organisation->slug]))
        ->assertForbidden();

    $this->actingAs($membre)
        ->post(route('onboarding.questions.enregistrer', ['current_team' => $organisation->slug]), reponsesClinique())
        ->assertForbidden();
});

test("une personne extérieure n'a pas accès à l'onboarding", function () {
    [$organisation] = organisationNeuve();

    $this->actingAs(User::factory()->create())
        ->get(route('onboarding.questions', ['current_team' => $organisation->slug]))
        ->assertForbidden();
});

test("l'espace personnel n'a pas d'onboarding", function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('onboarding.questions', ['current_team' => $user->personalTeam()->slug]))
        ->assertNotFound();
});

test('les déductions : organisme public, DPO désigné, grande taille', function () {
    $textes = fn (array $reponses) => collect(Onboarding::deductions($reponses))->pluck('texte')->implode(' | ');

    expect($textes(['secteur' => 'public', 'statut' => 'public', 'dpo' => 'oui']))
        ->toContain('art. 411')
        ->toContain('ne dispense pas');

    expect($textes(['secteur' => 'commerce', 'statut' => 'prive', 'taille' => '250+', 'dpo' => 'non']))
        ->toContain('art. 405')
        ->toContain('art. 430');

    expect($textes(['secteur' => 'commerce', 'statut' => 'prive', 'taille' => '1-10', 'dpo' => 'non']))
        ->toContain("n'est pas obligatoire");
});

test("le DPO peut présenter l'organisation, même s'il n'est que membre du compte", function () {
    [$organisation] = organisationNeuve();
    $dpo = User::factory()->create();
    $organisation->members()->attach($dpo, ['role' => TeamRole::Member->value, 'role_conformite' => 'dpo']);

    $this->actingAs($dpo)
        ->get(route('onboarding.questions', ['current_team' => $organisation->slug]))
        ->assertOk();

    $this->actingAs($dpo)
        ->post(route('onboarding.questions.enregistrer', ['current_team' => $organisation->slug]), reponsesClinique())
        ->assertRedirect(route('onboarding.traitements', ['current_team' => $organisation->slug]));

    expect($organisation->fresh()->secteur)->toBe('sante');
});

test("un administrateur de compte sans rôle de conformité ne présente pas l'organisation", function () {
    [$organisation] = organisationNeuve();
    $admin = User::factory()->create();
    $organisation->members()->attach($admin, ['role' => TeamRole::Admin->value, 'role_conformite' => null]);

    $this->actingAs($admin)
        ->get(route('onboarding.questions', ['current_team' => $organisation->slug]))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('teams.edit', ['team' => $organisation->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('team.peutPresenter', false));
});