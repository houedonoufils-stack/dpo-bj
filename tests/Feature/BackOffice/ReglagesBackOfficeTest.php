<?php

use App\Filament\Pages\ReglagesPlateforme;
use App\Filament\Pages\Widgets\HistoriqueReglages;
use App\Filament\Resources\DemandesContact\Tables\DemandesContactTable;
use App\Filament\Resources\Paiements\Widgets\StatsPaiements;
use App\Filament\Widgets\EssaisARelancer;
use App\Models\DemandeContact;
use App\Models\Reglage;
use App\Models\ReglageHistorique;
use App\Models\User;
use App\Support\Reglages;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

// ---------- Aides (préfixe rg) ----------

function rgCompte(?string $role = null): User
{
    $user = User::factory()->create();
    $user->forceFill(['role_plateforme' => $role, 'admin_principal' => $role === 'admin'])->save();

    return $user->fresh();
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-11 12:00'));
});

// ---------- Les valeurs par défaut ----------

test('sans réglage enregistré, les valeurs restent celles du code', function () {
    expect(Reglage::count())->toBe(0)
        ->and(Reglages::get('alertes.demande_contact_jours'))->toBe(2)
        ->and(Reglages::get('alertes.essai_relance_jours'))->toBe(3)
        ->and(Reglages::get('alertes.paiement_bloque_heures'))->toBe(1)
        ->and(Reglages::get('emails.contact'))->toBe((string) config('dpo.emails.contact'))
        ->and(Reglages::get('objectifs.organisations_actives'))->toBe((int) config('objectifs.organisations_actives'));
});

test('un réglage inconnu est refusé', function () {
    Reglages::get('fedapay.cle_secrete');
})->throws(InvalidArgumentException::class);

// ---------- Enregistrer ----------

test("enregistrer n'écrit que ce qui change, avec une ligne d'historique", function () {
    $admin = rgCompte('admin');

    $n = Reglages::enregistrer([
        'alertes.essai_relance_jours' => 5,  // change
        'alertes.paiement_bloque_heures' => 1, // identique : ignoré
    ], $admin);

    expect($n)->toBe(1)
        ->and(Reglages::get('alertes.essai_relance_jours'))->toBe(5)
        ->and(ReglageHistorique::count())->toBe(1);

    $ligne = ReglageHistorique::first();
    expect($ligne->cle)->toBe('alertes.essai_relance_jours')
        ->and($ligne->avant)->toBe('3')
        ->and($ligne->apres)->toBe('5')
        ->and($ligne->modifie_par)->toBe($admin->id);

    // Réenregistrer la même valeur n'ajoute rien
    expect(Reglages::enregistrer(['alertes.essai_relance_jours' => 5], $admin))->toBe(0)
        ->and(ReglageHistorique::count())->toBe(1);
});

test('une clé inconnue envoyée est ignorée, jamais enregistrée', function () {
    Reglages::enregistrer(['fedapay.cle_secrete' => 'sk_test', 'prix.pro' => '1'], rgCompte('admin'));

    expect(Reglage::count())->toBe(0);
});

test('une valeur hors limites ou une adresse invalide est refusée', function () {
    $admin = rgCompte('admin');

    expect(fn () => Reglages::enregistrer(['objectifs.conversion_essai' => 150], $admin))->toThrow(ValidationException::class)
        ->and(fn () => Reglages::enregistrer(['alertes.essai_relance_jours' => 0], $admin))->toThrow(ValidationException::class)
        ->and(fn () => Reglages::enregistrer(['emails.contact' => 'pas-une-adresse'], $admin))->toThrow(ValidationException::class);

    expect(Reglage::count())->toBe(0);
});

test("remettre par défaut efface les valeurs et le note dans l'historique", function () {
    $admin = rgCompte('admin');
    Reglages::enregistrer(['alertes.essai_relance_jours' => 5], $admin);

    expect(Reglages::remettreParDefaut($admin))->toBe(1)
        ->and(Reglage::count())->toBe(0)
        ->and(Reglages::get('alertes.essai_relance_jours'))->toBe(3)
        ->and(ReglageHistorique::latest('id')->first()->apres)->toBe('3');
});

// ---------- La page ----------

test("seul l'admin ouvre la page Réglages", function () {
    $this->actingAs(rgCompte('admin'))->get('/admin/reglages')->assertOk()->assertSee('Objectifs du tableau de bord');

    $this->actingAs(rgCompte('formateur'))->get('/admin/reglages')->assertForbidden();
    $this->actingAs(rgCompte())->get('/admin/reglages')->assertForbidden();
});

test('la page enregistre un réglage et refuse une valeur hors limites', function () {
    $this->actingAs(rgCompte('admin'));

    Livewire::test(ReglagesPlateforme::class)
        ->set('data.alertes.essai_relance_jours', 5)
        ->call('enregistrer')
        ->assertHasNoFormErrors();

    expect(Reglages::get('alertes.essai_relance_jours'))->toBe(5);

    Livewire::test(ReglagesPlateforme::class)
        ->set('data.objectifs.conversion_essai', 150)
        ->call('enregistrer')
        ->assertHasFormErrors(['objectifs.conversion_essai']);

    expect(Reglages::get('objectifs.conversion_essai'))->toBe((int) config('objectifs.conversion_essai'));
});

test("l'historique affiche le changement", function () {
    $admin = rgCompte('admin');
    Reglages::enregistrer(['alertes.essai_relance_jours' => 5], $admin);

    $this->actingAs($admin);

    Livewire::test(HistoriqueReglages::class)
        ->assertSee('Essais à relancer (jours avant la fin)')
        ->assertSee('3 → 5');
});

// ---------- Les réglages sont bien utilisés ----------

test('le seuil des demandes de contact suit le réglage', function () {
    $demande = new DemandeContact;
    $demande->forceFill(['nom' => 'Nom Exemple', 'organisation' => 'Exemple', 'email' => 'a@exemple.test', 'objet' => 'demo']);
    $demande->created_at = now()->subDays(3);
    $demande->save();

    expect(DemandesContactTable::enRetard($demande->fresh()))->toBeTrue(); // 3 jours > 2 (défaut)

    Reglages::enregistrer(['alertes.demande_contact_jours' => 5], rgCompte('admin'));

    expect(DemandesContactTable::enRetard($demande->fresh()))->toBeFalse(); // 3 jours < 5
});

test('le seuil des paiements bloqués et celui des essais suivent les réglages', function () {
    $admin = rgCompte('admin');
    Reglages::enregistrer(['alertes.paiement_bloque_heures' => 6, 'alertes.essai_relance_jours' => 7], $admin);

    // Le bloc des essais ne s'affiche que s'il reste un ancien essai en cours (essai supprimé le 22/12)
    \App\Models\Team::factory()->create(['essai_jusqu_au' => now()->addDays(2)]);

    $this->actingAs($admin);

    Livewire::test(StatsPaiements::class)->assertSee('En attente depuis plus de 6 h');
    Livewire::test(EssaisARelancer::class)->assertSee('dans 7 jour(s) ou moins');
});

test('les objectifs du tableau de bord suivent les réglages', function () {
    Reglages::enregistrer(['objectifs.organisations_actives' => 120], rgCompte('admin'));

    expect(Reglages::objectifs()['organisations_actives'])->toBe(120);
});