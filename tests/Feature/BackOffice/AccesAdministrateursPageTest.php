<?php

use App\Enums\AccesAdmin;
use App\Filament\Pages\AccesAdministrateursPage;
use App\Filament\Pages\Widgets\HistoriqueAcces;
use App\Models\AccesHistorique;
use App\Models\User;
use App\Support\AccesAdministrateurs;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

// ---------- Aides (préfixe ap) ----------

function apPrincipal(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $user->fresh();
}

function apCoAdmin(array $valeurs = ['tableau_de_bord']): User
{
    $user = User::factory()->create();
    $user->forceFill(['role_plateforme' => 'admin', 'admin_principal' => false, 'acces_admin' => $valeurs])->save();

    return $user->fresh();
}

// ---------- Qui voit la page ----------

test("seul l'administrateur principal ouvre la page des accès", function () {
    $this->actingAs(apPrincipal())->get('/admin/acces-administrateurs')->assertOk();

    // Même avec tous les accès, un co-administrateur ne la voit pas
    $tous = array_map(fn (AccesAdmin $a) => $a->value, AccesAdmin::cases());
    $this->actingAs(apCoAdmin($tous))->get('/admin/acces-administrateurs')->assertForbidden();

    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();
    $this->actingAs($formateur->fresh())->get('/admin/acces-administrateurs')->assertForbidden();
});

// ---------- Changer les accès ----------

test("changer les accès d'un co-administrateur, avec une ligne d'historique", function () {
    $principal = apPrincipal();
    $co = apCoAdmin(['tableau_de_bord', 'reglages']);

    $n = AccesAdministrateurs::definir($co, ['tableau_de_bord', 'paiements'], $principal);

    expect($n)->toBe(2)
        ->and($co->fresh()->acces_admin)->toBe(['tableau_de_bord', 'paiements']);

    $ligne = AccesHistorique::first();
    expect($ligne->ajoutes)->toBe(['paiements'])
        ->and($ligne->retires)->toBe(['reglages'])
        ->and($ligne->modifie_par)->toBe($principal->id)
        ->and(AccesAdministrateurs::resume($ligne))->toBe('+ Paiements, − Réglages');

    // Rien ne change : pas de nouvelle ligne
    expect(AccesAdministrateurs::definir($co->fresh(), ['paiements', 'tableau_de_bord'], $principal))->toBe(0)
        ->and(AccesHistorique::count())->toBe(1);
});

test("« Comptes (gérer) » ajoute « Comptes (voir) » ; une valeur inconnue est ignorée", function () {
    $co = apCoAdmin([]);

    AccesAdministrateurs::definir($co, ['comptes_gerer', 'super_pouvoir'], apPrincipal());

    expect($co->fresh()->acces_admin)->toBe(['comptes_voir', 'comptes_gerer']);
});

test("un co-administrateur ne peut pas changer les accès, et ceux du principal ne se changent pas", function () {
    $principal = apPrincipal();
    $co = apCoAdmin(['comptes_voir', 'comptes_gerer']);

    expect(fn () => AccesAdministrateurs::definir(apCoAdmin(), ['paiements'], $co))->toThrow(AuthorizationException::class)
        ->and(fn () => AccesAdministrateurs::definir($principal, [], $principal))->toThrow(InvalidArgumentException::class);
});

test('la page enregistre les cases cochées', function () {
    $co = apCoAdmin(['tableau_de_bord']);
    $this->actingAs(apPrincipal());

    Livewire::test(AccesAdministrateursPage::class)
        ->callAction(TestAction::make('modifier')->table($co), data: ['acces' => ['paiements', 'export_comptable']])
        ->assertHasNoActionErrors();

    expect($co->fresh()->acces_admin)->toBe(['paiements', 'export_comptable'])
        ->and($co->fresh()->aAcces(AccesAdmin::TableauDeBord))->toBeFalse();
});

test("le bouton « Modifier » n'existe pas pour l'administrateur principal", function () {
    $principal = apPrincipal();
    $this->actingAs($principal);

    Livewire::test(AccesAdministrateursPage::class)
        ->assertActionHidden(TestAction::make('modifier')->table($principal))
        ->assertActionVisible(TestAction::make('modifier')->table(apCoAdmin()));
});

// ---------- Transmettre le rôle principal ----------

test("transmettre le rôle : un seul principal, l'ancien garde tous les accès", function () {
    $ancien = apPrincipal();
    $nouveau = apCoAdmin(['tableau_de_bord']);

    AccesAdministrateurs::transmettrePrincipal($nouveau, $ancien);

    $ancien->refresh();
    $nouveau->refresh();

    expect($nouveau->estAdminPrincipal())->toBeTrue()
        ->and($ancien->estAdminPrincipal())->toBeFalse()
        ->and(User::where('admin_principal', true)->count())->toBe(1)
        ->and($ancien->accesAdmin())->toBe(AccesAdmin::cases())
        ->and(AccesHistorique::count())->toBe(2);
});

test("on ne transmet pas le rôle à un compte désactivé, ni à soi-même", function () {
    $principal = apPrincipal();
    $desactive = apCoAdmin();
    $desactive->desactiver($principal, 'Test');

    expect(fn () => AccesAdministrateurs::transmettrePrincipal($desactive->fresh(), $principal))->toThrow(InvalidArgumentException::class)
        ->and(fn () => AccesAdministrateurs::transmettrePrincipal($principal, $principal))->toThrow(InvalidArgumentException::class);
});

test('la page transmet le rôle puis renvoie au tableau de bord', function () {
    $ancien = apPrincipal();
    $nouveau = apCoAdmin();
    $this->actingAs($ancien);

    Livewire::test(AccesAdministrateursPage::class)
        ->callAction(TestAction::make('nommer_principal')->table($nouveau))
        ->assertRedirect();

    expect($nouveau->fresh()->estAdminPrincipal())->toBeTrue()
        ->and($ancien->fresh()->estAdminPrincipal())->toBeFalse();
});

test("l'historique affiche les changements", function () {
    $principal = apPrincipal();
    AccesAdministrateurs::definir(apCoAdmin([]), ['paiements'], $principal);

    $this->actingAs($principal);

    Livewire::test(HistoriqueAcces::class)->assertSee('+ Paiements');
});
