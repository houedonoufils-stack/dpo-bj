<?php

use App\Enums\EtapeFiche;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Crée une organisation (pas un espace personnel) avec un titulaire responsable.
 */
function tdbOrganisation(): array
{
    $titulaire = User::factory()->create();
    $organisation = Team::factory()->create(['name' => 'Clinique Test']);
    $organisation->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);

    return [$organisation, $titulaire];
}

/**
 * Ajoute un membre avec un rôle de conformité.
 */
function tdbMembre(Team $organisation, string $roleConformite): User
{
    $membre = User::factory()->create();
    $organisation->members()->attach($membre, ['role' => TeamRole::Member->value, 'role_conformite' => $roleConformite]);

    return $membre;
}

/**
 * Crée une fiche du registre à une étape donnée.
 */
function tdbFiche(Team $organisation, EtapeFiche $etape, ?User $referent = null): Traitement
{
    return Traitement::forceCreate([
        'team_id' => $organisation->id,
        'nom' => 'Fiche '.$etape->value,
        'etape' => $etape->value,
        'confie_a' => $referent?->id,
    ]);
}

/**
 * Vrai si une carte « Mes actions » pointe vers un lien qui contient $morceau.
 */
function tdbAction($actions, string $morceau): bool
{
    return collect($actions)->contains(fn ($action) => str_contains($action['lien'], $morceau));
}

test("l'espace personnel affiche toujours le tableau de bord de la formation", function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->missing('organisation'));
});

test('une organisation affiche son propre tableau de bord', function () {
    [$organisation, $titulaire] = tdbOrganisation();

    $this->actingAs($titulaire)
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/tableau-de-bord')
            ->where('organisation.nom', 'Clinique Test')
            ->where('organisation.slug', $organisation->slug)
            ->has('organisation.actions')
            ->has('pendingInvitations'));
});

test('le titulaire voit le bloc compte et les fiches à valider', function () {
    [$organisation, $titulaire] = tdbOrganisation();
    tdbFiche($organisation, EtapeFiche::AValider);

    $this->actingAs($titulaire)
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/tableau-de-bord')
            ->has('organisation.compte')
            ->where('organisation.registre.total', 1)
            ->where('organisation.actions', fn ($actions) => tdbAction($actions, 'filtre=a_valider')));
});

test('le DPO voit les fiches à vérifier mais pas le bloc compte', function () {
    [$organisation] = tdbOrganisation();
    $dpo = tdbMembre($organisation, 'dpo');
    tdbFiche($organisation, EtapeFiche::AVerifier);

    $this->actingAs($dpo)
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/tableau-de-bord')
            ->where('organisation.compte', null)
            ->where('organisation.actions', fn ($actions) => tdbAction($actions, 'filtre=a_verifier')
                && ! tdbAction($actions, 'filtre=a_valider')));
});

test('le référent voit seulement les fiches qui lui sont confiées', function () {
    [$organisation] = tdbOrganisation();
    $referent = tdbMembre($organisation, 'referent');
    tdbFiche($organisation, EtapeFiche::Brouillon, $referent);

    $this->actingAs($referent)
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/tableau-de-bord')
            ->where('organisation.compte', null)
            ->where('organisation.actions', fn ($actions) => tdbAction($actions, 'filtre=mes_fiches')
                && ! tdbAction($actions, 'filtre=a_valider')
                && ! tdbAction($actions, 'filtre=a_verifier')));
});

test("le lecteur consulte le registre mais n'a aucune action", function () {
    [$organisation] = tdbOrganisation();
    $lecteur = tdbMembre($organisation, 'lecteur');
    tdbFiche($organisation, EtapeFiche::AValider);

    $this->actingAs($lecteur)
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/tableau-de-bord')
            ->where('organisation.compte', null)
            ->where('organisation.registre.total', 1)
            ->has('organisation.actions', 0));
});

test("on ne peut pas ouvrir le tableau de bord d'une organisation dont on n'est pas membre", function () {
    [$organisation] = tdbOrganisation();
    $intrus = User::factory()->create();

    $this->actingAs($intrus)
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertForbidden();
});