<?php

use App\Enums\EvenementSecurite;
use App\Http\Middleware\DeconnecterBackOfficeInactif;
use App\Models\JournalSecurite;
use App\Models\User;
use Illuminate\Http\Request;

// ---------- Aides (préfixe di) ----------

function diAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $user->fresh();
}

/** Une demande Livewire, comme celles envoyées par le navigateur. */
function diLivewire(array $composants): Request
{
    return Request::create('/livewire/update', 'POST', [], [], [], [
        'HTTP_X_LIVEWIRE' => '1',
        'CONTENT_TYPE' => 'application/json',
    ], json_encode(['components' => $composants]));
}

// ---------- La règle des 10 minutes ----------

test('un administrateur actif reste connecté', function () {
    $admin = diAdmin();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->travel(8)->minutes();
    $this->get('/admin')->assertOk();
    $this->travel(8)->minutes();
    $this->get('/admin')->assertOk();

    $this->assertAuthenticatedAs($admin);
});

test('après 10 minutes sans activité, l\'administrateur est déconnecté et c\'est noté au journal', function () {
    $admin = diAdmin();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->travel(11)->minutes();

    $this->get('/admin')->assertRedirect(url('/admin/login'));

    $this->assertGuest();
    $ligne = JournalSecurite::query()->where('evenement', EvenementSecurite::DeconnexionInactivite->value)->sole();
    expect($ligne->compte_id)->toBe($admin->id)
        ->and($ligne->details)->toBe(['minutes' => DeconnecterBackOfficeInactif::MINUTES]);
});

test('un clic après 10 minutes (Livewire) reçoit « page expirée » et la session est fermée', function () {
    $admin = diAdmin();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->travel(11)->minutes();

    $this->get('/tarifs', ['X-Livewire' => '1'])->assertStatus(419);
    $this->assertGuest();
});

test('un client de Sitael n\'est jamais concerné', function () {
    $client = User::factory()->create();

    $this->actingAs($client)->get(route('profile.edit'))->assertOk();
    $this->travel(3)->hours();
    $this->get(route('profile.edit'))->assertOk();

    $this->assertAuthenticatedAs($client);
    expect(JournalSecurite::query()->where('evenement', EvenementSecurite::DeconnexionInactivite->value)->count())->toBe(0);
});

// ---------- Ce qui compte comme une activité ----------

test('les mises à jour automatiques (cloche, chiffres) ne comptent pas comme une activité', function () {
    expect(DeconnecterBackOfficeInactif::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]]],
    ])))->toBeFalse();

    expect(DeconnecterBackOfficeInactif::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => [], 'calls' => []],
    ])))->toBeFalse();
});

test('un clic sur un bouton, un champ rempli ou une page ouverte comptent comme une activité', function () {
    expect(DeconnecterBackOfficeInactif::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => [], 'calls' => [['method' => 'mountAction', 'params' => ['desactiver']]]],
    ])))->toBeTrue();

    expect(DeconnecterBackOfficeInactif::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => ['data.motif' => 'test'], 'calls' => []],
    ])))->toBeTrue();

    expect(DeconnecterBackOfficeInactif::estUneActivite(Request::create('/admin', 'GET')))->toBeTrue();
});

test('la page du back-office contient le minuteur qui renvoie vers la connexion', function () {
    $this->actingAs(diAdmin())->get('/admin')
        ->assertOk()
        ->assertSee('window.location.href = adresse', false);
});
