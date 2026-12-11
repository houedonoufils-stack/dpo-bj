<?php

use App\Filament\Resources\Formateurs\Pages\CreateFormateur;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// ---------- Aides (préfixe sc) ----------

function scCompte(?string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role_plateforme' => $role, 'admin_principal' => $role === 'admin'])->save();

    return $user;
}

// ---------- La connexion de Sitael ----------

test("l'admin ne peut pas se connecter à Sitael, même avec le bon mot de passe", function () {
    $admin = scCompte('admin');

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('un formateur ne peut pas se connecter à Sitael', function () {
    $formateur = scCompte('formateur');

    $this->post(route('login.store'), ['email' => $formateur->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('un client se connecte toujours à Sitael', function () {
    $client = scCompte(null);

    $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password']);

    $this->assertAuthenticatedAs($client);
});

test('un mauvais mot de passe ne dit pas que le compte est du back-office', function () {
    $admin = scCompte('admin');

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'faux'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->not->toContain('back-office');
});

// ---------- Les pages de Sitael ----------

test("l'admin connecté au back-office qui ouvre Sitael est renvoyé vers /admin", function () {
    $admin = scCompte('admin');

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect('/admin');
    $this->actingAs($admin)->get(route('profile.edit'))->assertRedirect('/admin');

       // Une vraie requête Inertia envoie toujours la version du site
    $version = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request());

    $this->actingAs($admin)
        ->get(route('profile.edit'), ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/admin'));
});

test('le formateur est aussi renvoyé vers /admin', function () {
    $this->actingAs(scCompte('formateur'))->get(route('dashboard'))->assertRedirect('/admin');
});

test("le site public reste visible pour un compte du back-office", function () {
    $this->actingAs(scCompte('admin'))->get('/')->assertOk();
});

test("un client garde l'accès à Sitael", function () {
    $this->actingAs(scCompte(null))->get(route('profile.edit'))->assertOk();
});

// ---------- Les formateurs ----------

test("un nouveau formateur n'a pas d'espace dans Sitael", function () {
    Notification::fake();
    $this->actingAs(scCompte('admin'));
    $avant = Team::count();

    Livewire::test(CreateFormateur::class)
        ->fillForm(['name' => 'Formateur Exemple', 'email' => 'formateur@exemple.test'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::where('email', 'formateur@exemple.test')->value('role_plateforme'))->toBe('formateur')
        ->and(Team::count())->toBe($avant);
});