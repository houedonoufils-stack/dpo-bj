<?php

use App\Enums\EtapeFiche;
use App\Enums\RoleConformite;
use App\Models\Formalite;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Notifications\AlerteSitael;
use App\Support\Formalites;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

use App\Enums\TeamRole;

// ---------- Aides (préfixe fml) ----------

function fmlOrganisation(): Team
{
    return Team::factory()->create();
}

function fmlMembre(Team $team, RoleConformite $role): User
{
    $user = User::factory()->create();
    $acces = $role === RoleConformite::Responsable ? TeamRole::Owner : TeamRole::Member;

    $team->members()->attach($user, ['role' => $acces->value, 'role_conformite' => $role->value]);
    $user->switchTeam($team);

    return $user;
}

function fmlFiche(Team $team, array $attributs = []): Traitement
{
    return Traitement::forceCreate([
        'team_id' => $team->id,
        'nom' => 'Fiche de test '.uniqid(),
        'finalite' => 'Gestion de test',
        'donnees_sensibles' => false,
        'transfert_hors_benin' => false,
        'formalite' => 'declaration',
        'etape' => EtapeFiche::cases()[0]->value,
        'version' => 1,
        ...$attributs,
    ]);
}

function fmlFicheValidee(Team $team, array $attributs = []): Traitement
{
    return fmlFiche($team, [
        'etape' => EtapeFiche::Validee->value,
        'formalite' => 'declaration',
        'version' => 1,
        ...$attributs,
    ]);
}

/** Un dossier « en préparation » avec une fiche validée. */
function fmlDossier(User $dpo, Team $team, array $attributsFiche = []): Formalite
{
    $fiche = fmlFicheValidee($team, $attributsFiche);

    return Formalites::creer($dpo, $team, [$fiche->id], 'Dossier de test', 'declaration', 'declaration_simple');
}

function fmlAvancer(User $user, Formalite $dossier, string $action, array $donnees): Formalite
{
    Formalites::appliquer($user, $dossier->fresh(), $action, $donnees);

    return $dossier->fresh();
}

function fmlJour(int $joursAvant): string
{
    return now()->subDays($joursAvant)->toDateString();
}

// ---------- Création d'un dossier ----------

test('un dossier se crée à partir de fiches validées, avec leur version', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $fiche = fmlFicheValidee($team, ['version' => 2]);

    $dossier = Formalites::creer($dpo, $team, [$fiche->id], 'Paie', 'declaration', 'declaration_simple');

    expect($dossier->statut)->toBe('en_preparation')
        ->and((int) $dossier->traitements->first()->pivot->version)->toBe(2)
        ->and($dossier->evenements)->toHaveCount(1)
        ->and(Formalites::fichesDisponibles($team))->toHaveCount(0);
});

test('on ne peut pas mettre une fiche non validée, étrangère ou déjà dans un dossier', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $autre = fmlOrganisation();

    $brouillon = fmlFiche($team);
    $etrangere = fmlFicheValidee($autre);
    $dejaPrise = fmlDossier($dpo, $team)->traitements->first();

    foreach ([$brouillon, $etrangere, $dejaPrise] as $fiche) {
        expect(fn () => Formalites::creer($dpo, $team, [$fiche->id], 'X', 'declaration', 'declaration_simple'))
            ->toThrow(ValidationException::class);
    }
});

// ---------- Les étapes ----------

test('le suivi complet : dépôt, accusé, décision favorable', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $dossier = fmlDossier($dpo, $team);

    $dossier = fmlAvancer($dpo, $dossier, 'deposer', ['date' => fmlJour(20), 'mode_depot' => 'postal']);
    expect($dossier->statut)->toBe('depose');

    $dossier = fmlAvancer($dpo, $dossier, 'accuser', ['date' => fmlJour(15), 'reference_apdp' => 'APDP-2026-12']);
    expect($dossier->statut)->toBe('accuse');

    $dossier = fmlAvancer($dpo, $dossier, 'decider', ['date' => fmlJour(0), 'decision' => 'favorable', 'numero_decision' => 'R-001']);

    expect($dossier->statut)->toBe('accorde')
        ->and($dossier->evenements)->toHaveCount(4)
        ->and(Formalites::statutFiche($dossier->traitements->first())['code'])->toBe('en_regle');
});

test('les dates sont contrôlées et le numéro est obligatoire pour une décision favorable', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $dossier = fmlDossier($dpo, $team);

    // Pas de date dans le futur
    expect(fn () => fmlAvancer($dpo, $dossier, 'deposer', ['date' => now()->addDay()->toDateString(), 'mode_depot' => 'postal']))
        ->toThrow(ValidationException::class);

    // Pas d'accusé avant le dépôt
    $dossier = fmlAvancer($dpo, $dossier, 'deposer', ['date' => fmlJour(10), 'mode_depot' => 'postal']);
    expect(fn () => fmlAvancer($dpo, $dossier, 'accuser', ['date' => fmlJour(12), 'reference_apdp' => 'A1']))
        ->toThrow(ValidationException::class);

    // Pas de décision favorable sans numéro
    $dossier = fmlAvancer($dpo, $dossier, 'accuser', ['date' => fmlJour(5), 'reference_apdp' => 'A1']);
    expect(fn () => fmlAvancer($dpo, $dossier, 'decider', ['date' => fmlJour(0), 'decision' => 'favorable']))
        ->toThrow(ValidationException::class);
});

test('la prorogation n\'est possible qu\'une fois', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $dossier = fmlDossier($dpo, $team);
    $dossier = fmlAvancer($dpo, $dossier, 'deposer', ['date' => fmlJour(10), 'mode_depot' => 'guichet']);
    $dossier = fmlAvancer($dpo, $dossier, 'accuser', ['date' => fmlJour(8), 'reference_apdp' => 'A1']);
    $dossier = fmlAvancer($dpo, $dossier, 'proroger', ['date' => fmlJour(1)]);

    expect(Formalites::actionsPossibles($dpo, $dossier))->toBe(['decider']);
});

test('un lecteur ou un référent ne peut faire avancer aucun dossier', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $dossier = fmlDossier($dpo, $team);

    foreach ([RoleConformite::Lecteur, RoleConformite::Referent] as $role) {
        expect(Formalites::actionsPossibles(fmlMembre($team, $role), $dossier))->toBe([]);
    }
});

// ---------- Les délais de l'art. 412 ----------

test('le délai passe en alerte à J+45 et est dépassé après J+60', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $dossier = fmlDossier($dpo, $team);
    $dossier->update(['statut' => 'accuse', 'accuse_le' => '2026-01-01']);
    $dossier = $dossier->fresh();

    expect(Formalites::etatDelai($dossier, Carbon::parse('2026-02-10'))['etat'])->toBe('en_cours')
        ->and(Formalites::etatDelai($dossier, Carbon::parse('2026-02-15'))['etat'])->toBe('alerte')
        ->and(Formalites::etatDelai($dossier, Carbon::parse('2026-03-02'))['etat'])->toBe('alerte')
        ->and(Formalites::etatDelai($dossier, Carbon::parse('2026-03-03'))['etat'])->toBe('depasse');
});

test('la prorogation repousse l\'échéance à J+90', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $dossier = fmlDossier($dpo, $team);
    $dossier->update(['statut' => 'proroge', 'accuse_le' => '2026-01-01', 'proroge_le' => '2026-02-01']);
    $delai = Formalites::etatDelai($dossier->fresh(), Carbon::parse('2026-03-03'));

    expect($delai['etat'])->toBe('alerte')
        ->and($delai['echeance'])->toBe('01/04/2026');
});

// ---------- Le blocage visuel de la fiche ----------

test('la fiche affiche son état face à l\'APDP', function () {
    $team = fmlOrganisation();

    expect(Formalites::statutFiche(fmlFicheValidee($team, ['formalite' => 'autorisation']))['code'])->toBe('non_autorise')
        ->and(Formalites::statutFiche(fmlFicheValidee($team, ['formalite' => 'declaration']))['code'])->toBe('attente_recepisse')
        ->and(Formalites::statutFiche(fmlFicheValidee($team, ['formalite' => 'dispense'])))->toBeNull();
});

test('après un refus, la fiche peut repartir dans un nouveau dossier', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $dossier = fmlDossier($dpo, $team);
    $dossier->update(['statut' => 'refuse']);

    expect(Formalites::fichesDisponibles($team))->toHaveCount(1)
        ->and(Formalites::statutFiche($dossier->traitements->first())['code'])->toBe('attente_recepisse');
});

// ---------- Les pages ----------

test('un lecteur voit la liste mais ne peut pas créer de dossier', function () {
    $team = fmlOrganisation();
    $lecteur = fmlMembre($team, RoleConformite::Lecteur);
    $fiche = fmlFicheValidee($team);

    $this->actingAs($lecteur)->get("/{$team->slug}/formalites")->assertOk();
    $this->actingAs($lecteur)->get("/{$team->slug}/formalites/nouveau")->assertForbidden();
    $this->actingAs($lecteur)->post("/{$team->slug}/formalites", [
        'fiches' => [$fiche->id], 'objet' => 'X', 'regime' => 'declaration', 'categorie' => 'declaration_simple',
    ])->assertForbidden();

    expect(Formalite::count())->toBe(0);
});

test('le DPO crée un dossier et enregistre le dépôt depuis les pages', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $fiche = fmlFicheValidee($team);

    $this->actingAs($dpo)->post("/{$team->slug}/formalites", [
        'fiches' => [$fiche->id], 'objet' => 'Paie', 'regime' => 'declaration', 'categorie' => 'declaration_simple',
    ])->assertRedirect();

    $dossier = Formalite::firstOrFail();

    $this->actingAs($dpo)->post("/{$team->slug}/formalites/{$dossier->id}/etape", [
        'action' => 'deposer', 'date' => fmlJour(1), 'mode_depot' => 'electronique',
    ])->assertRedirect();

    expect($dossier->fresh()->statut)->toBe('depose');
});

test('le dossier d\'une autre organisation est introuvable', function () {
    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $autre = fmlOrganisation();
    $dossierAutre = fmlDossier(fmlMembre($autre, RoleConformite::Dpo), $autre);

    $this->actingAs($dpo)->get("/{$team->slug}/formalites/{$dossierAutre->id}")->assertNotFound();
});

// ---------- La commande des alertes ----------

test('les alertes J+45 et de dépassement partent une seule fois, au DPO et au responsable', function () {
    Notification::fake();

    $team = fmlOrganisation();
    $dpo = fmlMembre($team, RoleConformite::Dpo);
    $responsable = fmlMembre($team, RoleConformite::Responsable);
    $lecteur = fmlMembre($team, RoleConformite::Lecteur);
    $dossier = fmlDossier($dpo, $team);
    $dossier->update(['statut' => 'accuse', 'accuse_le' => fmlJour(46)]);

    // J+46 : l'alerte part, une seule fois
    $this->artisan('formalites:delais')->assertSuccessful();
    $this->artisan('formalites:delais')->assertSuccessful();

    Notification::assertSentTo([$dpo, $responsable], AlerteSitael::class);
    Notification::assertNotSentTo($lecteur, AlerteSitael::class);
    Notification::assertSentTimes(AlerteSitael::class, 2);

    // J+61 : le dépassement part, une seule fois
    $dossier->update(['accuse_le' => fmlJour(61)]);
    $this->artisan('formalites:delais')->assertSuccessful();
    $this->artisan('formalites:delais')->assertSuccessful();

    Notification::assertSentTimes(AlerteSitael::class, 4);
});