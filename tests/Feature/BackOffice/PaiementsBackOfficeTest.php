<?php

use App\Enums\StatutAbonnement;
use App\Enums\StatutPaiement;
use App\Filament\Resources\Paiements\Pages\ListPaiements;
use App\Filament\Resources\Paiements\Widgets\StatsPaiements;
use App\Models\Abonnement;
use App\Models\Paiement;
use App\Models\Team;
use App\Models\User;
use App\Support\ExportPaiements;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

// ---------- Aides (préfixe bp) ----------

function bpAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $admin;
}

function bpFormateur(): User
{
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    return $formateur;
}

function bpOrg(string $nom): Team
{
    $team = Team::factory()->create(['name' => $nom]);
    $team->forceFill(['is_personal' => false])->save();

    return $team->fresh();
}

function bpAbonnement(Team $team): Abonnement
{
    return $team->abonnements()->create([
        'offre' => 'avance', 'prix_ht' => 400000, 'tva' => 72000, 'prix_ttc' => 472000,
        'statut' => StatutAbonnement::Actif, 'debut_le' => '2026-12-01', 'fin_le' => '2027-11-30',
    ]);
}

/** Un paiement fictif. $creeLe sert aussi de date de paiement s'il est payé. */
function bpPaiement(Team $team, StatutPaiement $statut, string $creeLe, ?string $numero = null, int $ht = 400000): Paiement
{
    static $fedapay = 9000;

    $abonnement = $team->abonnements()->first() ?? bpAbonnement($team);
    $tva = intdiv($ht * 18, 100);

    $paiement = new Paiement;
    $paiement->forceFill([
        'team_id' => $team->id,
        'abonnement_id' => $abonnement->id,
        'numero' => $numero,
        'montant_ht' => $ht,
        'tva' => $tva,
        'montant_ttc' => $ht + $tva,
        'statut' => $statut,
        'fedapay_id' => $fedapay++,
        'moyen' => 'mtn_open',
        'paye_le' => $statut === StatutPaiement::Paye ? $creeLe : null,
        'periode_debut' => '2026-12-01',
        'periode_fin' => '2027-11-30',
        'initie_par' => User::factory()->create()->id,
    ]);
    $paiement->created_at = Carbon::parse($creeLe);
    $paiement->save();

    return $paiement->fresh();
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00'));
});

// ---------- Qui peut voir ----------

test("l'admin voit la liste des paiements", function () {
    $org = bpOrg('Clinique Alpha');
    bpPaiement($org, StatutPaiement::Paye, '2026-12-05 10:00', 'SIT-2026-0001');

    $this->actingAs(bpAdmin())
        ->get('/admin/paiements')
        ->assertOk()
        ->assertSee('SIT-2026-0001')
        ->assertSee('Clinique Alpha');
});

test('un client ou un formateur ne voit pas la page des paiements', function () {
    $this->actingAs(User::factory()->create())->get('/admin/paiements')->assertForbidden();
    $this->actingAs(bpFormateur())->get('/admin/paiements')->assertForbidden();
});

test("l'admin ouvre le détail d'un paiement, mais ne peut pas le modifier", function () {
    $paiement = bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::Paye, '2026-12-05 10:00', 'SIT-2026-0001');
    $admin = bpAdmin();

    $this->actingAs($admin)->get("/admin/paiements/{$paiement->id}")->assertOk()->assertSee('SIT-2026-0001');
    $this->actingAs($admin)->get("/admin/paiements/{$paiement->id}/edit")->assertNotFound();
    $this->actingAs($admin)->get('/admin/paiements/create')->assertNotFound();
});

test('le filtre par statut garde seulement les paiements choisis', function () {
    $org = bpOrg('Clinique Alpha');
    $paye = bpPaiement($org, StatutPaiement::Paye, '2026-12-05 10:00', 'SIT-2026-0001');
    $refuse = bpPaiement($org, StatutPaiement::Refuse, '2026-12-06 10:00');

    $this->actingAs(bpAdmin());

    Livewire::test(ListPaiements::class)
        ->assertCanSeeTableRecords([$paye, $refuse])
        ->filterTable('statut', StatutPaiement::Paye->value)
        ->assertCanSeeTableRecords([$paye])
        ->assertCanNotSeeTableRecords([$refuse]);
});

// ---------- Le reçu ----------

test("l'admin télécharge le reçu d'un paiement réussi", function () {
    $paiement = bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::Paye, '2026-12-05 10:00', 'SIT-2026-0001');

    $reponse = $this->actingAs(bpAdmin())->get(route('backoffice.recu', $paiement));

    $reponse->assertOk();
    expect($reponse->headers->get('content-type'))->toContain('pdf');
});

test("pas de reçu pour un paiement échoué", function () {
    $paiement = bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::Refuse, '2026-12-05 10:00');

    $this->actingAs(bpAdmin())->get(route('backoffice.recu', $paiement))->assertNotFound();
});

test("un client ne peut pas télécharger un reçu par l'adresse du back-office", function () {
    $paiement = bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::Paye, '2026-12-05 10:00', 'SIT-2026-0001');

    $this->actingAs(User::factory()->create())->get(route('backoffice.recu', $paiement))->assertForbidden();
    $this->actingAs(bpFormateur())->get(route('backoffice.recu', $paiement))->assertForbidden();
});

test("un visiteur non connecté est renvoyé vers la connexion", function () {
    $paiement = bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::Paye, '2026-12-05 10:00', 'SIT-2026-0001');

    $this->get(route('backoffice.recu', $paiement))->assertRedirect(route('login'));
});

// ---------- Les 4 chiffres ----------

test('un paiement en attente depuis plus d\'une heure est signalé', function () {
    bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::EnAttente, '2026-12-10 09:00');

    $this->actingAs(bpAdmin());

    Livewire::test(StatsPaiements::class)->assertSee('dans le tableau');
});

test('un paiement en attente depuis quelques minutes ne déclenche pas d\'alerte', function () {
    bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::EnAttente, '2026-12-10 11:50');

    $this->actingAs(bpAdmin());

    Livewire::test(StatsPaiements::class)->assertSee('Aucun paiement bloqué');
});

// ---------- L'export Excel ----------

test("l'export ne garde que les paiements réussis de la période, avec le total", function () {
    $org = bpOrg('Clinique Alpha');
    bpPaiement($org, StatutPaiement::Paye, '2026-12-02 10:00', 'SIT-2026-0001');
    bpPaiement($org, StatutPaiement::Paye, '2026-12-08 10:00', 'SIT-2026-0002', 200000);
    bpPaiement($org, StatutPaiement::Refuse, '2026-12-03 10:00');
    bpPaiement($org, StatutPaiement::Paye, '2026-11-20 10:00', 'SIT-2026-0000'); // hors période

    $lignes = ExportPaiements::lignes(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-10'));

    expect($lignes)->toHaveCount(3) // 2 paiements + TOTAL
        ->and($lignes[0][0])->toBe('SIT-2026-0001')
        ->and($lignes[1][0])->toBe('SIT-2026-0002')
        ->and($lignes[2][0])->toBe('TOTAL encaissé')
        ->and($lignes[2][6])->toBe(600000)   // HT
        ->and($lignes[2][7])->toBe(108000)   // TVA
        ->and($lignes[2][8])->toBe(708000);  // TTC
});

test("avec tous les statuts, l'échec apparaît mais n'entre pas dans le total", function () {
    $org = bpOrg('Clinique Alpha');
    bpPaiement($org, StatutPaiement::Paye, '2026-12-02 10:00', 'SIT-2026-0001');
    bpPaiement($org, StatutPaiement::Refuse, '2026-12-03 10:00');

    $lignes = ExportPaiements::lignes(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-10'), false);

    expect($lignes)->toHaveCount(3)
        ->and($lignes[1][11])->toBe(StatutPaiement::Refuse->label())
        ->and($lignes[2][8])->toBe(472000);
});

test("le bouton d'export télécharge un fichier Excel", function () {
    bpPaiement(bpOrg('Clinique Alpha'), StatutPaiement::Paye, '2026-12-05 10:00', 'SIT-2026-0001');

    $this->actingAs(bpAdmin());

    Livewire::test(ListPaiements::class)
        ->callAction('exporter', data: [
            'du' => '2026-12-01',
            'au' => '2026-12-10',
            'payes_seulement' => true,
        ])
        ->assertFileDownloaded('paiements-2026-12-01-au-2026-12-10.xlsx');
});