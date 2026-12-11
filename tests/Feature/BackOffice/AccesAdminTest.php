<?php

use App\Enums\AccesAdmin;
use App\Filament\Resources\Comptes\Pages\ListComptes;
use App\Filament\Resources\Paiements\Pages\ListPaiements;
use App\Models\User;
use Livewire\Livewire;

// ---------- Aides (préfixe aa) ----------

function aaPrincipal(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $user->fresh();
}

/** Un co-administrateur avec seulement les accès donnés. */
function aaCoAdmin(array $acces): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role_plateforme' => 'admin',
        'admin_principal' => false,
        'acces_admin' => array_map(fn (AccesAdmin $a) => $a->value, $acces),
    ])->save();

    return $user->fresh();
}

// ---------- Les règles du modèle ----------

test("l'administrateur principal a tous les accès, toujours", function () {
    $principal = aaPrincipal();

    foreach (AccesAdmin::cases() as $acces) {
        expect($principal->aAcces($acces))->toBeTrue();
    }
});

test("un co-administrateur n'a que ses accès ; un compte désactivé n'en a plus aucun", function () {
    $co = aaCoAdmin([AccesAdmin::Organisations]);

    expect($co->aAcces(AccesAdmin::Organisations))->toBeTrue()
        ->and($co->aAcces(AccesAdmin::Paiements))->toBeFalse();

    $co->desactiver(aaPrincipal(), 'Test');

    expect($co->fresh()->aAcces(AccesAdmin::Organisations))->toBeFalse();
});

test("un client ou un formateur n'a aucun accès d'administrateur", function () {
    $client = User::factory()->create();
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    expect($client->accesAdmin())->toBe([])
        ->and($formateur->fresh()->accesAdmin())->toBe([]);
});

// ---------- Les pages ----------

test('un co-administrateur ouvre seulement les pages de ses accès (403 sinon)', function () {
    $this->actingAs(aaCoAdmin(AccesAdmin::parDefaut()));

    $this->get('/admin/organisations')->assertOk();
    $this->get('/admin/demandes-contact')->assertOk();

    $this->get('/admin/paiements')->assertForbidden();
    $this->get('/admin/comptes')->assertForbidden();
    $this->get('/admin/reglages')->assertForbidden();
    $this->get('/admin/formations')->assertForbidden();
    $this->get('/admin/formateurs')->assertForbidden();
});

test("l'administrateur principal ouvre toutes les pages", function () {
    $this->actingAs(aaPrincipal());

    foreach (['/admin/organisations', '/admin/paiements', '/admin/demandes-contact', '/admin/comptes', '/admin/reglages', '/admin/formations', '/admin/formateurs'] as $adresse) {
        $this->get($adresse)->assertOk();
    }
});

test("l'export comptable est caché sans son accès, même avec l'accès Paiements", function () {
    $this->actingAs(aaCoAdmin([AccesAdmin::Paiements]));
    Livewire::test(ListPaiements::class)->assertActionHidden('exporter');

    $this->actingAs(aaCoAdmin([AccesAdmin::Paiements, AccesAdmin::ExportComptable]));
    Livewire::test(ListPaiements::class)->assertActionVisible('exporter');
});

test("seul l'administrateur principal peut ajouter un administrateur ; le nouveau a les accès de départ", function () {
    $this->actingAs(aaCoAdmin([AccesAdmin::ComptesVoir, AccesAdmin::ComptesGerer]));
    Livewire::test(ListComptes::class)->assertActionHidden('ajouter_admin');

    Illuminate\Support\Facades\Notification::fake();
    $this->actingAs(aaPrincipal());

    Livewire::test(ListComptes::class)
        ->callAction('ajouter_admin', data: ['name' => 'Co Exemple', 'email' => 'co.admin@exemple.test'])
        ->assertHasNoActionErrors();

    $nouveau = User::where('email', 'co.admin@exemple.test')->firstOrFail();

    expect($nouveau->estAdminPrincipal())->toBeFalse()
        ->and($nouveau->accesAdmin())->toBe(AccesAdmin::parDefaut());
});

test("un formateur garde l'accès à ses sessions", function () {
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    $this->actingAs($formateur->fresh())->get('/admin/formation-sessions')->assertOk();
});
