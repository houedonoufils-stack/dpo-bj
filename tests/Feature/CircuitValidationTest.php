<?php

use App\Enums\BaseLegale;
use App\Enums\EtapeFiche;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Notifications\AlerteSitael;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
});

/**
 * Une clinique avec : titulaire responsable, DPO, référent, lecteur.
 * Passer $avecDpo = false pour une organisation sans DPO.
 */
function cvOrganisation(bool $avecDpo = true): array
{
    $organisation = Team::factory()->create(['name' => 'Clinique Circuit']);

    $membres = ['responsable' => User::factory()->create()];
    $organisation->members()->attach($membres['responsable'], ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);

    $roles = $avecDpo ? ['dpo', 'referent', 'lecteur'] : ['referent', 'lecteur'];

    foreach ($roles as $role) {
        $membres[$role] = User::factory()->create();
        $organisation->members()->attach($membres[$role], ['role' => TeamRole::Member->value, 'role_conformite' => $role]);
    }

    return [$organisation, $membres];
}

/** Une fiche entièrement remplie, confiée au référent. */
function cvFiche(Team $organisation, User $referent, EtapeFiche $etape = EtapeFiche::Brouillon, bool $complete = true): Traitement
{
    $champs = $complete ? [
        'service' => 'RH',
        'finalite' => 'Gestion de la paie',
        'base_legale' => BaseLegale::cases()[0]->value,
        'personnes_concernees' => 'Salariés',
        'volume' => '40',
        'categories_donnees' => 'Identité, salaire',
        'destinataires' => 'Service RH',
        'sous_traitants' => 'Aucun',
        'duree_conservation' => '5 ans',
        'mesures_securite' => 'Accès par mot de passe',
        'service_droits' => 'Direction',
    ] : [];

    return Traitement::forceCreate([
        'team_id' => $organisation->id,
        'nom' => 'Paie du personnel',
        'etape' => $etape->value,
        'confie_a' => $referent->id,
        'version' => 1,
        ...$champs,
    ])->refresh();
}

/** Clique sur un bouton du circuit. */
/** Clique sur un bouton du circuit. */
function cvAction($test, User $user, Traitement $fiche, string $action, ?string $commentaire = null, ?string $type = null)
{
    return $test->actingAs($user)->post(route('registre.circuit', [
        'current_team' => $fiche->team->slug,
        'traitement' => $fiche->id,
    ]), array_filter(['action' => $action, 'commentaire' => $commentaire, 'type_modification' => $type]));
}

test('le référent envoie une fiche complète : elle passe à vérifier et le DPO est prévenu', function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent']);

    cvAction($this, $m['referent'], $fiche, 'envoyer')->assertRedirect()->assertSessionHasNoErrors();

    expect($fiche->refresh()->etape)->toBe(EtapeFiche::AVerifier);
    expect($fiche->evenements()->first()->action)->toBe('envoyee');
    Notification::assertSentTo($m['dpo'], AlerteSitael::class);
    Notification::assertNotSentTo($m['referent'], AlerteSitael::class);
});

test("une fiche incomplète ne peut pas être envoyée", function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], complete: false);

    cvAction($this, $m['referent'], $fiche, 'envoyer')->assertSessionHasErrors('action');

    expect($fiche->refresh()->etape)->toBe(EtapeFiche::Brouillon);
    expect($fiche->evenements()->count())->toBe(0);
});

test("sans DPO, la fiche part directement chez le responsable", function () {
    [$organisation, $m] = cvOrganisation(avecDpo: false);
    $fiche = cvFiche($organisation, $m['referent']);

    cvAction($this, $m['referent'], $fiche, 'envoyer');

    expect($fiche->refresh()->etape)->toBe(EtapeFiche::AValider);
    Notification::assertSentTo($m['responsable'], AlerteSitael::class);
});

test('le DPO vérifie : la fiche passe à valider et le responsable est prévenu', function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], EtapeFiche::AVerifier);

    cvAction($this, $m['dpo'], $fiche, 'verifier')->assertSessionHasNoErrors();

    expect($fiche->refresh()->etape)->toBe(EtapeFiche::AValider);
    Notification::assertSentTo($m['responsable'], AlerteSitael::class);
});

test('le responsable valide et signe : la signature est enregistrée et le référent prévenu', function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], EtapeFiche::AValider);

    cvAction($this, $m['responsable'], $fiche, 'valider')->assertSessionHasNoErrors();

    $fiche->refresh();
    expect($fiche->etape)->toBe(EtapeFiche::Validee);
    expect($fiche->valide_par)->toBe($m['responsable']->id);
    expect($fiche->valide_le)->not->toBeNull();
    Notification::assertSentTo($m['referent'], AlerteSitael::class);
});

test('renvoyer exige un commentaire, qui est gardé dans l\'historique', function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], EtapeFiche::AVerifier);

    cvAction($this, $m['dpo'], $fiche, 'renvoyer')->assertSessionHasErrors('commentaire');
    expect($fiche->refresh()->etape)->toBe(EtapeFiche::AVerifier);

    cvAction($this, $m['dpo'], $fiche, 'renvoyer', 'Préciser la durée de conservation.')->assertSessionHasNoErrors();

    expect($fiche->refresh()->etape)->toBe(EtapeFiche::Renvoyee);
    expect($fiche->evenements()->first()->commentaire)->toBe('Préciser la durée de conservation.');
    Notification::assertSentTo($m['referent'], AlerteSitael::class);
});

test("le référent et le lecteur ne peuvent ni vérifier ni valider", function () {
    [$organisation, $m] = cvOrganisation();
    $aVerifier = cvFiche($organisation, $m['referent'], EtapeFiche::AVerifier);
    $aValider = cvFiche($organisation, $m['referent'], EtapeFiche::AValider);

    foreach (['referent', 'lecteur'] as $role) {
        cvAction($this, $m[$role], $aVerifier, 'verifier')->assertSessionHasErrors('action');
        cvAction($this, $m[$role], $aValider, 'valider')->assertSessionHasErrors('action');
    }

    expect($aVerifier->refresh()->etape)->toBe(EtapeFiche::AVerifier);
    expect($aValider->refresh()->etape)->toBe(EtapeFiche::AValider);
});

test('le DPO ne peut pas signer à la place du responsable', function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], EtapeFiche::AValider);

    cvAction($this, $m['dpo'], $fiche, 'valider')->assertSessionHasErrors('action');

    expect($fiche->refresh()->etape)->toBe(EtapeFiche::AValider);
});

test('rouvrir une fiche validée crée une nouvelle version et efface la signature', function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], EtapeFiche::AValider);
    cvAction($this, $m['responsable'], $fiche, 'valider');

    cvAction($this, $m['responsable'], $fiche, 'rouvrir', 'Ajout de caméras sur le parking', 'extension')->assertSessionHasNoErrors();

    $fiche->refresh();
    expect($fiche->etape)->toBe(EtapeFiche::Brouillon);
    expect($fiche->version)->toBe(2);
    expect($fiche->valide_par)->toBeNull();
    expect($fiche->evenements()->count())->toBe(2);
});

test("une fiche validée ne peut pas être modifiée directement", function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], EtapeFiche::Validee);

    $this->actingAs($m['responsable'])
        ->patch(route('registre.update', ['current_team' => $organisation->slug, 'traitement' => $fiche->id]), [
            'nom' => 'Nom changé',
            'finalite' => $fiche->finalite,
        ])
        ->assertStatus(422);

    expect($fiche->refresh()->nom)->toBe('Paie du personnel');
});

test("on ne peut pas agir sur la fiche d'une autre organisation", function () {
    [$organisation, $m] = cvOrganisation();
    [$autre, $mAutre] = cvOrganisation();
    $ficheAutre = cvFiche($autre, $mAutre['referent'], EtapeFiche::AValider);

    $this->actingAs($m['responsable'])
        ->post(route('registre.circuit', ['current_team' => $organisation->slug, 'traitement' => $ficheAutre->id]), ['action' => 'valider'])
        ->assertNotFound();

    expect($ficheAutre->refresh()->etape)->toBe(EtapeFiche::AValider);
});

test('la page de la fiche envoie les boutons permis et l\'historique', function () {
    [$organisation, $m] = cvOrganisation();
    $fiche = cvFiche($organisation, $m['referent'], EtapeFiche::AVerifier);

    $this->actingAs($m['dpo'])
        ->get(route('registre.fiche', ['current_team' => $organisation->slug, 'traitement' => $fiche->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('registre/fiche')
            ->where('circuit.actions.0.cle', 'verifier')
            ->where('circuit.actions.1.cle', 'renvoyer')
            ->where('circuit.aUnDpo', true)
            ->has('circuit.historique', 0));
});