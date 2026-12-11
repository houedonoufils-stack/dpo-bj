<?php

use App\Enums\StatutAbonnement;
use App\Filament\Resources\Organisations\Pages\ListOrganisations;
use App\Models\Abonnement;
use App\Models\Team;
use App\Models\User;
use App\Models\Violation;
use App\Support\IndicateursPlateforme;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

// ---------- Aides (préfixe ob) ----------

function obAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $admin;
}

function obFormateur(): User
{
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    return $formateur;
}

function obOrg(string $nom, array $champs = []): Team
{
    $team = Team::factory()->create(['name' => $nom]);
    $team->forceFill(array_merge(['is_personal' => false], $champs))->save();

    return $team->fresh();
}

function obAbonnement(Team $team, string $debut, string $fin, StatutAbonnement $statut = StatutAbonnement::Actif): Abonnement
{
    return $team->abonnements()->create([
        'offre' => 'avance', 'prix_ht' => 200000, 'tva' => 36000, 'prix_ttc' => 236000,
        'statut' => $statut, 'debut_le' => $debut, 'fin_le' => $fin,
    ]);
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00'));
});

// ---------- Qui peut voir ----------

test("l'admin voit la liste des organisations, jamais les espaces personnels", function () {
    obOrg('Clinique Alpha');
    obOrg('Espace de Paul', ['is_personal' => true]);

    $this->actingAs(obAdmin())
        ->get('/admin/organisations')
        ->assertOk()
        ->assertSee('Clinique Alpha')
        ->assertDontSee('Espace de Paul');
});

test("l'admin ouvre la fiche d'une organisation dont il n'est PAS membre", function () {
    $team = obOrg('Clinique Alpha', ['secteur' => 'sante', 'taille' => '1-10']);

    $this->actingAs(obAdmin())
        ->get("/admin/organisations/{$team->slug}")
        ->assertOk()
        ->assertSee('Clinique Alpha')
        ->assertSee('Santé')
        ->assertSee('1 à 10 personnes');
});

test("la fiche donne le NOMBRE de violations en cours, jamais leur contenu", function () {
    $team = obOrg('Clinique Alpha');
    Violation::query()->forceCreate([
        'team_id' => $team->id, 'titre' => 'Fuite du serveur des patients',
        'description' => 'Détail confidentiel', 'decouverte_le' => '2026-12-09 10:00', 'statut' => 'ouverte',
    ]);

    $this->actingAs(obAdmin())
        ->get("/admin/organisations/{$team->slug}")
        ->assertOk()
        ->assertSee('Violations en cours')
        ->assertDontSee('Fuite du serveur des patients')
        ->assertDontSee('Détail confidentiel');
});

test("un espace personnel n'a pas de fiche dans le back-office", function () {
    $perso = obOrg('Espace de Paul', ['is_personal' => true]);

    $this->actingAs(obAdmin())
        ->get("/admin/organisations/{$perso->slug}")
        ->assertNotFound();
});

test('le formateur et un client de Sitael ne voient jamais les organisations', function () {
    $team = obOrg('Clinique Alpha');

    foreach ([obFormateur(), User::factory()->create()] as $personne) {
        $this->actingAs($personne)->get('/admin/organisations')->assertForbidden();
        $this->actingAs($personne)->get("/admin/organisations/{$team->slug}")->assertForbidden();
    }
});

test("le back-office ne permet ni de créer ni de modifier une organisation", function () {
    $team = obOrg('Clinique Alpha');

    $this->actingAs(obAdmin());

    $this->get('/admin/organisations/create')->assertNotFound();
    $this->get("/admin/organisations/{$team->slug}/edit")->assertNotFound();
});

// ---------- La situation ----------

test('la situation de chaque organisation', function () {
    $actif = obOrg('A');
    obAbonnement($actif, '2026-06-01', '2027-06-01');

    $bientot = obOrg('B');
    obAbonnement($bientot, '2026-01-01', '2026-12-28');

    $renouvelee = obOrg('C');
    obAbonnement($renouvelee, '2026-01-01', '2026-12-28');
    obAbonnement($renouvelee, '2026-12-29', '2027-12-29');

    $essai = obOrg('D', ['essai_jusqu_au' => '2026-12-17']);

    $essaiAPayer = obOrg('E', ['essai_jusqu_au' => '2026-12-17']);
    obAbonnement($essaiAPayer, '2026-12-10', '2027-12-10', StatutAbonnement::EnAttente);

    $expiree = obOrg('F', ['essai_jusqu_au' => '2025-01-15']);
    obAbonnement($expiree, '2025-01-15', '2026-01-15');

    $essaiTermine = obOrg('G', ['essai_jusqu_au' => '2026-11-01']);

    $libelle = fn (Team $t) => IndicateursPlateforme::situation($t->fresh())['libelle'];

    expect($libelle($actif))->toBe('Actif')
        ->and($libelle($bientot))->toBe('Expire bientôt')
        ->and($libelle($renouvelee))->toBe('Actif')
        ->and($libelle($essai))->toBe('Essai')
        ->and($libelle($essaiAPayer))->toBe('Essai · à payer')
        ->and($libelle($expiree))->toBe('Expiré')
        ->and($libelle($essaiTermine))->toBe('Essai terminé');
});

test('le filtre « Abonnement actif » ne garde que les organisations qui ont payé', function () {
    $payee = obOrg('Payée');
    obAbonnement($payee, '2026-06-01', '2027-06-01');
    $enEssai = obOrg('En essai', ['essai_jusqu_au' => '2026-12-17']);

    $this->actingAs(obAdmin());

    Livewire::test(ListOrganisations::class)
        ->filterTable('situation', 'actif')
        ->assertCanSeeTableRecords([$payee])
        ->assertCanNotSeeTableRecords([$enEssai]);
});