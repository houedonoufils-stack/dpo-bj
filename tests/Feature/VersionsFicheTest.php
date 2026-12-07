<?php

use App\Enums\BaseLegale;
use App\Enums\EtapeFiche;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\TraitementVersion;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
});

/** Une clinique avec responsable, DPO, référent et lecteur. */
function verOrganisation(): array
{
    $organisation = Team::factory()->create(['name' => 'Clinique Versions']);
    $m = [];

    foreach (['responsable' => TeamRole::Owner, 'dpo' => TeamRole::Member, 'referent' => TeamRole::Member, 'lecteur' => TeamRole::Member] as $role => $acces) {
        $m[$role] = User::factory()->create();
        $organisation->members()->attach($m[$role], ['role' => $acces->value, 'role_conformite' => $role]);
    }

    return [$organisation, $m];
}

/** Une fiche complète, à l'étape voulue. */
function verFiche(Team $organisation, User $referent, EtapeFiche $etape = EtapeFiche::AValider): Traitement
{
    return Traitement::forceCreate([
        'team_id' => $organisation->id,
        'nom' => 'Vidéosurveillance',
        'etape' => $etape->value,
        'confie_a' => $referent->id,
        'version' => 1,
        'service' => 'Sécurité',
        'finalite' => 'Sécurité des locaux',
        'base_legale' => BaseLegale::cases()[0]->value,
        'personnes_concernees' => 'Visiteurs et salariés',
        'volume' => '200',
        'categories_donnees' => 'Images',
        'destinataires' => 'Agent de sécurité',
        'sous_traitants' => 'Aucun',
        'duree_conservation' => '30 jours',
        'mesures_securite' => 'Accès restreint',
        'service_droits' => 'Direction',
    ])->refresh();
}

/** Clique sur un bouton du circuit. */
/** Clique sur un bouton du circuit. */
function verAction($test, User $user, Traitement $fiche, string $action): void
{
    $donnees = ['action' => $action];

    if ($action === 'rouvrir') {
        $donnees += ['type_modification' => 'modification', 'commentaire' => 'Mise à jour de la fiche'];
    }

    $test->actingAs($user)->post(route('registre.circuit', [
        'current_team' => $fiche->team->slug,
        'traitement' => $fiche->id,
    ]), $donnees)->assertSessionHasNoErrors();
}
/** Signe la v1, rouvre, change la durée, puis repasse tout le circuit et signe la v2. */
function verDeuxVersions($test, Traitement $fiche, array $m): Traitement
{
    verAction($test, $m['responsable'], $fiche, 'valider');
    verAction($test, $m['responsable'], $fiche, 'rouvrir');

    $fiche->refresh()->forceFill(['duree_conservation' => '15 jours'])->save();

    verAction($test, $m['referent'], $fiche->refresh(), 'envoyer');
    verAction($test, $m['dpo'], $fiche->refresh(), 'verifier');
    verAction($test, $m['responsable'], $fiche->refresh(), 'valider');

    return $fiche->refresh();
}

test('la signature garde une copie figée de la fiche', function () {
    [$organisation, $m] = verOrganisation();
    $fiche = verFiche($organisation, $m['referent']);

    verAction($this, $m['responsable'], $fiche, 'valider');

    $version = $fiche->versions()->first();
    expect($fiche->versions()->count())->toBe(1);
    expect($version->version)->toBe(1);
    expect($version->valide_par)->toBe($m['responsable']->id);
    expect($version->contenu['duree_conservation'])->toBe('30 jours');
    expect($version->contenu)->not->toHaveKey('etape');
});

test("envoyer et vérifier ne créent pas de version", function () {
    [$organisation, $m] = verOrganisation();
    $fiche = verFiche($organisation, $m['referent'], EtapeFiche::Brouillon);

    verAction($this, $m['referent'], $fiche, 'envoyer');
    verAction($this, $m['dpo'], $fiche->refresh(), 'verifier');

    expect($fiche->versions()->count())->toBe(0);
});

test("une nouvelle version ne modifie jamais l'ancienne copie", function () {
    [$organisation, $m] = verOrganisation();
    $fiche = verDeuxVersions($this, verFiche($organisation, $m['referent']), $m);

    expect($fiche->version)->toBe(2);
    expect($fiche->versions()->where('version', 1)->first()->contenu['duree_conservation'])->toBe('30 jours');
    expect($fiche->versions()->where('version', 2)->first()->contenu['duree_conservation'])->toBe('15 jours');
});

test('la page des versions montre les changements, la plus récente en premier', function () {
    [$organisation, $m] = verOrganisation();
    $fiche = verDeuxVersions($this, verFiche($organisation, $m['referent']), $m);

    $this->actingAs($m['lecteur'])
        ->get(route('registre.versions', ['current_team' => $organisation->slug, 'traitement' => $fiche->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('registre/versions')
            ->has('versions', 2)
            ->where('versions.0.version', 2)
            ->where('versions.0.changements.0.champ', 'duree_conservation')
            ->where('versions.0.changements.0.avant', '30 jours')
            ->where('versions.0.changements.0.apres', '15 jours')
            ->where('enCours', null));
});

test('une fiche rouverte montre ce qui a changé depuis la dernière signature', function () {
    [$organisation, $m] = verOrganisation();
    $fiche = verFiche($organisation, $m['referent']);
    verAction($this, $m['responsable'], $fiche, 'valider');
    verAction($this, $m['responsable'], $fiche, 'rouvrir');
    $fiche->refresh()->forceFill(['finalite' => 'Sécurité des locaux et des parkings'])->save();

    $this->actingAs($m['dpo'])
        ->get(route('registre.versions', ['current_team' => $organisation->slug, 'traitement' => $fiche->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('enCours', 1)
            ->where('enCours.0.champ', 'finalite'));
});

test('on peut lire le contenu complet d\'une ancienne version', function () {
    [$organisation, $m] = verOrganisation();
    $fiche = verDeuxVersions($this, verFiche($organisation, $m['referent']), $m);

    $this->actingAs($m['referent'])
        ->get(route('registre.versions', ['current_team' => $organisation->slug, 'traitement' => $fiche->id, 'v' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('lecture.version', 1)
            ->where('lecture.champs', fn ($champs) => collect($champs)->contains(
                fn ($c) => $c['libelle'] === 'Durée de conservation' && $c['valeur'] === '30 jours'
            )));
});

test("les versions d'une autre organisation restent invisibles", function () {
    [$organisation, $m] = verOrganisation();
    [$autre, $mAutre] = verOrganisation();
    $ficheAutre = verFiche($autre, $mAutre['referent']);

    $this->actingAs($m['responsable'])
        ->get(route('registre.versions', ['current_team' => $organisation->slug, 'traitement' => $ficheAutre->id]))
        ->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get(route('registre.versions', ['current_team' => $organisation->slug, 'traitement' => $ficheAutre->id]))
        ->assertForbidden();
});

test('la comparaison ignore les faux changements et rend les valeurs lisibles', function () {
    $avant = ['service' => null, 'donnees_sensibles' => false, 'volume' => '200'];
    $apres = ['service' => '', 'donnees_sensibles' => true, 'volume' => '200'];

    $changements = TraitementVersion::differences($avant, $apres);

    expect($changements)->toHaveCount(1);
    expect($changements[0]['champ'])->toBe('donnees_sensibles');
    expect($changements[0]['avant'])->toBe('Non');
    expect($changements[0]['apres'])->toBe('Oui');
});