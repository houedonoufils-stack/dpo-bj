<?php

use App\Enums\EtapeFiche;
use App\Enums\RoleConformite;
use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Abonnement;
use App\Models\Formalite;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Support\Formalites;
use Illuminate\Validation\ValidationException;

// ---------- Aides (préfixe lf) ----------

function lfOrganisation(): Team
{
    return Team::factory()->create(['essai_jusqu_au' => now()->addDays(15)]);
}

function lfDpo(Team $team): User
{
    $user = User::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Member->value, 'role_conformite' => RoleConformite::Dpo->value]);
    $user->switchTeam($team);

    return $user;
}

/** Un abonnement payé, en cours jusqu'à $finLe. */
/** Un abonnement payé à l'offre $offre, en cours jusqu'à $finLe (1 an d'abonnement). */
function lfAbonnement(Team $team, string $offre, ?string $finLe = null): void
{
    $prixHt = ['basic' => 50000, 'essentiel' => 100000, 'avance' => 200000, 'pro' => 400000][$offre];
    $fin = $finLe ? \Illuminate\Support\Carbon::parse($finLe) : today()->addYear();

    $team->abonnements()->create([
        'offre' => $offre,
        'prix_ht' => $prixHt,
        'tva' => (int) round($prixHt * 0.18),
        'prix_ttc' => (int) round($prixHt * 1.18),
        'statut' => StatutAbonnement::Actif,
        'debut_le' => $fin->copy()->subYear(),
        'fin_le' => $fin,
    ]);
}

/** Crée un dossier APDP (avec sa propre fiche validée) et le renvoie. */
function lfDossier(Team $team, User $dpo): Formalite
{
    $fiche = Traitement::forceCreate([
        'team_id' => $team->id,
        'nom' => 'Fiche '.uniqid(),
        'finalite' => 'Test',
        'donnees_sensibles' => false,
        'transfert_hors_benin' => false,
        'formalite' => 'declaration',
        'etape' => EtapeFiche::Validee->value,
        'version' => 1,
    ]);

    return Formalites::creer($dpo, $team, [$fiche->id], 'Dossier', 'declaration', 'declaration_simple');
}

/** Crée $nombre dossiers. */
function lfDossiers(Team $team, User $dpo, int $nombre): void
{
    for ($i = 0; $i < $nombre; $i++) {
        lfDossier($team, $dpo);
    }
}

// ---------- Le nombre de formulaires ----------

test("pendant l'essai : 1 formulaire APDP, le 2e est refusé", function () {
    $team = lfOrganisation();
    $dpo = lfDpo($team);

    lfDossier($team, $dpo);

    expect($team->maxFormulaires())->toBe(1)
        ->and($team->formulairesUtilises())->toBe(1)
        ->and($team->peutCreerFormulaire())->toBeFalse()
        ->and(fn () => lfDossier($team, $dpo))->toThrow(ValidationException::class);
});

test('un dossier refusé par l\'APDP ne compte pas', function () {
    $team = lfOrganisation();
    $dpo = lfDpo($team);

    lfDossier($team, $dpo)->update(['statut' => 'refuse']);

    expect($team->formulairesUtilises())->toBe(0)
        ->and($team->peutCreerFormulaire())->toBeTrue();
});

test('chaque offre a le nombre de formulaires de la page Tarifs', function (string $offre, ?int $max) {
    $team = lfOrganisation();
    lfAbonnement($team, $offre);

    expect($team->maxFormulaires())->toBe($max);
})->with([
    'Basic' => ['basic', 1],
    'Essentiel' => ['essentiel', 3],
    'Avancé' => ['avance', 5],
    'Pro' => ['pro', null],
]);

test("l'offre Essentiel permet 3 formulaires, pas 4", function () {
    $team = lfOrganisation();
    $dpo = lfDpo($team);
    lfAbonnement($team, 'essentiel');

    lfDossiers($team, $dpo, 3);

    expect($team->formulairesUtilises())->toBe(3)
        ->and(fn () => lfDossier($team, $dpo))->toThrow(ValidationException::class);
});

test("l'offre Pro n'a pas de limite de formulaires", function () {
    $team = lfOrganisation();
    $dpo = lfDpo($team);
    lfAbonnement($team, 'pro');

    lfDossiers($team, $dpo, 6);

    expect($team->formulairesUtilises())->toBe(6)
        ->and($team->peutCreerFormulaire())->toBeTrue();
});

test("au renouvellement, les dossiers de l'année passée ne comptent plus", function () {
    $team = lfOrganisation();
    $dpo = lfDpo($team);
    lfAbonnement($team, 'basic', now()->addMonths(6)->toDateString());

    // Un dossier d'il y a 8 mois : avant le début de l'année d'abonnement en cours (fin - 1 an)
    lfDossier($team, $dpo)->forceFill(['created_at' => now()->subMonths(8)])->save();

    expect($team->formulairesUtilises())->toBe(0)
        ->and($team->peutCreerFormulaire())->toBeTrue();
});

// ---------- Les modules de chaque offre ----------

test('les modules suivent la page Tarifs', function () {
    $essai = lfOrganisation();

    $basic = lfOrganisation();
    lfAbonnement($basic, 'basic');

    $avance = lfOrganisation();
    lfAbonnement($avance, 'avance');

    $pro = lfOrganisation();
    lfAbonnement($pro, 'pro');

    // Essai et Basic : aucun module réservé
    expect($essai->aModule('violations'))->toBeFalse()
        ->and($basic->aModule('injonctions'))->toBeFalse()

        // Avancé : injonctions, rapport annuel, formation, mais pas violations ni analyse d'impact
        ->and($avance->aModule('injonctions'))->toBeTrue()
        ->and($avance->aModule('rapport_annuel'))->toBeTrue()
        ->and($avance->aModule('formation'))->toBeTrue()
        ->and($avance->aModule('violations'))->toBeFalse()
        ->and($avance->aModule('audit_analyse_impact'))->toBeFalse()

        // Pro : tout
        ->and($pro->aModule('registre'))->toBeTrue()
        ->and($pro->aModule('violations'))->toBeTrue()
        ->and($pro->aModule('audit_analyse_impact'))->toBeTrue()
        ->and($pro->aModule('rapport_annuel'))->toBeTrue();
});

// ---------- Les pages ----------

test('la liste affiche le compteur, et « Nouveau dossier » renvoie à la liste quand la limite est atteinte', function () {
    $team = lfOrganisation();
    $dpo = lfDpo($team);
    lfDossier($team, $dpo);

    $this->actingAs($dpo)->get("/{$team->slug}/formalites")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('formulaires.utilises', 1)
            ->where('formulaires.max', 1)
            ->where('formulaires.peutCreer', false));

    $this->actingAs($dpo)->get("/{$team->slug}/formalites/nouveau")
        ->assertRedirect("/{$team->slug}/formalites");
});