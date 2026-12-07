<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\EspaceOrganisation;
use Inertia\Testing\AssertableInertia as Assert;

/** Une organisation avec une personne par rôle. */
function organisationAvecRoles(): array
{
    $organisation = Team::factory()->create(['name' => 'Clinique Exemple']);

    $personnes = [
        'titulaire' => [TeamRole::Owner, 'responsable'],
        'comptable' => [TeamRole::Admin, 'lecteur'],
        'dpo' => [TeamRole::Member, 'dpo'],
        'referent' => [TeamRole::Member, 'referent'],
        'lecteur' => [TeamRole::Member, 'lecteur'],
    ];

    $comptes = [];

    foreach ($personnes as $nom => [$acces, $role]) {
        $comptes[$nom] = User::factory()->create();
        $organisation->members()->attach($comptes[$nom], ['role' => $acces->value, 'role_conformite' => $role]);
    }

    return [$organisation, $comptes];
}

/** Les clés des liens du menu, dans l'ordre. */
function clesDuMenu(User $user, Team $team): array
{
    return collect(EspaceOrganisation::menu($user, $team))->pluck('cle')->all();
}

test('chaque rôle voit seulement les liens de ses actions', function () {
    [$organisation, $comptes] = organisationAvecRoles();

    
    
    expect(clesDuMenu($comptes['titulaire'], $organisation))
        ->toBe(['organisation', 'fiche', 'registre', 'taches', 'valider', 'formalites', 'abonnement']);

    expect(clesDuMenu($comptes['comptable'], $organisation))
        ->toBe(['organisation', 'registre', 'taches', 'abonnement']);

    expect(clesDuMenu($comptes['dpo'], $organisation))
        ->toBe(['organisation', 'fiche', 'registre', 'taches', 'formalites']);

    expect(clesDuMenu($comptes['referent'], $organisation))
        ->toBe(['organisation', 'registre', 'taches', 'remplir']);

    expect(clesDuMenu($comptes['lecteur'], $organisation))
        ->toBe(['organisation', 'registre', 'taches']);
});

test("les pages du menu ont toutes leur lien, aucune n'est « bientôt »", function () {
    [$organisation, $comptes] = organisationAvecRoles();

    $titulaire = collect(EspaceOrganisation::menu($comptes['titulaire'], $organisation))->keyBy('cle');
    $dpo = collect(EspaceOrganisation::menu($comptes['dpo'], $organisation))->keyBy('cle');

    expect($titulaire['registre']['lien'])->toBe("/{$organisation->slug}/registre")
        ->and($titulaire['taches']['lien'])->toBe("/{$organisation->slug}/taches")
        ->and($titulaire['taches']['bientot'])->toBeFalse()
        ->and($titulaire['valider']['lien'])->toBe("/{$organisation->slug}/registre?filtre=a_valider")
        ->and($titulaire['abonnement']['bientot'])->toBeFalse()
        ->and($titulaire['fiche']['lien'])->toBe("/{$organisation->slug}/demarrage")
        ->and($titulaire['formalites']['lien'])->toBe("/{$organisation->slug}/formalites")
        ->and($dpo['formalites']['lien'])->toBe("/{$organisation->slug}/formalites")
        ->and($dpo['formalites']['bientot'])->toBeFalse();
});

test("l'espace personnel n'a pas de liens de conformité", function () {
    $user = User::factory()->create();

    expect(EspaceOrganisation::menu($user, $user->personalTeam()))->toBe([]);
});

test("le menu arrive sur chaque page, pour l'organisation choisie", function () {
    [$organisation, $comptes] = organisationAvecRoles();
    $referent = $comptes['referent'];
    $referent->switchTeam($organisation);

    $this->actingAs($referent)
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('menuOrganisation', 4)
            ->where('menuOrganisation.2.cle', 'taches')
            ->where('menuOrganisation.3.cle', 'remplir')
            ->where('peutCreerOrganisation', false));
});

test("une personne invitée dans une organisation ne peut pas en créer", function () {
    [, $comptes] = organisationAvecRoles();
    $nombreAvant = Team::count();

    $this->actingAs($comptes['referent'])
        ->post(route('teams.store'), ['name' => 'Mon association'])
        ->assertForbidden();

    expect(Team::count())->toBe($nombreAvant)
        ->and($comptes['referent']->peutCreerOrganisation())->toBeFalse();
});

test("un nouveau compte et un titulaire peuvent créer une organisation", function () {
    [, $comptes] = organisationAvecRoles();

    expect(User::factory()->create()->peutCreerOrganisation())->toBeTrue()
        ->and($comptes['titulaire']->peutCreerOrganisation())->toBeTrue();
});

test("un titulaire invité ailleurs garde le droit de créer", function () {
    [$organisation] = organisationAvecRoles();
    $client = User::factory()->create();

    $sienne = Team::factory()->create();
    $sienne->members()->attach($client, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);
    $organisation->members()->attach($client, ['role' => TeamRole::Member->value, 'role_conformite' => 'lecteur']);

    expect($client->peutCreerOrganisation())->toBeTrue();
});