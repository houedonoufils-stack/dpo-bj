<?php

use App\Enums\FonctionMembre;
use App\Enums\PermissionConformite;
use App\Enums\RoleConformite;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/** Une organisation avec son titulaire (responsable du traitement) et un membre lecteur. */
function organisationAvecMembres(): array
{
    $titulaire = User::factory()->create();
    $membre = User::factory()->create();
    $organisation = Team::factory()->create(['name' => 'Clinique Exemple']);

    $organisation->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);
    $organisation->members()->attach($membre, ['role' => TeamRole::Member->value, 'role_conformite' => 'lecteur']);

    return [$organisation, $titulaire, $membre];
}

test("une nouvelle organisation attend la vérification, sans essai ; son créateur en est responsable du traitement", function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('teams.store'), ['name' => 'Clinique Exemple'])
        ->assertRedirect();

    $organisation = Team::where('name', 'Clinique Exemple')->firstOrFail();

    expect($organisation->validation)->toBe(\App\Enums\StatutValidation::EnAttente)
        ->and($organisation->estEnEssai())->toBeFalse()
        ->and($organisation->essai_jusqu_au)->toBeNull()
        ->and($user->teamRole($organisation))->toBe(TeamRole::Owner)
        ->and($user->roleConformite($organisation))->toBe(RoleConformite::Responsable);
});

test("l'espace personnel n'a ni essai ni rôle de conformité", function () {
    $user = User::factory()->create();
    $espace = $user->personalTeam();

    expect($espace->essai_jusqu_au)->toBeNull()
        ->and($user->roleConformite($espace))->toBeNull();
});

test('les 5 rôles du cahier des charges existent, avec leurs droits', function () {
    expect(RoleConformite::Responsable->aPermission(PermissionConformite::ValiderDossiers))->toBeTrue()
        ->and(RoleConformite::Dpo->aPermission(PermissionConformite::GererConformite))->toBeTrue()
        ->and(RoleConformite::Dpo->aPermission(PermissionConformite::ValiderDossiers))->toBeFalse()
        ->and(RoleConformite::Referent->aPermission(PermissionConformite::RenseignerFiches))->toBeTrue()
        ->and(RoleConformite::Referent->aPermission(PermissionConformite::GererConformite))->toBeFalse()
        ->and(RoleConformite::Lecteur->permissions())->toBe([PermissionConformite::Consulter])
        ->and(TeamRole::Admin->label())->toBe('Administrateur de compte');
});

test('le titulaire change le rôle de conformité et la fonction d\'un membre', function () {
    [$organisation, $titulaire, $membre] = organisationAvecMembres();

    $this->actingAs($titulaire)
        ->patch(route('teams.members.update', [$organisation, $membre]), [
            'role_conformite' => 'referent',
            'fonction' => 'juridique',
        ])
        ->assertRedirect(route('teams.edit', $organisation));

    expect($membre->roleConformite($organisation))->toBe(RoleConformite::Referent)
        ->and($membre->aPermissionConformite($organisation, PermissionConformite::RenseignerFiches))->toBeTrue()
        ->and($membre->teamRole($organisation))->toBe(TeamRole::Member);
});

test('un membre ne peut avoir qu\'un rôle de conformité : il ne peut pas être responsable et DPO à la fois', function () {
    [$organisation, $titulaire, $membre] = organisationAvecMembres();

    $this->actingAs($titulaire)->patch(route('teams.members.update', [$organisation, $membre]), ['role_conformite' => 'responsable']);
    $this->actingAs($titulaire)->patch(route('teams.members.update', [$organisation, $membre]), ['role_conformite' => 'dpo']);

    $roles = $organisation->memberships()->where('user_id', $membre->id)->pluck('role_conformite');

    expect($roles)->toHaveCount(1)
        ->and($membre->roleConformite($organisation))->toBe(RoleConformite::Dpo)
        ->and($membre->aPermissionConformite($organisation, PermissionConformite::ValiderDossiers))->toBeFalse();
});

test('un DPO qui est aussi à la direction générale déclenche une alerte de cumul à risque', function () {
    [$organisation, $titulaire, $membre] = organisationAvecMembres();

    $this->actingAs($titulaire)
        ->patch(route('teams.members.update', [$organisation, $membre]), [
            'role_conformite' => 'dpo',
            'fonction' => 'direction_generale',
        ])
        ->assertRedirect(route('teams.edit', $organisation));

    expect(FonctionMembre::alerte(RoleConformite::Dpo, FonctionMembre::DirectionGenerale))->toContain('art. 431')
        ->and(FonctionMembre::alerte(RoleConformite::Dpo, FonctionMembre::Juridique))->toBeNull()
        ->and(FonctionMembre::alerte(RoleConformite::Referent, FonctionMembre::DirectionGenerale))->toBeNull();

    $this->actingAs($titulaire)
        ->get(route('teams.edit', $organisation))
        ->assertInertia(fn ($page) => $page
            ->component('teams/edit')
            ->where('members', fn ($members) => collect($members)->contains(
                fn ($m) => $m['role_conformite'] === 'dpo' && str_contains((string) $m['alerte'], 'Cumul à risque')
            )));
});

test("un rôle de conformité inventé est refusé", function () {
    [$organisation, $titulaire, $membre] = organisationAvecMembres();

    $this->actingAs($titulaire)
        ->patch(route('teams.members.update', [$organisation, $membre]), ['role_conformite' => 'super-admin'])
        ->assertSessionHasErrors('role_conformite');
});

test("un simple membre ne peut pas changer les rôles, même pas le sien", function () {
    [$organisation, , $membre] = organisationAvecMembres();

    $this->actingAs($membre)
        ->patch(route('teams.members.update', [$organisation, $membre]), ['role_conformite' => 'dpo'])
        ->assertForbidden();

    expect($membre->roleConformite($organisation))->toBe(RoleConformite::Lecteur);
});

test("l'accès du titulaire du compte ne peut pas être changé", function () {
    [$organisation, $titulaire] = organisationAvecMembres();

    $this->actingAs($titulaire)
        ->patch(route('teams.members.update', [$organisation, $titulaire]), ['role' => TeamRole::Member->value])
        ->assertForbidden();

    expect($titulaire->teamRole($organisation))->toBe(TeamRole::Owner);
});

test("l'invité d'une organisation reçoit le rôle de conformité choisi, lecteur par défaut", function () {
    Notification::fake();
    [$organisation, $titulaire] = organisationAvecMembres();

    $this->actingAs($titulaire)->post(route('teams.invitations.store', $organisation), [
        'email' => 'dpo@exemple.bj',
        'role' => TeamRole::Member->value,
        'role_conformite' => 'dpo',
    ]);

    $this->actingAs($titulaire)->post(route('teams.invitations.store', $organisation), [
        'email' => 'lecteur@exemple.bj',
        'role' => TeamRole::Member->value,
    ]);

    expect(TeamInvitation::where('email', 'dpo@exemple.bj')->first()->role_conformite)->toBe(RoleConformite::Dpo)
        ->and(TeamInvitation::where('email', 'lecteur@exemple.bj')->first()->role_conformite)->toBe(RoleConformite::Lecteur);
});

test("en acceptant l'invitation, le membre reçoit son rôle de conformité", function () {
    [$organisation, $titulaire] = organisationAvecMembres();
    $invite = User::factory()->create(['email' => 'dpo@exemple.bj']);

    $invitation = $organisation->invitations()->create([
        'email' => 'dpo@exemple.bj',
        'role' => TeamRole::Member,
        'role_conformite' => RoleConformite::Dpo,
        'invited_by' => $titulaire->id,
        'expires_at' => now()->addDays(3),
    ]);

    $this->actingAs($invite)->post(route('invitations.accept', $invitation));

    expect($invite->roleConformite($organisation))->toBe(RoleConformite::Dpo);
});

test("un membre d'une organisation ne peut jamais ouvrir celle d'une autre", function () {
    [$organisationA, $titulaireA] = organisationAvecMembres();
    $organisationB = Team::factory()->create(['name' => 'Banque Exemple']);
    $organisationB->members()->attach(User::factory()->create(), ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);

    $this->actingAs($titulaireA)->get(route('teams.edit', $organisationB))->assertForbidden();
    $this->actingAs($titulaireA)->get('/'.$organisationB->slug.'/dashboard')->assertForbidden();
    $this->actingAs($titulaireA)
        ->post(route('teams.invitations.store', $organisationB), ['email' => 'pirate@exemple.bj', 'role' => 'member'])
        ->assertForbidden();

    expect($titulaireA->roleConformite($organisationB))->toBeNull()
        ->and($titulaireA->aPermissionConformite($organisationB, PermissionConformite::Consulter))->toBeFalse();
});
