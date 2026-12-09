<?php

use App\Enums\RoleConformite;
use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Sensibilisation;
use App\Models\Team;
use App\Models\User;
use App\Support\EspaceOrganisation;
use App\Support\Sensibilisations;
use Illuminate\Support\Carbon;

// ---------- Aides (préfixe sen) ----------

function senOrganisation(?string $offre = 'avance'): Team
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

function senMembre(Team $team, RoleConformite $role = RoleConformite::Dpo): User
{
    $user = User::factory()->create();
    $acces = $role === RoleConformite::Responsable ? TeamRole::Owner : TeamRole::Member;

    $team->members()->attach($user, ['role' => $acces->value, 'role_conformite' => $role->value]);
    $user->switchTeam($team);

    return $user;
}

function senDonnees(array $autres = []): array
{
    return array_merge([
        'action' => 'ajouter',
        'personne' => 'Adjovi Koffi',
        'service' => 'Accueil',
        'theme' => 'bases',
        'mode' => 'presentiel',
        'le' => '2026-11-20',
        'duree_heures' => '2',
        'preuve' => 'FP-2026-11',
    ], $autres);
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-09 10:00'));
});

// ---------- L'offre (page Tarifs) ----------

test("sans l'offre Avancé ou Pro, la page s'ouvre vide et l'ajout est refusé", function () {
    $team = senOrganisation('essentiel');
    $dpo = senMembre($team);

    $this->actingAs($dpo)->get("/{$team->slug}/formation-protection-donnees")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('sensibilisation/index')
            ->where('moduleActif', false)
            ->where('indicateur', null)
            ->where('sensibilisations', []));

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", senDonnees())->assertForbidden();

    expect(Sensibilisation::count())->toBe(0);
});

test("le lien « Formation protection données » n'apparaît dans le menu qu'avec l'offre Avancé ou Pro", function () {
    $cles = fn (Team $t) => collect(EspaceOrganisation::menu(senMembre($t, RoleConformite::Lecteur), $t))->pluck('cle')->all();

    expect($cles(senOrganisation('avance')))->toContain('sensibilisation')
        ->and($cles(senOrganisation('pro')))->toContain('sensibilisation')
        ->and($cles(senOrganisation('basic')))->not->toContain('sensibilisation');
});

// ---------- L'ajout ----------

test("avec l'offre Avancé, le DPO ajoute une personne formée", function () {
    $team = senOrganisation();
    $dpo = senMembre($team);

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", senDonnees())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $ligne = Sensibilisation::sole();

    expect($ligne->team_id)->toBe($team->id)
        ->and($ligne->cree_par)->toBe($dpo->id)
        ->and($ligne->personne)->toBe('Adjovi Koffi')
        ->and($ligne->le->toDateString())->toBe('2026-11-20');
});

test('un thème inconnu ou une date future sont refusés', function () {
    $team = senOrganisation();
    $dpo = senMembre($team);

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", senDonnees(['theme' => 'inconnu', 'le' => '2027-01-01']))
        ->assertSessionHasErrors(['theme', 'le']);

    expect(Sensibilisation::count())->toBe(0);
});

test('un faux team_id envoyé par le formulaire est ignoré', function () {
    $team = senOrganisation();
    $autre = senOrganisation();
    $dpo = senMembre($team);

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", senDonnees(['team_id' => $autre->id]))
        ->assertSessionHasNoErrors();

    expect(Sensibilisation::sole()->team_id)->toBe($team->id);
});

// ---------- Les droits ----------

test('le lecteur voit la page mais ne peut rien ajouter', function () {
    $team = senOrganisation();
    $lecteur = senMembre($team, RoleConformite::Lecteur);

    $this->actingAs($lecteur)->get("/{$team->slug}/formation-protection-donnees")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('moduleActif', true)->where('peutGerer', false));

    $this->actingAs($lecteur)->post("/{$team->slug}/formation-protection-donnees/action", senDonnees())->assertForbidden();
});

test("supprimer la ligne d'une autre organisation donne 404 ; sa propre ligne, oui", function () {
    $team = senOrganisation();
    $dpo = senMembre($team);
    $autre = senOrganisation();
    $ligneAutre = Sensibilisations::enregistrer($autre, senMembre($autre), senDonnees());
    $maLigne = Sensibilisations::enregistrer($team, $dpo, senDonnees());

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", ['action' => 'supprimer', 'id' => $ligneAutre->id])
        ->assertNotFound();

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", ['action' => 'supprimer', 'id' => $maLigne->id])
        ->assertRedirect();

    expect(Sensibilisation::pluck('id')->all())->toBe([$ligneAutre->id]);
});

// ---------- Le pourcentage ----------

test("l'effectif est enregistré et doit être positif", function () {
    $team = senOrganisation();
    $dpo = senMembre($team);

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", ['action' => 'effectif', 'effectif' => '0'])
        ->assertSessionHasErrors('effectif');

    $this->actingAs($dpo)->post("/{$team->slug}/formation-protection-donnees/action", ['action' => 'effectif', 'effectif' => '40'])
        ->assertSessionHasNoErrors();

    expect($team->fresh()->effectif_a_sensibiliser)->toBe(40);
});

test('le pourcentage compte chaque personne une fois, sur les 12 derniers mois', function () {
    $team = senOrganisation();
    $dpo = senMembre($team);
    $team->forceFill(['effectif_a_sensibiliser' => 4])->save();

    // La même personne 2 fois (majuscules et espaces différents) → 1 personne
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'Adjovi Koffi']));
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => '  adjovi   KOFFI ', 'theme' => 'securite']));
    // Une autre personne
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'Hounkpè Marc']));
    // Plus de 12 mois → ne compte pas
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'Dossou Alice', 'le' => '2025-11-01']));

    $indicateur = Sensibilisations::indicateur($team->fresh());

    expect($indicateur['sensibilisees'])->toBe(2)
        ->and($indicateur['taux'])->toBe(50);
});

test('le taux vaut null sans effectif et ne dépasse jamais 100 %', function () {
    $team = senOrganisation();
    $dpo = senMembre($team);

    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'A']));
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'B']));

    expect(Sensibilisations::indicateur($team->fresh())['taux'])->toBeNull();

    $team->forceFill(['effectif_a_sensibiliser' => 1])->save();

    expect(Sensibilisations::indicateur($team->fresh())['taux'])->toBe(100);
});

// ---------- Le rapport annuel ----------

test("le bilan de l'année pour le rapport annuel", function () {
    $team = senOrganisation();
    $dpo = senMembre($team);

    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'A', 'duree_heures' => '2']));
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'A', 'duree_heures' => '1.5', 'theme' => 'securite']));
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'B', 'duree_heures' => null]));
    Sensibilisations::enregistrer($team, $dpo, senDonnees(['personne' => 'C', 'le' => '2025-06-01']));

    $bilan = Sensibilisations::bilan($team, Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31'));

    expect($bilan)->toBe(['sessions' => 3, 'personnes' => 2, 'heures' => 3.5]);
});