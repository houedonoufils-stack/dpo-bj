<?php

use App\Enums\EtapeFiche;
use App\Enums\RoleConformite;
use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Models\Violation;
use App\Notifications\AlerteSitael;
use App\Support\EspaceOrganisation;
use App\Support\TableauOrganisation;
use App\Support\Violations;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

// ---------- Aides (préfixe vio) ----------

/** Une organisation, avec l'offre Pro (le module) ou sans abonnement (essai). */
function vioOrganisation(bool $pro = true): Team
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

function vioMembre(Team $team, RoleConformite $role): User
{
    $user = User::factory()->create();
    $acces = $role === RoleConformite::Responsable ? TeamRole::Owner : TeamRole::Member;

    $team->members()->attach($user, ['role' => $acces->value, 'role_conformite' => $role->value]);
    $user->switchTeam($team);

    return $user;
}

function vioFiche(Team $team): Traitement
{
    return Traitement::forceCreate([
        'team_id' => $team->id, 'nom' => 'Fiche '.uniqid(), 'finalite' => 'Test',
        'donnees_sensibles' => false, 'transfert_hors_benin' => false,
        'formalite' => 'declaration', 'etape' => EtapeFiche::Validee->value, 'version' => 1,
    ]);
}

/** L'heure du Bénin, il y a $heures heures, au format d'un champ datetime-local. */
function vioIlYa(int $heures): string
{
    return now()->timezone('Africa/Porto-Novo')->subHours($heures)->format('Y-m-d\TH:i');
}

function vioDeclarer(User $user, Team $team, int $heuresAvant = 1, string $titre = 'Ordinateur portable volé'): Violation
{
    return Violations::declarer($user, $team, $titre, vioIlYa($heuresAvant), null);
}

// ---------- L'offre (page Tarifs) ----------

test("sans l'offre Pro, le module est fermé : la page l'explique, la déclaration est refusée", function () {
    $team = vioOrganisation(pro: false);
    $dpo = vioMembre($team, RoleConformite::Dpo);

    $this->actingAs($dpo)->get("/{$team->slug}/violations")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('moduleActif', false));

    $this->actingAs($dpo)->post("/{$team->slug}/violations", ['titre' => 'X', 'decouverte_le' => vioIlYa(1)])
        ->assertForbidden();

    expect(Violation::count())->toBe(0);
});

test("le lien Violations n'apparaît dans le menu qu'avec l'offre Pro", function () {
    $pro = vioOrganisation();
    $essai = vioOrganisation(pro: false);

    $cles = fn (Team $t) => collect(EspaceOrganisation::menu(vioMembre($t, RoleConformite::Lecteur), $t))->pluck('cle')->all();

    expect($cles($pro))->toContain('violations')
        ->and($cles($essai))->not->toContain('violations');
});

// ---------- La déclaration ----------

test('un référent déclare depuis le terrain : un titre et l\'heure de découverte suffisent', function () {
    $team = vioOrganisation();
    $referent = vioMembre($team, RoleConformite::Referent);
    $fiche = vioFiche($team);

    $this->actingAs($referent)->post("/{$team->slug}/violations", [
        'titre' => 'E-mail envoyé au mauvais destinataire',
        'decouverte_le' => vioIlYa(2),
        'fiches' => [$fiche->id],
    ])->assertRedirect();

    $violation = Violation::firstOrFail();

    expect($violation->statut)->toBe('ouverte')
        ->and($violation->declaree_par)->toBe($referent->id)
        ->and($violation->traitements)->toHaveCount(1)
        ->and($violation->evenements->first()->type)->toBe('decouverte');
});

test("une fiche d'une autre organisation n'est pas reliée à la violation", function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    $etrangere = vioFiche(vioOrganisation());

    $violation = Violations::declarer($dpo, $team, 'Test', vioIlYa(1), null, [$etrangere->id]);

    expect($violation->traitements)->toHaveCount(0);
});

test("une découverte dans le futur est refusée", function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);

    expect(fn () => Violations::declarer($dpo, $team, 'Test', now()->timezone('Africa/Porto-Novo')->addDay()->format('Y-m-d\TH:i'), null))
        ->toThrow(ValidationException::class);
});

// ---------- L'alerte immédiate du DPO ----------

test('la déclaration alerte tout de suite le DPO et le responsable, sans donnée personnelle', function () {
    Notification::fake();

    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    $responsable = vioMembre($team, RoleConformite::Responsable);
    $lecteur = vioMembre($team, RoleConformite::Lecteur);
    $referent = vioMembre($team, RoleConformite::Referent);

    vioDeclarer($referent, $team, titre: 'Dossier du patient Koffi perdu');

    Notification::assertSentTo([$dpo, $responsable], AlerteSitael::class);
    Notification::assertNotSentTo([$lecteur, $referent], AlerteSitael::class);

    // Le titre (qui peut contenir un nom) n'est pas dans l'alerte
    Notification::assertSentTo($dpo, AlerteSitael::class, fn ($n) => ! str_contains(serialize($n), 'Koffi'));
});

// ---------- Le compte à rebours de 72 h ----------

test('le compte à rebours : en cours, alerte à moins de 24 h, dépassé après 72 h, arrêté à la notification', function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    $v = vioDeclarer($dpo, $team, 0)->fresh();
    $a = fn (int $heures) => Violations::compteARebours($v, $v->decouverte_le->copy()->addHours($heures));

    expect($a(10)['etat'])->toBe('en_cours')
        ->and($a(10)['heures'])->toBe(62)
        ->and($a(50)['etat'])->toBe('alerte')
        ->and($a(73)['etat'])->toBe('depasse');

    Violations::notifierApdp($dpo, $v, vioIlYa(0), 'APDP-V-1');

    expect(Violations::compteARebours($v->fresh())['etat'])->toBe('notifiee');
});

// ---------- Les droits ----------

test('le lecteur voit la violation mais ne peut pas la qualifier', function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    $lecteur = vioMembre($team, RoleConformite::Lecteur);
    $v = vioDeclarer($dpo, $team);

    $this->actingAs($lecteur)->get("/{$team->slug}/violations/{$v->id}")->assertOk();

    $this->actingAs($lecteur)->post("/{$team->slug}/violations/{$v->id}/action", [
        'action' => 'qualifier', 'nature' => 'confidentialite', 'niveau_risque' => 'risque',
    ])->assertForbidden();
});

test("la violation d'une autre organisation est introuvable", function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    $autre = vioOrganisation();
    $v = vioDeclarer(vioMembre($autre, RoleConformite::Dpo), $autre);

    $this->actingAs($dpo)->get("/{$team->slug}/violations/{$v->id}")->assertNotFound();
});

// ---------- Les notifications et la clôture ----------

test('la notification ne peut pas précéder la découverte, ni être enregistrée deux fois', function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    $v = vioDeclarer($dpo, $team, 5);

    expect(fn () => Violations::notifierApdp($dpo, $v->fresh(), vioIlYa(10), null))->toThrow(ValidationException::class);

    Violations::notifierApdp($dpo, $v->fresh(), vioIlYa(1), null);

    expect(fn () => Violations::notifierApdp($dpo, $v->fresh(), vioIlYa(0), null))->toThrow(ValidationException::class);
});

test('la clôture exige qualification, notification APDP, information ou dispense justifiée, et retour d\'expérience', function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    $v = vioDeclarer($dpo, $team, 3);

    // Rien n'est fait : clôture refusée
    expect(fn () => Violations::cloturer($dpo, $v->fresh(), 'RAS'))->toThrow(ValidationException::class);

    Violations::qualifier($dpo, $v->fresh(), ['nature' => 'confidentialite', 'niveau_risque' => 'risque_eleve']);
    Violations::notifierApdp($dpo, $v->fresh(), vioIlYa(1), null);

    // Risque élevé : il faut informer les personnes ou justifier la dispense
    expect(Violations::personnesAInformer($v->fresh()))->toBeTrue()
        ->and(fn () => Violations::dispenser($dpo, $v->fresh(), 'donnees_chiffrees', ''))->toThrow(ValidationException::class);

    Violations::dispenser($dpo, $v->fresh(), 'donnees_chiffrees', 'Disque chiffré, clé non compromise.');

    // Retour d'expérience obligatoire
    expect(fn () => Violations::cloturer($dpo, $v->fresh(), ''))->toThrow(ValidationException::class);

    Violations::cloturer($dpo, $v->fresh(), 'Chiffrement de tous les portables.');

    $v = $v->fresh();

           $etapes = $v->evenements->pluck('type');

    // La chronologie est triée par date réelle : la notification (il y a 1 h) passe avant la qualification (maintenant)
    expect($v->statut)->toBe('cloturee')
        ->and($etapes->all())->toEqualCanonicalizing(['decouverte', 'qualification', 'notification_apdp', 'dispense', 'cloture'])
        ->and($etapes->first())->toBe('decouverte')
        ->and($etapes->last())->toBe('cloture')
        ->and($etapes->search('notification_apdp'))->toBeLessThan($etapes->search('qualification'));
});

// ---------- Le modèle de notification ----------

test("le modèle pour l'APDP est pré-rempli, marqué provisoire, et demande la raison du retard après 72 h", function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);

    $aTemps = vioDeclarer($dpo, $team, 2);
    $enRetard = vioDeclarer($dpo, $team, 80);

    $texte = Violations::modeleApdp($aTemps->fresh()->load('team', 'traitements'));

    expect($texte)->toContain('MODÈLE PROVISOIRE')
        ->toContain($team->name)
        ->toContain('[à compléter]')
        ->not->toContain('Raison du délai')
        ->and(Violations::modeleApdp($enRetard->fresh()->load('team', 'traitements')))->toContain('Raison du délai');
});

// ---------- Le tableau de bord (§3.12) ----------

test('le tableau de bord du DPO affiche en tête les violations en cours', function () {
    $team = vioOrganisation();
    $dpo = vioMembre($team, RoleConformite::Dpo);
    vioDeclarer($dpo, $team, 80);

    $actions = TableauOrganisation::pour($dpo, $team)['actions'];

    expect($actions[0]['lien'])->toBe("/{$team->slug}/violations")
        ->and($actions[0]['texte'])->toContain('72 h');
});