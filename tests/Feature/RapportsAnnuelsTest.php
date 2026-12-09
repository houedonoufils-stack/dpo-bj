<?php

use App\Enums\RoleConformite;
use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Formalite;
use App\Models\RapportAnnuel;
use App\Models\Team;
use App\Models\User;
use App\Models\Violation;
use App\Support\EspaceOrganisation;
use App\Support\RapportsAnnuels;
use App\Support\TableauOrganisation;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

// ---------- Aides (préfixe ra) ----------

function raOrganisation(?string $offre = 'avance'): Team
{
    $team = Team::factory()->create(['essai_jusqu_au' => now()->addDays(15)]);

    if ($offre !== null) {
        $prix = ['basic' => 50000, 'essentiel' => 100000, 'avance' => 200000, 'pro' => 400000][$offre];

        $team->abonnements()->create([
            'offre' => $offre, 'prix_ht' => $prix, 'tva' => (int) round($prix * 0.18), 'prix_ttc' => (int) round($prix * 1.18),
            'statut' => StatutAbonnement::Actif, 'debut_le' => today(), 'fin_le' => today()->addYear(),
        ]);
    }

    return $team;
}

function raMembre(Team $team, RoleConformite $role): User
{
    $user = User::factory()->create();
    $acces = $role === RoleConformite::Responsable ? TeamRole::Owner : TeamRole::Member;

    $team->members()->attach($user, ['role' => $acces->value, 'role_conformite' => $role->value]);
    $user->switchTeam($team);

    return $user;
}

function raRapport(User $user, Team $team, int $annee = 2025): RapportAnnuel
{
    return RapportsAnnuels::creer($user, $team, $annee)->fresh('team');
}

/** Un rapport complété, prêt à être finalisé. */
function raComplet(User $user, Team $team, int $annee = 2025): RapportAnnuel
{
    $rapport = raRapport($user, $team, $annee);
    RapportsAnnuels::enregistrer($rapport, ['securite' => ['chiffrement'], 'demandes' => ['acces' => 2], 'commentaire' => 'Registre complété.']);

    return $rapport->fresh('team');
}

// ---------- L'offre (page Tarifs) ----------

test("sans l'offre Avancé ou Pro, le module est fermé ; avec l'offre Avancé, il est ouvert", function () {
    $essentiel = raOrganisation('essentiel');
    $dpo = raMembre($essentiel, RoleConformite::Dpo);

    $this->actingAs($dpo)->get("/{$essentiel->slug}/rapports-annuels")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('moduleActif', false));

    $this->actingAs($dpo)->post("/{$essentiel->slug}/rapports-annuels", ['annee' => 2025])->assertForbidden();

    expect(RapportsAnnuels::moduleActif(raOrganisation('avance')))->toBeTrue();
});

test("le lien « Rapport annuel » n'apparaît dans le menu qu'avec l'offre Avancé ou Pro", function () {
    $cles = fn (Team $t) => collect(EspaceOrganisation::menu(raMembre($t, RoleConformite::Lecteur), $t))->pluck('cle')->all();

    expect($cles(raOrganisation('avance')))->toContain('rapport')
        ->and($cles(raOrganisation('basic')))->not->toContain('rapport');
});

// ---------- La création ----------

test("un seul rapport par année, et pas pour une année future", function () {
    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);

    raRapport($dpo, $team, 2025);

    expect(fn () => raRapport($dpo, $team, 2025))->toThrow(ValidationException::class)
        ->and(fn () => raRapport($dpo, $team, (int) now()->year + 1))->toThrow(ValidationException::class);
});

// ---------- La collecte (§3.10 : généré à partir des données saisies) ----------

test("le rapport ne compte que ce qui s'est passé pendant l'année", function () {
    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);

    foreach (['2025-06-01', '2026-02-01'] as $depot) {
        Formalite::create([
            'team_id' => $team->id, 'objet' => 'Dossier', 'regime' => 'declaration', 'categorie' => 'declaration_simple',
            'statut' => 'depose', 'depose_le' => $depot, 'cree_par' => $dpo->id,
        ]);
    }

    $contenu = RapportsAnnuels::collecter(raRapport($dpo, $team, 2025));

    expect($contenu['formalites']['deposees'])->toBe(1)
        ->and($contenu['formalites']['en_attente'])->toBe(2);
});

test("en offre Avancé, les violations et les AIPD sont « non incluses » ; en Pro, elles sont comptées", function () {
    $avance = raOrganisation('avance');
    $contenuAvance = RapportsAnnuels::collecter(raRapport(raMembre($avance, RoleConformite::Dpo), $avance));

    expect($contenuAvance['violations'])->toBeNull()
        ->and($contenuAvance['aipd'])->toBeNull()
        ->and($contenuAvance['procedures'])->not->toBeNull();

    $pro = raOrganisation('pro');
    $dpo = raMembre($pro, RoleConformite::Dpo);

    Violation::create(['team_id' => $pro->id, 'titre' => 'Fuite', 'decouverte_le' => '2025-05-01 10:00', 'niveau_risque' => 'risque_eleve', 'statut' => 'ouverte']);
    Violation::create(['team_id' => $pro->id, 'titre' => 'Autre année', 'decouverte_le' => '2026-01-10 10:00', 'statut' => 'ouverte']);

    $contenuPro = RapportsAnnuels::collecter(raRapport($dpo, $pro));

    expect($contenuPro['violations']['total'])->toBe(1)
        ->and($contenuPro['violations']['risque_eleve'])->toBe(1);
});

test('la saisie ne garde que les mesures connues et des nombres positifs', function () {
    $team = raOrganisation();
    $rapport = raRapport(raMembre($team, RoleConformite::Dpo), $team);

    RapportsAnnuels::enregistrer($rapport, [
        'securite' => ['chiffrement', 'mesure_inventee'],
        'demandes' => ['acces' => '3', 'rectification' => '-5'],
    ]);

    $rapport = $rapport->fresh();

    expect($rapport->securite)->toBe(['chiffrement'])
        ->and($rapport->demandes['acces'])->toBe(3)
        ->and($rapport->demandes['rectification'])->toBe(0);
});

// ---------- La finalisation ----------

test('seul le responsable finalise un rapport complet, qui est ensuite figé', function () {
    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);
    $responsable = raMembre($team, RoleConformite::Responsable);

    $vide = raRapport($dpo, $team, 2024);
    expect(fn () => RapportsAnnuels::finaliser($responsable, $vide))->toThrow(ValidationException::class);

    $rapport = raComplet($dpo, $team, 2025);
    expect(fn () => RapportsAnnuels::finaliser($dpo, $rapport))->toThrow(ValidationException::class);

    RapportsAnnuels::finaliser($responsable, $rapport);
    $rapport = $rapport->fresh('team');

    // Un dossier ajouté ensuite ne change plus le rapport finalisé
    Formalite::create([
        'team_id' => $team->id, 'objet' => 'Après coup', 'regime' => 'declaration', 'categorie' => 'declaration_simple',
        'statut' => 'depose', 'depose_le' => '2025-07-01', 'cree_par' => $dpo->id,
    ]);

    expect($rapport->estFinalise())->toBeTrue()
        ->and(RapportsAnnuels::contenu($rapport)['formalites']['deposees'])->toBe(0)
        ->and(fn () => RapportsAnnuels::enregistrer($rapport, ['commentaire' => 'Modifié']))->toThrow(ValidationException::class);
});

test("l'envoi à l'APDP se note après la finalisation, jamais dans le futur", function () {
    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);
    $rapport = raComplet($dpo, $team);

    expect(fn () => RapportsAnnuels::marquerTransmis($rapport, today()->toDateString()))->toThrow(ValidationException::class);

    RapportsAnnuels::finaliser(raMembre($team, RoleConformite::Responsable), $rapport);

    expect(fn () => RapportsAnnuels::marquerTransmis($rapport->fresh(), today()->addDay()->toDateString()))->toThrow(ValidationException::class);

    RapportsAnnuels::marquerTransmis($rapport->fresh(), today()->toDateString());

    expect($rapport->fresh()->transmis_le->format('Y-m-d'))->toBe(today()->format('Y-m-d'));
});

// ---------- Le rappel et le PDF ----------

test("le rapport de l'année passée est rappelé du 15 janvier à l'échéance, tant qu'il n'est pas finalisé", function () {
    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);

    expect(RapportsAnnuels::aPreparer($team, Carbon::parse('2026-01-10')))->toBeNull()
        ->and(RapportsAnnuels::aPreparer($team, Carbon::parse('2026-02-01')))->toBe(['annee' => 2025, 'echeance' => '31/03/2026', 'existe' => false]);

    $rapport = raComplet($dpo, $team, 2025);
    RapportsAnnuels::finaliser(raMembre($team, RoleConformite::Responsable), $rapport);

    expect(RapportsAnnuels::aPreparer($team->fresh(), Carbon::parse('2026-02-01')))->toBeNull();
});

test('le rapport se télécharge en PDF, marqué brouillon tant qu\'il n\'est pas finalisé', function () {
    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);
    $rapport = raComplet($dpo, $team);

    $reponse = $this->actingAs($dpo)->get("/{$team->slug}/rapports-annuels/{$rapport->id}/pdf");

    $reponse->assertOk()->assertHeader('Content-Type', 'application/pdf');

    expect($reponse->headers->get('Content-Disposition'))->toContain("rapport-annuel-{$team->slug}-2025-brouillon.pdf");
});

// ---------- Les droits ----------

test('le lecteur voit le rapport mais ne peut pas le modifier', function () {
    $team = raOrganisation();
    $lecteur = raMembre($team, RoleConformite::Lecteur);
    $rapport = raRapport(raMembre($team, RoleConformite::Dpo), $team);

    $this->actingAs($lecteur)->get("/{$team->slug}/rapports-annuels/{$rapport->id}")->assertOk();

    $this->actingAs($lecteur)->post("/{$team->slug}/rapports-annuels/{$rapport->id}/action", [
        'action' => 'enregistrer', 'commentaire' => 'Piraté',
    ])->assertForbidden();
});

test("le rapport d'une autre organisation est introuvable, PDF compris", function () {
    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);
    $autre = raOrganisation();
    $rapport = raRapport(raMembre($autre, RoleConformite::Dpo), $autre);

    $this->actingAs($dpo)->get("/{$team->slug}/rapports-annuels/{$rapport->id}")->assertNotFound();
    $this->actingAs($dpo)->get("/{$team->slug}/rapports-annuels/{$rapport->id}/pdf")->assertNotFound();
});

test("le tableau de bord rappelle le rapport de l'année passée au DPO", function () {
    $this->travelTo(Carbon::parse('2026-02-01 09:00'));

    $team = raOrganisation();
    $dpo = raMembre($team, RoleConformite::Dpo);

    $titres = collect(TableauOrganisation::pour($dpo, $team)['actions'])->pluck('titre');

    expect($titres)->toContain("Rapport annuel 2025 à l'APDP");
});