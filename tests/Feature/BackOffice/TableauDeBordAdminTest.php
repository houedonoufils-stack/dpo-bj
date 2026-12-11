<?php

use App\Enums\StatutAbonnement;
use App\Enums\StatutPaiement;
use App\Filament\Widgets\AbonnementsQuiExpirent;
use App\Filament\Widgets\EssaisARelancer;
use App\Models\Abonnement;
use App\Models\Formalite;
use App\Models\Paiement;
use App\Models\Team;
use App\Models\User;
use App\Models\Violation;
use App\Support\IndicateursPlateforme;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

// ---------- Aides (préfixe tb) ----------

function tbAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $admin;
}

function tbFormateur(): User
{
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    return $formateur;
}

function tbOrg(array $champs = []): Team
{
    $team = Team::factory()->create();
    $team->forceFill(array_merge(['is_personal' => false], $champs))->save();

    return $team->fresh();
}

function tbAbonnement(Team $team, string $debut, string $fin, StatutAbonnement $statut = StatutAbonnement::Actif, string $offre = 'avance'): Abonnement
{
    return $team->abonnements()->create([
        'offre' => $offre, 'prix_ht' => 200000, 'tva' => 36000, 'prix_ttc' => 236000,
        'statut' => $statut, 'debut_le' => $debut, 'fin_le' => $fin,
    ]);
}

function tbPaiement(Abonnement $abonnement, StatutPaiement $statut, ?string $payeLe, int $ttc = 236000): Paiement
{
    $paiement = new Paiement;
    $paiement->forceFill([
        'team_id' => $abonnement->team_id, 'abonnement_id' => $abonnement->id,
        'montant_ht' => (int) round($ttc / 1.18), 'tva' => $ttc - (int) round($ttc / 1.18), 'montant_ttc' => $ttc,
        'statut' => $statut, 'paye_le' => $payeLe,
    ])->save();

    return $paiement;
}

function tbViolation(Team $team, string $decouverte, ?string $notifiee = null, ?string $cloturee = null): Violation
{
    return Violation::query()->forceCreate([
        'team_id' => $team->id, 'titre' => 'Test', 'decouverte_le' => $decouverte,
        'notifiee_apdp_le' => $notifiee, 'cloturee_le' => $cloturee,
        'statut' => $cloturee ? 'cloturee' : 'ouverte',
    ]);
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00'));
});

// ---------- Les objectifs à 12 mois ----------

test("sans aucune donnée, les taux sont « pas encore mesurables » et non 0 %", function () {
    $o = IndicateursPlateforme::objectifs();

    expect($o['conversion_essai']['valeur'])->toBeNull()
        ->and($o['conversion_essai']['atteint'])->toBeNull()
        ->and($o['violations_72h']['valeur'])->toBeNull()
        ->and($o['delai_premier_plan_jours']['valeur'])->toBeNull()
        ->and($o['organisations_actives']['valeur'])->toBe(0);
});

test('une organisation active a un abonnement payé encore valable ; ni expirée, ni en attente, ni espace personnel', function () {
    tbAbonnement(tbOrg(), '2026-06-01', '2027-06-01');                                       // active
    tbAbonnement(tbOrg(), '2025-01-01', '2026-01-01');                                       // expirée
    tbAbonnement(tbOrg(), '2026-12-01', '2027-12-01', StatutAbonnement::EnAttente);          // pas payée
    tbAbonnement(tbOrg(['is_personal' => true]), '2026-06-01', '2027-06-01');                // espace personnel

    // Deux abonnements actifs pour la même organisation : elle ne compte qu'une fois
    $deux = tbOrg();
    tbAbonnement($deux, '2026-01-01', '2027-01-01');
    tbAbonnement($deux, '2027-01-02', '2028-01-02');

    expect(IndicateursPlateforme::objectifs()['organisations_actives']['valeur'])->toBe(2);
});

test("la conversion compte les essais terminés qui ont payé, pas les essais en cours", function () {
    $payee = tbOrg(['essai_jusqu_au' => '2026-11-01']);
    tbAbonnement($payee, '2026-11-01', '2027-11-01');
    tbOrg(['essai_jusqu_au' => '2026-11-15']);
    tbOrg(['essai_jusqu_au' => '2026-11-20']);
    tbOrg(['essai_jusqu_au' => '2026-12-01']);
    tbOrg(['essai_jusqu_au' => '2026-12-20']);   // essai en cours : ne compte pas

    $conversion = IndicateursPlateforme::objectifs()['conversion_essai'];

    expect($conversion['valeur'])->toBe(25)
        ->and($conversion['atteint'])->toBeTrue()
        ->and($conversion['detail'])->toBe('1 abonnées sur 4 essais terminés');
});

test("le délai moyen va de la création de l'organisation à la fin de l'onboarding", function () {
    tbOrg(['created_at' => '2026-12-01 08:00', 'onboarding_termine_le' => '2026-12-01 20:00']);  // 0,5 jour
    tbOrg(['created_at' => '2026-12-02 08:00', 'onboarding_termine_le' => '2026-12-03 20:00']);  // 1,5 jour
    tbOrg(['created_at' => '2026-12-05 08:00']);                                                  // pas terminé

    $delai = IndicateursPlateforme::objectifs()['delai_premier_plan_jours'];

    expect($delai['valeur'])->toBe(1.0)
        ->and($delai['atteint'])->toBeTrue();
});

test('les dossiers APDP sont comptés', function () {
    $team = tbOrg();

    foreach (range(1, 3) as $i) {
        Formalite::query()->forceCreate([
            'team_id' => $team->id, 'objet' => "Dossier {$i}", 'regime' => 'declaration',
            'categorie' => 'declaration_simple', 'statut' => 'brouillon',
        ]);
    }

    expect(IndicateursPlateforme::objectifs()['dossiers_apdp']['valeur'])->toBe(3);
});

test('les violations notifiées dans les 72 h, sur les violations notifiées seulement', function () {
    $team = tbOrg();
    tbViolation($team, '2026-11-01 10:00', '2026-11-03 10:00');   // 48 h : dans le délai
    tbViolation($team, '2026-11-10 10:00', '2026-11-13 18:00');   // 80 h : en retard
    tbViolation($team, '2026-12-09 10:00');                       // pas encore notifiée : ne compte pas

    $violations = IndicateursPlateforme::objectifs()['violations_72h'];

    expect($violations['valeur'])->toBe(50)
        ->and($violations['atteint'])->toBeFalse();
});

test('la résiliation : actives au 1er du mois et plus actives aujourd’hui sans avoir renouvelé', function () {
    tbAbonnement(tbOrg(), '2026-01-05', '2026-12-05');       // finie le 5 sans renouveler : résiliée

    $renouvelee = tbOrg();
    tbAbonnement($renouvelee, '2026-01-07', '2026-12-07');
    tbAbonnement($renouvelee, '2026-12-08', '2027-12-08');   // a renouvelé

    tbAbonnement(tbOrg(), '2026-03-01', '2027-03-01');       // toujours active
    tbAbonnement(tbOrg(), '2026-12-03', '2027-12-03');       // arrivée ce mois : ne compte pas

    $resiliation = IndicateursPlateforme::objectifs()['resiliation_mensuelle'];

    expect($resiliation['valeur'])->toBe(33)
        ->and($resiliation['atteint'])->toBeFalse()
        ->and($resiliation['detail'])->toBe('1 non renouvelées sur 3 actives au 1er du mois');
});

// ---------- L'activité ----------

test("l'encaissé ne compte que les paiements réussis, du mois et de l'année", function () {
    $abonnement = tbAbonnement(tbOrg(), '2026-01-01', '2027-01-01');
    tbPaiement($abonnement, StatutPaiement::Paye, '2026-12-05 10:00');                 // ce mois
    tbPaiement($abonnement, StatutPaiement::Paye, '2026-03-05 10:00', 472000);         // cette année
    tbPaiement($abonnement, StatutPaiement::Paye, '2025-12-05 10:00');                 // l'an dernier
    tbPaiement($abonnement, StatutPaiement::Refuse, null);                             // échoué

    $a = IndicateursPlateforme::activite();

    expect($a['mois']['ttc'])->toBe(236000)
        ->and($a['mois']['nombre'])->toBe(1)
        ->and($a['annee']['ttc'])->toBe(708000)
        ->and($a['annee']['nombre'])->toBe(2);
});

test('les essais en cours, ceux qui finissent dans 3 jours, et les violations en cours', function () {
    tbOrg(['essai_jusqu_au' => '2026-12-12 12:00']);                    // finit dans 2 jours
    tbOrg(['essai_jusqu_au' => '2026-12-20 12:00']);                    // finit plus tard
    tbOrg(['essai_jusqu_au' => '2026-12-01 12:00']);                    // terminé
    $payee = tbOrg(['essai_jusqu_au' => '2026-12-15 12:00']);
    tbAbonnement($payee, '2026-12-05', '2027-12-05');                   // en essai mais déjà payée : pas un essai

    $team = tbOrg();
    tbViolation($team, '2026-12-09 10:00');
    tbViolation($team, '2026-11-01 10:00', '2026-11-02 10:00', '2026-11-10 10:00');   // clôturée

    $a = IndicateursPlateforme::activite();

    expect($a['essais_en_cours'])->toBe(2)
        ->and($a['essais_bientot_finis'])->toBe(1)
        ->and($a['violations_en_cours'])->toBe(1);
});

// ---------- Les tableaux ----------

test('les essais à relancer : seulement ceux qui finissent dans les 3 jours', function () {
    $bientot = tbOrg(['essai_jusqu_au' => '2026-12-12 12:00']);
    $plusTard = tbOrg(['essai_jusqu_au' => '2026-12-20 12:00']);

    $this->actingAs(tbAdmin());

    Livewire::test(EssaisARelancer::class)
        ->assertCanSeeTableRecords([$bientot])
        ->assertCanNotSeeTableRecords([$plusTard]);
});

test("les abonnements qui expirent : pas ceux déjà renouvelés", function () {
    $aRelancer = tbOrg();
    tbAbonnement($aRelancer, '2026-01-01', '2026-12-28');

    $renouvelee = tbOrg();
    tbAbonnement($renouvelee, '2026-01-01', '2026-12-28');
    tbAbonnement($renouvelee, '2026-12-29', '2027-12-29');

    $tranquille = tbOrg();
    tbAbonnement($tranquille, '2026-06-01', '2027-06-01');

    $this->actingAs(tbAdmin());

    Livewire::test(AbonnementsQuiExpirent::class)
        ->assertCanSeeTableRecords([$aRelancer])
        ->assertCanNotSeeTableRecords([$renouvelee, $tranquille]);
});

// ---------- Qui voit quoi ----------

test("l'admin voit la vue globale ; le formateur ne voit jamais les chiffres de l'entreprise", function () {
    $this->actingAs(tbAdmin())->get('/admin')
        ->assertOk()
        ->assertSee('Objectifs à 12 mois')
        ->assertSee('Activité');

    $this->actingAs(tbFormateur())->get('/admin')
        ->assertOk()
        ->assertDontSee('Objectifs à 12 mois')
        ->assertDontSee('Encaissé ce mois');
});