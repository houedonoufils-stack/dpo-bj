<?php

use App\Enums\RoleConformite;
use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\ProcedureApdp;
use App\Models\Team;
use App\Models\User;
use App\Notifications\AlerteSitael;
use App\Support\EspaceOrganisation;
use App\Support\ProceduresApdp;
use App\Support\TableauOrganisation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

// ---------- Aides (préfixe pap) ----------

/** Une organisation avec une offre payée ($offre), ou en essai (null). */
function papOrganisation(?string $offre = 'avance'): Team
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

function papMembre(Team $team, RoleConformite $role): User
{
    $user = User::factory()->create();
    $acces = $role === RoleConformite::Responsable ? TeamRole::Owner : TeamRole::Member;

    $team->members()->attach($user, ['role' => $acces->value, 'role_conformite' => $role->value]);
    $user->switchTeam($team);

    return $user;
}

function papJour(int $joursAvant): string
{
    return today()->subDays($joursAvant)->toDateString();
}

function papEnregistrer(User $user, Team $team, array $donnees = []): ProcedureApdp
{
    return ProceduresApdp::enregistrer($user, $team, [
        'type' => 'mise_en_demeure',
        'objet' => "Mettre à jour la notice d'information",
        'recue_le' => papJour(1),
        'delai_jours' => 8,
        ...$donnees,
    ]);
}

// ---------- L'offre (page Tarifs) ----------

test("sans l'offre Avancé ou Pro, le module est fermé ; avec l'offre Avancé, il est ouvert", function () {
    $basic = papOrganisation('basic');
    $dpoBasic = papMembre($basic, RoleConformite::Dpo);

    $this->actingAs($dpoBasic)->get("/{$basic->slug}/controles-apdp")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('moduleActif', false));

    $this->actingAs($dpoBasic)->post("/{$basic->slug}/controles-apdp", ['type' => 'controle', 'objet' => 'X', 'recue_le' => papJour(0)])
        ->assertForbidden();

    $avance = papOrganisation('avance');
    $this->actingAs(papMembre($avance, RoleConformite::Dpo))->get("/{$avance->slug}/controles-apdp")
        ->assertInertia(fn ($page) => $page->where('moduleActif', true));
});

test("le lien « Contrôles APDP » n'apparaît dans le menu qu'avec l'offre Avancé ou Pro", function () {
    $cles = fn (Team $t) => collect(EspaceOrganisation::menu(papMembre($t, RoleConformite::Lecteur), $t))->pluck('cle')->all();

    expect($cles(papOrganisation('avance')))->toContain('controles')
        ->and($cles(papOrganisation('pro')))->toContain('controles')
        ->and($cles(papOrganisation('essentiel')))->not->toContain('controles')
        ->and($cles(papOrganisation(null)))->not->toContain('controles');
});

// ---------- Les délais du cahier ----------

test('une mise en demeure : 8 jours au plus (art. 452), échéance = réception + délai', function () {
    $team = papOrganisation();
    $dpo = papMembre($team, RoleConformite::Dpo);

    expect(fn () => papEnregistrer($dpo, $team, ['delai_jours' => 10]))->toThrow(ValidationException::class);

    $procedure = papEnregistrer($dpo, $team, ['recue_le' => '2026-12-01', 'delai_jours' => 8]);

    expect($procedure->echeance->format('Y-m-d'))->toBe('2026-12-09')
        ->and($procedure->evenements()->count())->toBe(1);
});

test("une injonction exige le délai écrit sur le courrier (art. 456)", function () {
    $team = papOrganisation();
    $dpo = papMembre($team, RoleConformite::Dpo);

    expect(fn () => papEnregistrer($dpo, $team, ['type' => 'injonction', 'delai_jours' => '']))->toThrow(ValidationException::class);

    expect(papEnregistrer($dpo, $team, ['type' => 'injonction', 'delai_jours' => 30])->delai_jours)->toBe(30);
});

test('les observations ont toujours 15 jours (art. 457 à 459), même si on saisit autre chose', function () {
    $team = papOrganisation();
    $procedure = papEnregistrer(papMembre($team, RoleConformite::Dpo), $team, ['type' => 'procedure_sanction', 'delai_jours' => 30]);

    expect($procedure->delai_jours)->toBe(15);
});

test("un contrôle s'enregistre sans délai, et n'a donc pas de compte à rebours", function () {
    $team = papOrganisation();
    $procedure = papEnregistrer(papMembre($team, RoleConformite::Dpo), $team, ['type' => 'controle', 'delai_jours' => '']);

    expect($procedure->echeance)->toBeNull()
        ->and(ProceduresApdp::compteARebours($procedure))->toBeNull();
});

test('le compte à rebours : en cours, alerte à 3 jours ou moins, dépassé après l\'échéance', function () {
    $team = papOrganisation();
    $procedure = papEnregistrer(papMembre($team, RoleConformite::Dpo), $team, ['recue_le' => '2026-12-01', 'delai_jours' => 8]);
    $le = fn (string $date) => ProceduresApdp::compteARebours($procedure, Carbon::parse($date));

    expect($le('2026-12-02')['etat'])->toBe('en_cours')
        ->and($le('2026-12-02')['jours'])->toBe(7)
        ->and($le('2026-12-06')['etat'])->toBe('alerte')
        ->and($le('2026-12-09')['etat'])->toBe('alerte')
        ->and($le('2026-12-10')['etat'])->toBe('depasse');
});

// ---------- Le suivi ----------

test('la réponse arrête le compte à rebours ; elle ne peut pas précéder la réception', function () {
    $team = papOrganisation();
    $dpo = papMembre($team, RoleConformite::Dpo);
    $procedure = papEnregistrer($dpo, $team, ['recue_le' => papJour(3)]);

    expect(fn () => ProceduresApdp::repondre($dpo, $procedure, papJour(5), 'Notice mise à jour'))->toThrow(ValidationException::class);

    ProceduresApdp::repondre($dpo, $procedure, papJour(1), 'Notice mise à jour et envoyée');
    $procedure = $procedure->fresh();

    expect($procedure->statut)->toBe('repondue')
        ->and(ProceduresApdp::compteARebours($procedure))->toBeNull();
});

test("clore exige l'issue ; la chronologie garde tout", function () {
    $team = papOrganisation();
    $dpo = papMembre($team, RoleConformite::Dpo);
    $procedure = papEnregistrer($dpo, $team);

    ProceduresApdp::noter($dpo, $procedure, "Appel de l'APDP pour préciser la demande");

    expect(fn () => ProceduresApdp::clore($dpo, $procedure, ''))->toThrow(ValidationException::class);

    ProceduresApdp::clore($dpo, $procedure, 'Mise en demeure levée');

    expect($procedure->fresh()->statut)->toBe('close')
        ->and($procedure->evenements()->pluck('type')->all())->toBe(['recue', 'note', 'close']);
});

// ---------- La procédure d'accueil et les droits ----------

test("la procédure d'accueil : le modèle par défaut, puis celle de l'organisation", function () {
    $team = papOrganisation();
    $dpo = papMembre($team, RoleConformite::Dpo);

    expect(ProceduresApdp::procedureAccueil($team))->toBe(config('procedures_apdp.modele_accueil'));

    $this->actingAs($dpo)->post("/{$team->slug}/controles-apdp/accueil", ['procedure_accueil' => 'Mme X accueille les agents.'])
        ->assertRedirect();

    expect(ProceduresApdp::procedureAccueil($team->fresh()))->toBe('Mme X accueille les agents.');
});

test("le lecteur voit la procédure d'accueil, mais ne peut ni la modifier ni enregistrer un courrier", function () {
    $team = papOrganisation();
    $lecteur = papMembre($team, RoleConformite::Lecteur);

    $this->actingAs($lecteur)->get("/{$team->slug}/controles-apdp")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('peutGerer', false)->whereNot('procedureAccueil', null));

    $this->actingAs($lecteur)->post("/{$team->slug}/controles-apdp/accueil", ['procedure_accueil' => 'Piraté'])->assertForbidden();
    $this->actingAs($lecteur)->post("/{$team->slug}/controles-apdp", ['type' => 'controle', 'objet' => 'X', 'recue_le' => papJour(0)])->assertForbidden();
});

test("la procédure d'une autre organisation est introuvable", function () {
    $team = papOrganisation();
    $autre = papOrganisation();
    $procedure = papEnregistrer(papMembre($autre, RoleConformite::Dpo), $autre);

    $this->actingAs(papMembre($team, RoleConformite::Dpo))->get("/{$team->slug}/controles-apdp/{$procedure->id}")->assertNotFound();
});

// ---------- Les alertes et le tableau de bord ----------

test("les alertes avant l'échéance et de dépassement partent une seule fois, au DPO et au responsable", function () {
    Notification::fake();

    $team = papOrganisation();
    $dpo = papMembre($team, RoleConformite::Dpo);
    $responsable = papMembre($team, RoleConformite::Responsable);
    $lecteur = papMembre($team, RoleConformite::Lecteur);

    // Reçue il y a 6 jours, délai 8 : échéance dans 2 jours → alerte
    $procedure = papEnregistrer($dpo, $team, ['recue_le' => papJour(6)]);

    $this->artisan('procedures-apdp:echeances')->assertSuccessful();
    $this->artisan('procedures-apdp:echeances')->assertSuccessful();

    Notification::assertSentTo([$dpo, $responsable], AlerteSitael::class);
    Notification::assertNotSentTo($lecteur, AlerteSitael::class);
    Notification::assertSentTimes(AlerteSitael::class, 2);

    // Échéance passée → dépassement, une seule fois
    $procedure->update(['recue_le' => papJour(10), 'echeance' => papJour(2)]);
    $this->artisan('procedures-apdp:echeances')->assertSuccessful();
    $this->artisan('procedures-apdp:echeances')->assertSuccessful();

    Notification::assertSentTimes(AlerteSitael::class, 4);
});

test('le tableau de bord du DPO affiche la demande de l\'APDP la plus urgente', function () {
    $team = papOrganisation();
    $dpo = papMembre($team, RoleConformite::Dpo);
    papEnregistrer($dpo, $team, ['type' => 'injonction', 'recue_le' => papJour(1), 'delai_jours' => 30]);
    $urgente = papEnregistrer($dpo, $team, ['recue_le' => papJour(1), 'delai_jours' => 8]);

    $carte = TableauOrganisation::pour($dpo, $team)['actions'][0];

    expect($carte['titre'])->toBe("2 demandes de l'APDP en attente de réponse")
        ->and($carte['lien'])->toBe("/{$team->slug}/controles-apdp/{$urgente->id}");
});