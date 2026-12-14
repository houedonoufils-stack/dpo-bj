<?php

use App\Enums\EvenementSecurite;
use App\Http\Middleware\DeconnecterApresInactivite;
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

function diLignes(): int
{
    return JournalSecurite::query()->where('evenement', EvenementSecurite::DeconnexionInactivite->value)->count();
}

// ---------- Back-office : 10 minutes ----------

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
        ->and($ligne->details)->toBe(['minutes' => DeconnecterApresInactivite::MINUTES_BACK_OFFICE]);
});

test('un clic après 10 minutes (Livewire) reçoit « page expirée » et la session est fermée', function () {
    $admin = diAdmin();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->travel(11)->minutes();

    $this->get('/tarifs', ['X-Livewire' => '1'])->assertStatus(419);
    $this->assertGuest();
});

test('la page du back-office contient le minuteur qui renvoie vers la connexion', function () {
    $this->actingAs(diAdmin())->get('/admin')
        ->assertOk()
        ->assertSee('window.location.href = adresse', false);
});

// ---------- Sitael : 15 minutes ----------

test('un client actif de Sitael reste connecté', function () {
    $client = User::factory()->create();

    $this->actingAs($client)->get(route('profile.edit'))->assertOk();
    $this->travel(13)->minutes();
    $this->get(route('profile.edit'))->assertOk();
    $this->travel(13)->minutes();
    $this->get(route('profile.edit'))->assertOk();

    $this->assertAuthenticatedAs($client);
    expect(diLignes())->toBe(0);
});

test('après 15 minutes sans activité, le client de Sitael est déconnecté avec un message', function () {
    $client = User::factory()->create();

    $this->actingAs($client)->get(route('profile.edit'))->assertOk();
    $this->travel(16)->minutes();

    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Vous avez été déconnecté après 15 minutes sans activité. Reconnectez-vous pour continuer.');

    $this->assertGuest();
    $ligne = JournalSecurite::query()->where('evenement', EvenementSecurite::DeconnexionInactivite->value)->sole();
    expect($ligne->compte_id)->toBe($client->id)
        ->and($ligne->details)->toBe(['minutes' => DeconnecterApresInactivite::MINUTES_SITAEL]);
});

test('le client a 15 minutes et l\'équipe dpo.bj 10 minutes', function () {
    expect(DeconnecterApresInactivite::minutesPour(User::factory()->create()))->toBe(15)
        ->and(DeconnecterApresInactivite::minutesPour(diAdmin()))->toBe(10);
});

test('les pages de Sitael contiennent le minuteur quand on est connecté', function () {
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('window.location.href = adresse', false);
});

// ---------- « Se souvenir de moi » retiré ----------

test('cocher « se souvenir de moi » ne dépose plus de cookie de reconnexion', function () {
    $client = User::factory()->create();

    $reponse = $this->post(route('login.store'), [
        'email' => $client->email,
        'password' => 'password',
        'remember' => 'on',
    ]);

    $this->assertAuthenticatedAs($client);
    $reponse->assertCookieMissing(auth()->guard()->getRecallerName());
});

test('la politique de confidentialité ne parle plus du cookie « Se souvenir de moi »', function () {
    $this->get(route('site.confidentialite'))->assertOk()->assertDontSee('Se souvenir de moi');
});

// ---------- Ce qui compte comme une activité ----------

test('les mises à jour automatiques (cloche, chiffres) ne comptent pas comme une activité', function () {
    expect(DeconnecterApresInactivite::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]]],
    ])))->toBeFalse();

    expect(DeconnecterApresInactivite::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => [], 'calls' => []],
    ])))->toBeFalse();
});

test('un clic sur un bouton, un champ rempli ou une page ouverte comptent comme une activité', function () {
    expect(DeconnecterApresInactivite::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => [], 'calls' => [['method' => 'mountAction', 'params' => ['desactiver']]]],
    ])))->toBeTrue();

    expect(DeconnecterApresInactivite::estUneActivite(diLivewire([
        ['snapshot' => '{}', 'updates' => ['data.motif' => 'test'], 'calls' => []],
    ])))->toBeTrue();

    expect(DeconnecterApresInactivite::estUneActivite(Request::create('/admin', 'GET')))->toBeTrue();
});
