<?php

use App\Enums\EtapeFiche;
use App\Enums\RoleConformite;
use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Aipd;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Support\AnalysesImpact;
use App\Support\EspaceOrganisation;
use App\Support\TableauOrganisation;
use Illuminate\Validation\ValidationException;

// ---------- Aides (préfixe aip) ----------

function aipOrganisation(bool $pro = true): Team
{
    $team = Team::factory()->create(['essai_jusqu_au' => now()->addDays(15)]);

    if ($pro) {
        $team->abonnements()->create([
            'offre' => 'pro', 'prix_ht' => 400000, 'tva' => 72000, 'prix_ttc' => 472000,
            'statut' => StatutAbonnement::Actif, 'debut_le' => today(), 'fin_le' => today()->addYear(),
        ]);
    }

    return $team;
}

function aipMembre(Team $team, RoleConformite $role): User
{
    $user = User::factory()->create();
    $acces = $role === RoleConformite::Responsable ? TeamRole::Owner : TeamRole::Member;

    $team->members()->attach($user, ['role' => $acces->value, 'role_conformite' => $role->value]);
    $user->switchTeam($team);

    return $user;
}

/** Une fiche validée ; avec des données sensibles par défaut (un déclencheur de l'art. 428). */
function aipFiche(Team $team, bool $sensibles = true): Traitement
{
    return Traitement::forceCreate([
        'team_id' => $team->id, 'nom' => 'Dossier patient '.uniqid(), 'finalite' => 'Suivi médical des patients',
        'donnees_sensibles' => $sensibles, 'transfert_hors_benin' => false,
        'formalite' => 'autorisation', 'etape' => EtapeFiche::Validee->value, 'version' => 1,
    ]);
}

function aipOuvrir(User $user, Team $team, ?Traitement $fiche = null): Aipd
{
    return AnalysesImpact::creer($user, $team, ($fiche ?? aipFiche($team))->id)->fresh(['team', 'traitement', 'risques']);
}

/** Une AIPD complète, prête à être terminée (sans risque résiduel élevé). */
function aipComplete(User $dpo, Team $team): Aipd
{
    $aipd = aipOuvrir($dpo, $team);

    AnalysesImpact::enregistrer($aipd, ['description' => 'Suivi médical', 'necessite' => 'Données limitées au suivi.']);
    AnalysesImpact::ajouterRisque($aipd, ['libelle' => 'Accès illégitime', 'gravite' => 4, 'vraisemblance' => 3, 'gravite_residuelle' => 4, 'vraisemblance_residuelle' => 1]);
    AnalysesImpact::donnerAvis($dpo, $aipd->fresh('team'), 'Mesures suffisantes.');

    return $aipd->fresh(['team', 'traitement', 'risques']);
}

// ---------- L'offre (page Tarifs) ----------

test("sans l'offre Pro, le module est fermé : la page l'explique, l'ouverture est refusée", function () {
    $team = aipOrganisation(pro: false);
    $dpo = aipMembre($team, RoleConformite::Dpo);
    $fiche = aipFiche($team);

    $this->actingAs($dpo)->get("/{$team->slug}/analyses-impact")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('moduleActif', false));

    $this->actingAs($dpo)->post("/{$team->slug}/analyses-impact", ['traitement_id' => $fiche->id])
        ->assertForbidden();

    expect(Aipd::count())->toBe(0);
});

test("le lien « Analyses d'impact » n'apparaît dans le menu qu'avec l'offre Pro", function () {
    $pro = aipOrganisation();
    $essai = aipOrganisation(pro: false);

    $cles = fn (Team $t) => collect(EspaceOrganisation::menu(aipMembre($t, RoleConformite::Lecteur), $t))->pluck('cle')->all();

    expect($cles($pro))->toContain('aipd')
        ->and($cles($essai))->not->toContain('aipd');
});

// ---------- L'ouverture ----------

test("l'AIPD s'ouvre pré-remplie à partir de la fiche, une seule à la fois", function () {
    $team = aipOrganisation();
    $dpo = aipMembre($team, RoleConformite::Dpo);
    $fiche = aipFiche($team);

    $aipd = aipOuvrir($dpo, $team, $fiche);

    expect($aipd->declencheurs)->toBe(['sensibles_grande_echelle'])
        ->and($aipd->description)->toBe('Suivi médical des patients')
        ->and($aipd->version_fiche)->toBe(1)
        ->and(fn () => AnalysesImpact::creer($dpo, $team, $fiche->id))->toThrow(ValidationException::class);
});

test("on ne peut pas ouvrir une AIPD sur la fiche d'une autre organisation", function () {
    $team = aipOrganisation();
    $dpo = aipMembre($team, RoleConformite::Dpo);
    $etrangere = aipFiche(aipOrganisation());

    expect(fn () => AnalysesImpact::creer($dpo, $team, $etrangere->id))->toThrow(ValidationException::class);
});

test('seules les cases connues des listes sont enregistrées', function () {
    $team = aipOrganisation();
    $aipd = aipOuvrir(aipMembre($team, RoleConformite::Dpo), $team);

    AnalysesImpact::enregistrer($aipd, [
        'declencheurs' => ['surveillance_lieux_publics', 'case_inventee'],
        'conception' => ['minimisation', 'autre_invention'],
    ]);

    expect($aipd->fresh()->declencheurs)->toBe(['surveillance_lieux_publics'])
        ->and($aipd->fresh()->conception)->toBe(['minimisation']);
});

// ---------- La grille et la consultation préalable (art. 429) ----------

test('un risque résiduel non noté reste élevé ; noté bas, la consultation n\'est plus requise', function () {
    $team = aipOrganisation();
    $aipd = aipOuvrir(aipMembre($team, RoleConformite::Dpo), $team);

    AnalysesImpact::ajouterRisque($aipd, ['libelle' => 'Fuite', 'gravite' => 4, 'vraisemblance' => 3]);
    expect(AnalysesImpact::consultationRequise($aipd->fresh('risques')))->toBeTrue();

    $aipd->risques()->first()->update(['gravite_residuelle' => 4, 'vraisemblance_residuelle' => 1]);
    expect(AnalysesImpact::consultationRequise($aipd->fresh('risques')))->toBeFalse();
});

test('un niveau hors de 1 à 4 est refusé', function () {
    $team = aipOrganisation();
    $aipd = aipOuvrir(aipMembre($team, RoleConformite::Dpo), $team);

    expect(fn () => AnalysesImpact::ajouterRisque($aipd, ['libelle' => 'X', 'gravite' => 5, 'vraisemblance' => 1]))
        ->toThrow(ValidationException::class);
});

test("la consultation : réponse sous 8 semaines, 14 après une seule prorogation", function () {
    $team = aipOrganisation();
    $aipd = aipOuvrir(aipMembre($team, RoleConformite::Dpo), $team);

    AnalysesImpact::deposerConsultation($aipd, '2026-01-01');
    expect(AnalysesImpact::echeanceConsultation($aipd->fresh())->format('d/m/Y'))->toBe('26/02/2026');

    AnalysesImpact::prorogerConsultation($aipd->fresh());
    expect(AnalysesImpact::echeanceConsultation($aipd->fresh())->format('d/m/Y'))->toBe('09/04/2026')
        ->and(fn () => AnalysesImpact::prorogerConsultation($aipd->fresh()))->toThrow(ValidationException::class)
        ->and(fn () => AnalysesImpact::enregistrerReponse($aipd->fresh(), '2025-12-01', 'Avis'))->toThrow(ValidationException::class);
});

// ---------- L'avis du DPO et la clôture ----------

test("seul le DPO peut donner l'avis du DPO", function () {
    $team = aipOrganisation();
    $dpo = aipMembre($team, RoleConformite::Dpo);
    $responsable = aipMembre($team, RoleConformite::Responsable);
    $aipd = aipOuvrir($dpo, $team);

    expect(fn () => AnalysesImpact::donnerAvis($responsable, $aipd, 'Avis'))->toThrow(ValidationException::class);

    AnalysesImpact::donnerAvis($dpo, $aipd, 'Avis favorable.');

    expect($aipd->fresh()->avis_dpo_par)->toBe($dpo->id);
});

test("on ne termine qu'une AIPD complète ; elle est ensuite figée, avec un réexamen dans 3 ans", function () {
    $team = aipOrganisation();
    $dpo = aipMembre($team, RoleConformite::Dpo);

    $vide = aipOuvrir($dpo, $team);
        // La description est déjà pré-remplie avec la finalité de la fiche : il manque 3 choses
    expect(AnalysesImpact::manques($vide))->toBe([
        'la nécessité et la proportionnalité',
        'au moins un risque évalué',
        "l'avis du DPO",
    ])
        ->and(fn () => AnalysesImpact::terminer($vide))->toThrow(ValidationException::class);

    $aipd = aipComplete($dpo, $team);
    AnalysesImpact::terminer($aipd);
    $aipd = $aipd->fresh();

    expect($aipd->statut)->toBe('terminee')
        ->and($aipd->reexamen_le->format('Y-m-d'))->toBe(today()->addYears(3)->format('Y-m-d'))
        ->and(fn () => AnalysesImpact::enregistrer($aipd, ['description' => 'X']))->toThrow(ValidationException::class);
});

test('une AIPD terminée doit être réexaminée quand la fiche change', function () {
    $team = aipOrganisation();
    $dpo = aipMembre($team, RoleConformite::Dpo);
    $aipd = aipComplete($dpo, $team);
    AnalysesImpact::terminer($aipd);

    expect(AnalysesImpact::aReexaminer($aipd->fresh('traitement')))->toBeFalse();

    $aipd->traitement->forceFill(['version' => 2])->save();

    expect(AnalysesImpact::aReexaminer($aipd->fresh('traitement')))->toBeTrue();
});

// ---------- Les droits ----------

test('le lecteur voit une AIPD mais ne peut pas la modifier', function () {
    $team = aipOrganisation();
    $lecteur = aipMembre($team, RoleConformite::Lecteur);
    $aipd = aipOuvrir(aipMembre($team, RoleConformite::Dpo), $team);

    $this->actingAs($lecteur)->get("/{$team->slug}/analyses-impact/{$aipd->id}")->assertOk();

    $this->actingAs($lecteur)->post("/{$team->slug}/analyses-impact/{$aipd->id}/action", [
        'action' => 'enregistrer', 'description' => 'Piratage',
    ])->assertForbidden();
});

test("l'AIPD d'une autre organisation est introuvable", function () {
    $team = aipOrganisation();
    $dpo = aipMembre($team, RoleConformite::Dpo);
    $autre = aipOrganisation();
    $aipd = aipOuvrir(aipMembre($autre, RoleConformite::Dpo), $autre);

    $this->actingAs($dpo)->get("/{$team->slug}/analyses-impact/{$aipd->id}")->assertNotFound();
});

// ---------- Le registre et le tableau de bord (§3.1 et §3.12) ----------

test('une fiche sensible sans AIPD terminée est signalée sur la fiche et au tableau de bord', function () {
    $team = aipOrganisation();
    $dpo = aipMembre($team, RoleConformite::Dpo);
    $fiche = aipFiche($team);
    aipFiche($team, sensibles: false);

    expect(AnalysesImpact::manquantePour($fiche))->toBeTrue();

    $this->actingAs($dpo)->get("/{$team->slug}/registre/{$fiche->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('analyseImpact.manquante', true));

    $actions = collect(TableauOrganisation::pour($dpo, $team)['actions']);

    expect($actions->pluck('titre')->implode(' '))->toContain("1 analyse d'impact manquante");
});