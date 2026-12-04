<?php

use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/** Une organisation en essai (limite 3) avec son titulaire. */
function organisationLimitee(): array
{
    $organisation = Team::factory()->create(['essai_jusqu_au' => now()->addDays(15)]);
    $titulaire = User::factory()->create();
    $organisation->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);

    return [$organisation, $titulaire];
}

/** Ajoute un membre avec un rôle de conformité. */
function ajouterMembre(Team $organisation, string $role): User
{
    $membre = User::factory()->create();
    $organisation->members()->attach($membre, ['role' => TeamRole::Member->value, 'role_conformite' => $role]);

    return $membre;
}

function inviter(Team $organisation, User $par, string $email, string $role)
{
    return test()->actingAs($par)->post(route('teams.invitations.store', ['team' => $organisation->slug]), [
        'email' => $email,
        'role' => TeamRole::Member->value,
        'role_conformite' => $role,
    ]);
}

test("pendant l'essai, 3 utilisateurs au plus : titulaire, membres et invitations comptés, pas le DPO", function () {
    [$organisation, $titulaire] = organisationLimitee();
    ajouterMembre($organisation, 'lecteur');
    ajouterMembre($organisation, 'dpo');
    TeamInvitation::factory()->create(['team_id' => $organisation->id, 'invited_by' => $titulaire->id, 'role_conformite' => 'referent']);

    expect($organisation->maxUtilisateurs())->toBe(3)
        ->and($organisation->utilisateursComptes())->toBe(3)
        ->and($organisation->peutAjouterUtilisateur())->toBeFalse();
});

test("la limite suit l'offre payée : Basic 1, Pro 10", function () {
    [$organisation] = organisationLimitee();

    $abonnement = $organisation->abonnements()->create([
        'offre' => 'basic', 'prix_ht' => 50000, 'tva' => 9000, 'prix_ttc' => 59000,
        'statut' => StatutAbonnement::Actif, 'debut_le' => today(), 'fin_le' => today()->addYear(),
    ]);
    expect($organisation->maxUtilisateurs())->toBe(1);

    $abonnement->update(['offre' => 'pro']);
    expect($organisation->maxUtilisateurs())->toBe(10);
});

test("à la limite, une invitation de plus est refusée avec un message", function () {
    Notification::fake();
    [$organisation, $titulaire] = organisationLimitee();
    ajouterMembre($organisation, 'lecteur');
    ajouterMembre($organisation, 'referent');

    inviter($organisation, $titulaire, 'en-trop@example.com', 'lecteur')
        ->assertSessionHasErrors(['email' => $organisation->messageLimiteUtilisateurs()]);

    expect(TeamInvitation::where('email', 'en-trop@example.com')->exists())->toBeFalse();
    Notification::assertNothingSent();
});

test("à la limite, on peut toujours inviter un DPO", function () {
    Notification::fake();
    [$organisation, $titulaire] = organisationLimitee();
    ajouterMembre($organisation, 'lecteur');
    ajouterMembre($organisation, 'referent');

    inviter($organisation, $titulaire, 'dpo@example.com', 'dpo')->assertSessionHasNoErrors();

    expect(TeamInvitation::where('email', 'dpo@example.com')->exists())->toBeTrue();
});

test("en dessous de la limite, l'invitation passe", function () {
    Notification::fake();
    [$organisation, $titulaire] = organisationLimitee();

    inviter($organisation, $titulaire, 'bienvenu@example.com', 'lecteur')->assertSessionHasNoErrors();

    expect(TeamInvitation::where('email', 'bienvenu@example.com')->exists())->toBeTrue();
});

test("à la limite, un DPO ne peut pas devenir référent (sinon il entrerait dans le compte)", function () {
    [$organisation, $titulaire] = organisationLimitee();
    ajouterMembre($organisation, 'lecteur');
    ajouterMembre($organisation, 'referent');
    $dpo = ajouterMembre($organisation, 'dpo');

    $this->actingAs($titulaire)
        ->patch(route('teams.members.update', ['team' => $organisation->slug, 'user' => $dpo->id]), ['role_conformite' => 'referent'])
        ->assertRedirect();

    expect($dpo->roleConformite($organisation)?->value)->toBe('dpo');
});

test("un membre compté peut toujours devenir DPO (cela libère une place)", function () {
    [$organisation, $titulaire] = organisationLimitee();
    $lecteur = ajouterMembre($organisation, 'lecteur');
    ajouterMembre($organisation, 'referent');

    $this->actingAs($titulaire)
        ->patch(route('teams.members.update', ['team' => $organisation->slug, 'user' => $lecteur->id]), ['role_conformite' => 'dpo']);

    expect($lecteur->roleConformite($organisation)?->value)->toBe('dpo')
        ->and($organisation->peutAjouterUtilisateur())->toBeTrue();
});

test('la page de l\'organisation affiche le compteur', function () {
    [$organisation, $titulaire] = organisationLimitee();
    ajouterMembre($organisation, 'lecteur');
    ajouterMembre($organisation, 'dpo');

    $this->actingAs($titulaire)
        ->get(route('teams.edit', ['team' => $organisation->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('team.utilisateurs.comptes', 2)
            ->where('team.utilisateurs.max', 3));
});