<?php

use App\Enums\StatutDemande;
use App\Filament\Resources\DemandesContact\DemandeContactResource;
use App\Filament\Resources\DemandesContact\Pages\ListDemandesContact;
use App\Filament\Resources\DemandesContact\Pages\ViewDemandeContact;
use App\Filament\Resources\DemandesContact\Tables\DemandesContactTable;
use App\Filament\Resources\DemandesContact\Widgets\StatsDemandesContact;
use App\Filament\Widgets\StatsAcademie;
use App\Models\DemandeContact;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

// ---------- Aides (préfixe dc) ----------

function dcAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $admin;
}

function dcFormateur(): User
{
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    return $formateur;
}

/** Une demande fictive. $recueLe = sa date de réception. */
function dcDemande(array $champs = [], string $recueLe = '2026-12-11 09:00'): DemandeContact
{
    $demande = new DemandeContact;
    $demande->forceFill(array_merge([
        'nom' => 'Nom Exemple',
        'organisation' => 'Clinique Exemple',
        'email' => 'contact@exemple.test',
        'objet' => 'demo',
        'message' => 'Bonjour, je voudrais une démo.',
        'consentement_prospection' => false,
    ], $champs));
    $demande->created_at = Carbon::parse($recueLe);
    $demande->save();

    return $demande->fresh();
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-11 12:00'));
});

// ---------- Qui peut voir ----------

test("l'admin voit les demandes ; par défaut seulement celles à traiter", function () {
    $nouvelle = dcDemande(['organisation' => 'Clinique Alpha']);
    $enCours = dcDemande(['organisation' => 'École Beta', 'statut' => StatutDemande::EnCours]);
    $traitee = dcDemande(['organisation' => 'Hôtel Gamma', 'statut' => StatutDemande::Traitee]);

    $this->actingAs(dcAdmin());

    $this->get('/admin/demandes-contact')->assertOk()->assertSee('Clinique Alpha');

    Livewire::test(ListDemandesContact::class)
        ->assertCanSeeTableRecords([$nouvelle, $enCours])
        ->assertCanNotSeeTableRecords([$traitee]);
});

test('un client ou un formateur ne voit jamais les demandes de contact', function () {
    $demande = dcDemande();

    $this->actingAs(User::factory()->create())->get('/admin/demandes-contact')->assertForbidden();
    $this->actingAs(dcFormateur())->get('/admin/demandes-contact')->assertForbidden();
    $this->actingAs(dcFormateur())->get("/admin/demandes-contact/{$demande->id}")->assertForbidden();
});

test("on ne peut ni créer ni modifier une demande dans le back-office", function () {
    $demande = dcDemande();
    $admin = dcAdmin();

    $this->actingAs($admin)->get('/admin/demandes-contact/create')->assertNotFound();
    $this->actingAs($admin)->get("/admin/demandes-contact/{$demande->id}/edit")->assertNotFound();
});

test('le formulaire public ne peut jamais remplir le suivi', function () {
    $remplissables = (new DemandeContact)->getFillable();

    expect($remplissables)
        ->not->toContain('statut')
        ->not->toContain('traitee_par')
        ->not->toContain('traitee_le')
        ->not->toContain('prospection_retiree_le');

    expect((new DemandeContact)->statut)->toBe(StatutDemande::Nouvelle);
});

// ---------- Le suivi ----------

test("marquer traitée garde qui et quand ; rouvrir efface la date ; le message ne change jamais", function () {
    $demande = dcDemande();
    $admin = dcAdmin();

    $this->actingAs($admin);

    Livewire::test(ViewDemandeContact::class, ['record' => $demande->getKey()])
        ->callAction('traitee');

    $demande->refresh();
    expect($demande->statut)->toBe(StatutDemande::Traitee)
        ->and($demande->traitee_par)->toBe($admin->id)
        ->and($demande->traitee_le)->not->toBeNull()
        ->and($demande->message)->toBe('Bonjour, je voudrais une démo.')
        ->and($demande->nom)->toBe('Nom Exemple');

    Livewire::test(ViewDemandeContact::class, ['record' => $demande->getKey()])
        ->callAction('en_cours');

    $demande->refresh();
    expect($demande->statut)->toBe(StatutDemande::EnCours)
        ->and($demande->traitee_le)->toBeNull();
});

test('le bouton du statut actuel est caché', function () {
    $demande = dcDemande(['statut' => StatutDemande::EnCours]);

    $this->actingAs(dcAdmin());

    Livewire::test(ViewDemandeContact::class, ['record' => $demande->getKey()])
        ->assertActionHidden('en_cours')
        ->assertActionVisible('traitee')
        ->assertActionVisible('sans_suite');
});

test("retirer la prospection garde la preuve de l'accord et la date du retrait", function () {
    $demande = dcDemande([
        'consentement_prospection' => true,
        'consentement_texte' => DemandeContact::TEXTE_CONSENTEMENT,
        'consentement_le' => '2026-12-11 09:00',
    ]);

    $this->actingAs(dcAdmin());

    Livewire::test(ViewDemandeContact::class, ['record' => $demande->getKey()])
        ->callAction('retirer_prospection');

    $demande->refresh();
    expect($demande->consentement_prospection)->toBeFalse()
        ->and($demande->prospection_retiree_le)->not->toBeNull()
        ->and($demande->consentement_texte)->toBe(DemandeContact::TEXTE_CONSENTEMENT)
        ->and($demande->consentement_le)->not->toBeNull();
});

test("sans accord, le bouton « Retirer la prospection » n'apparaît pas", function () {
    $demande = dcDemande(['consentement_prospection' => false]);

    $this->actingAs(dcAdmin());

    Livewire::test(ViewDemandeContact::class, ['record' => $demande->getKey()])
        ->assertActionHidden('retirer_prospection');
});

test("le message s'affiche comme du texte, jamais comme du code", function () {
    $demande = dcDemande(['message' => '<script>alert("pirate")</script>']);

    $this->actingAs(dcAdmin())
        ->get("/admin/demandes-contact/{$demande->id}")
        ->assertOk()
        ->assertDontSee('<script>alert("pirate")</script>', false);
});

// ---------- Les alertes ----------

test('le badge du menu compte les demandes nouvelles, et disparaît à zéro', function () {
    expect(DemandeContactResource::getNavigationBadge())->toBeNull();

    dcDemande();
    dcDemande();
    dcDemande(['statut' => StatutDemande::EnCours]);

    expect(DemandeContactResource::getNavigationBadge())->toBe('2');
});

test('une demande nouvelle est en retard après 48 h ; une demande en cours ne l\'est pas', function () {
    expect(DemandesContactTable::enRetard(dcDemande([], '2026-12-08 09:00')))->toBeTrue()
        ->and(DemandesContactTable::enRetard(dcDemande([], '2026-12-10 15:00')))->toBeFalse()
        ->and(DemandesContactTable::enRetard(dcDemande(['statut' => StatutDemande::EnCours], '2026-12-01 09:00')))->toBeFalse();
});

test('les chiffres signalent la demande la plus ancienne en retard', function () {
    dcDemande([], '2026-12-07 09:00');
    dcDemande([], '2026-12-11 08:00');

    $this->actingAs(dcAdmin());

    Livewire::test(StatsDemandesContact::class)
        ->assertSee('4 jours')
        ->assertSee('sous 48 h : à traiter');
});

test("le tableau de bord indique les demandes à traiter, ou que tout est traité", function () {
    $this->actingAs(dcAdmin());

    Livewire::test(StatsAcademie::class)->assertSee('tout est traité');

    dcDemande();

    Livewire::test(StatsAcademie::class)->assertSee('1 à traiter');
});