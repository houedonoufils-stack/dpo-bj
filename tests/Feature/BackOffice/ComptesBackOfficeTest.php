<?php

use App\Filament\Resources\Comptes\Pages\ListComptes;
use App\Filament\Resources\Comptes\Pages\ViewCompte;
use App\Filament\Resources\Comptes\Widgets\StatsComptes;
use App\Models\Team;
use App\Models\User;
use App\Notifications\InvitationAdministrateur;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Illuminate\Support\Facades\Auth;

// ---------- Aides (préfixe cp) ----------

function cpCompte(?string $role = null): User
{
    $user = User::factory()->create();
    $user->forceFill(['role_plateforme' => $role, 'admin_principal' => $role === 'admin'])->save();

    return $user->fresh();
}

function cpAvecOrganisation(User $user): User
{
    $team = Team::factory()->create(['name' => 'Clinique Exemple']);
    $team->forceFill(['is_personal' => false])->save();
    $team->members()->attach($user, ['role' => 'owner']);

    return $user;
}

// ---------- Qui peut voir ----------

test("l'admin voit tous les comptes ; un client ou un formateur, jamais", function () {
    $client = cpCompte();

    $this->actingAs(cpCompte('admin'))->get('/admin/comptes')->assertOk()->assertSee($client->email);

    $this->actingAs(cpCompte())->get('/admin/comptes')->assertForbidden();
    $this->actingAs(cpCompte('formateur'))->get('/admin/comptes')->assertForbidden();
});

test("pas de page pour créer ou modifier un compte", function () {
    $client = cpCompte();
    $admin = cpCompte('admin');

    $this->actingAs($admin)->get('/admin/comptes/create')->assertNotFound();
    $this->actingAs($admin)->get("/admin/comptes/{$client->id}/edit")->assertNotFound();
});

test("la fiche montre les organisations du compte", function () {
    $client = cpAvecOrganisation(cpCompte());

    $this->actingAs(cpCompte('admin'))
        ->get("/admin/comptes/{$client->id}")
        ->assertOk()
        ->assertSee('Clinique Exemple');
});

// ---------- Désactiver / réactiver ----------

test("désactiver garde le motif et l'admin ; le compte ne se connecte plus à Sitael", function () {
    $client = cpCompte();
    $admin = cpCompte('admin');

    $this->actingAs($admin);
    Livewire::test(ViewCompte::class, ['record' => $client->getKey()])
        ->callAction('desactiver', data: ['motif' => 'Demande du titulaire'])
        ->assertHasNoActionErrors();

    $client->refresh();
    expect($client->estDesactive())->toBeTrue()
        ->and($client->desactive_motif)->toBe('Demande du titulaire')
        ->and($client->desactive_par)->toBe($admin->id);

    Auth::forgetGuards(); // on repart en visiteur non connecté

    $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('le motif est obligatoire pour désactiver', function () {
    $client = cpCompte();

    $this->actingAs(cpCompte('admin'));
    Livewire::test(ViewCompte::class, ['record' => $client->getKey()])
        ->callAction('desactiver', data: ['motif' => ''])
        ->assertHasActionErrors(['motif']);

    expect($client->fresh()->estDesactive())->toBeFalse();
});

test('un compte désactivé encore connecté est déconnecté à la page suivante', function () {
    $client = cpCompte();
    $client->desactiver(cpCompte('admin'), 'Test');

    $this->actingAs($client)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test("un administrateur désactivé n'entre plus dans le back-office", function () {
    $admin = cpCompte('admin');
    $admin->desactiver(cpCompte('admin'), 'Test');

    $this->actingAs($admin->fresh())->get('/admin')->assertForbidden();
});

test('réactiver rend la connexion possible', function () {
    $client = cpCompte();
    $client->desactiver(cpCompte('admin'), 'Test');

    $this->actingAs(cpCompte('admin'));
    Livewire::test(ViewCompte::class, ['record' => $client->getKey()])
        ->callAction('reactiver');

    expect($client->fresh()->estDesactive())->toBeFalse();
});

// ---------- Les protections ----------

test("on ne peut ni désactiver ni supprimer son propre compte", function () {
    $admin = cpCompte('admin');
    cpCompte('admin'); // un autre admin existe

    $this->actingAs($admin);
    Livewire::test(ViewCompte::class, ['record' => $admin->getKey()])
        ->assertActionDisabled('desactiver')
        ->assertActionDisabled('supprimer');
});

test("l'administrateur principal est protégé, et un co-admin sans l'accès ne peut rien faire", function () {
    $principal = cpCompte('admin');

    $coAdmin = cpCompte('admin');
    $coAdmin->forceFill(['admin_principal' => false, 'acces_admin' => ['comptes_voir', 'comptes_gerer']])->save();

    $this->actingAs($coAdmin->fresh());
    expect(ViewCompte::raisonProtege($principal))->toBe("C'est l'administrateur principal : il doit d'abord transmettre ce rôle.")
        ->and(ViewCompte::raisonProtege(cpCompte()))->toBeNull();

    $sansAcces = cpCompte('admin');
    $sansAcces->forceFill(['admin_principal' => false, 'acces_admin' => ['comptes_voir']])->save();

    $this->actingAs($sansAcces->fresh());
    expect(ViewCompte::raisonProtege(cpCompte()))->toContain("Vous n'avez pas l'accès");
});

// ---------- Supprimer ----------

test('un compte vide se supprime, en retapant son e-mail', function () {
    $client = cpCompte();

    $this->actingAs(cpCompte('admin'));
    Livewire::test(ViewCompte::class, ['record' => $client->getKey()])
        ->callAction('supprimer', data: ['confirmation' => $client->email])
        ->assertHasNoActionErrors();

    expect(User::find($client->id))->toBeNull();
});

test('une mauvaise adresse de confirmation ne supprime rien', function () {
    $client = cpCompte();

    $this->actingAs(cpCompte('admin'));
    Livewire::test(ViewCompte::class, ['record' => $client->getKey()])
        ->callAction('supprimer', data: ['confirmation' => 'autre@exemple.test'])
        ->assertHasActionErrors(['confirmation']);

    expect(User::find($client->id))->not->toBeNull();
});

test("un compte qui fait partie d'une organisation ne se supprime pas", function () {
    $client = cpAvecOrganisation(cpCompte());

    expect($client->raisonNonSupprimable())->not->toBeNull();

    $this->actingAs(cpCompte('admin'));
    Livewire::test(ViewCompte::class, ['record' => $client->getKey()])
        ->assertActionDisabled('supprimer');
});

test("un compte de l'équipe dpo.bj ne se supprime pas", function () {
    expect(cpCompte('formateur')->raisonNonSupprimable())->not->toBeNull()
        ->and(cpCompte('admin')->raisonNonSupprimable())->not->toBeNull();
});

// ---------- Ajouter un administrateur ----------

test("ajouter un administrateur envoie un lien pour choisir son mot de passe", function () {
    Notification::fake();
    $this->actingAs(cpCompte('admin'));

    Livewire::test(ListComptes::class)
        ->callAction('ajouter_admin', data: ['name' => 'Admin Exemple', 'email' => 'nouvel.admin@exemple.test'])
        ->assertHasNoActionErrors();

    $nouveau = User::where('email', 'nouvel.admin@exemple.test')->firstOrFail();

    expect($nouveau->role_plateforme)->toBe('admin')
        ->and($nouveau->hasVerifiedEmail())->toBeTrue();

    Notification::assertSentTo($nouveau, InvitationAdministrateur::class);
});

test("une adresse déjà utilisée ou en majuscules est refusée", function () {
    $existant = cpCompte();
    $this->actingAs(cpCompte('admin'));

    Livewire::test(ListComptes::class)
        ->callAction('ajouter_admin', data: ['name' => 'X', 'email' => $existant->email])
        ->assertHasActionErrors(['email']);

    Livewire::test(ListComptes::class)
        ->callAction('ajouter_admin', data: ['name' => 'X', 'email' => 'Majuscules@exemple.test'])
        ->assertHasActionErrors(['email']);
});

// ---------- Dernière connexion et chiffres ----------

test('la connexion note la date de dernière connexion', function () {
    $client = cpCompte();

    $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password']);

    expect($client->fresh()->derniere_connexion_le)->not->toBeNull();
});

test('les chiffres comptent les comptes désactivés', function () {
    cpCompte()->desactiver(cpCompte('admin'), 'Test');

    $this->actingAs(cpCompte('admin'));

    Livewire::test(StatsComptes::class)
        ->assertSee('Comptes désactivés')
        ->assertSee('Ne peuvent plus se connecter');
});