<?php

use App\Enums\BaseLegale;
use App\Enums\EtapeFiche;
use App\Enums\TeamRole;
use App\Models\EngagementConformite;
use App\Models\Tache;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Notifications\AlerteSitael;
use App\Support\ModificationSubstantielle;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
});

/** Une clinique : responsable, (DPO), référent, lecteur. */
function msOrganisation(bool $avecDpo = true): array
{
    $organisation = Team::factory()->create(['name' => 'Clinique Engagements']);
    $roles = $avecDpo ? ['responsable', 'dpo', 'referent', 'lecteur'] : ['responsable', 'referent', 'lecteur'];
    $m = [];

    foreach ($roles as $role) {
        $m[$role] = User::factory()->create();
        $acces = $role === 'responsable' ? TeamRole::Owner : TeamRole::Member;
        $organisation->members()->attach($m[$role], ['role' => $acces->value, 'role_conformite' => $role]);
    }

    return [$organisation, $m];
}

/** Une fiche complète, déjà validée en version 1 (avec sa copie signée). */
function msFicheSignee(Team $organisation, array $m): Traitement
{
    $fiche = Traitement::forceCreate([
        'team_id' => $organisation->id,
        'nom' => 'Vidéosurveillance',
        'etape' => EtapeFiche::AValider->value,
        'confie_a' => $m['referent']->id,
        'version' => 1,
        'service' => 'Sécurité',
        'finalite' => 'Sécurité des locaux',
        'base_legale' => BaseLegale::cases()[0]->value,
        'personnes_concernees' => 'Visiteurs',
        'volume' => '200',
        'categories_donnees' => 'Images',
        'destinataires' => 'Agent de sécurité',
        'sous_traitants' => 'Aucun',
        'duree_conservation' => '30 jours',
        'mesures_securite' => 'Accès restreint',
        'service_droits' => 'Direction',
    ]);

    msClic(test(), $m['responsable'], $fiche, ['action' => 'valider']);

    return $fiche->refresh();
}

/** Clique sur un bouton du circuit. */
function msClic($test, User $user, Traitement $fiche, array $donnees)
{
    return $test->actingAs($user)->post(route('registre.circuit', [
        'current_team' => $fiche->team->slug,
        'traitement' => $fiche->id,
    ]), $donnees);
}

/** Rouvre, change des champs, puis repasse tout le circuit jusqu'à la signature. */
function msNouvelleVersion($test, Traitement $fiche, array $m, array $changements, string $type = 'extension'): Traitement
{
    msClic($test, $m['responsable'], $fiche, ['action' => 'rouvrir', 'type_modification' => $type, 'commentaire' => 'Ajout du parking'])
        ->assertSessionHasNoErrors();

    $fiche->refresh()->forceFill($changements)->save();

    msClic($test, $m['referent'], $fiche->refresh(), ['action' => 'envoyer'])->assertSessionHasNoErrors();

    if (isset($m['dpo'])) {
        msClic($test, $m['dpo'], $fiche->refresh(), ['action' => 'verifier'])->assertSessionHasNoErrors();
    }

    msClic($test, $m['responsable'], $fiche->refresh(), ['action' => 'valider'])->assertSessionHasNoErrors();

    return $fiche->refresh();
}

test('rouvrir exige un type du cahier et un motif', function () {
    [$organisation, $m] = msOrganisation();
    $fiche = msFicheSignee($organisation, $m);

    msClic($this, $m['responsable'], $fiche, ['action' => 'rouvrir', 'commentaire' => 'Ajout du parking'])
        ->assertSessionHasErrors('type_modification');
    msClic($this, $m['responsable'], $fiche, ['action' => 'rouvrir', 'type_modification' => 'extension'])
        ->assertSessionHasErrors('commentaire');
    msClic($this, $m['responsable'], $fiche, ['action' => 'rouvrir', 'type_modification' => 'inventé', 'commentaire' => 'x'])
        ->assertSessionHasErrors('type_modification');

    expect($fiche->refresh()->etape)->toBe(EtapeFiche::Validee);
});

test('la réouverture garde le type et le motif, et les écrit dans le journal', function () {
    [$organisation, $m] = msOrganisation();
    $fiche = msFicheSignee($organisation, $m);

    msClic($this, $m['responsable'], $fiche, ['action' => 'rouvrir', 'type_modification' => 'extension', 'commentaire' => 'Ajout du parking']);

    $fiche->refresh();
    expect($fiche->type_modification)->toBe('extension');
    expect($fiche->motif_modification)->toBe('Ajout du parking');
    expect($fiche->evenements()->first()->commentaire)->toBe('Extension : Ajout du parking');
});

test('une modification substantielle prépare un engagement et crée une tâche pour le DPO', function () {
    [$organisation, $m] = msOrganisation();
    $fiche = msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['duree_conservation' => '90 jours', 'service' => 'Sûreté']);

    $engagement = $fiche->engagements()->first();
    expect($engagement)->not->toBeNull();
    expect($engagement->type)->toBe('extension');
    expect($engagement->motif)->toBe('Ajout du parking');
    expect($engagement->version_avant)->toBe(1);
    expect($engagement->version_apres)->toBe(2);
    expect($engagement->statut)->toBe('brouillon');

    $parChamp = collect($engagement->changements)->keyBy('champ');
    expect($parChamp['duree_conservation']['substantiel'])->toBeTrue();
    expect($parChamp['service']['substantiel'])->toBeFalse();

    $tache = Tache::where('engagement_id', $engagement->id)->first();
    expect($tache->assigne_a)->toBe($m['dpo']->id);
    expect($tache->echeance->toDateString())->toBe(now()->addDays(ModificationSubstantielle::ECHEANCE_JOURS)->toDateString());
    Notification::assertSentTo($m['dpo'], AlerteSitael::class, fn ($n) => $n->toArray($m['dpo'])['titre'] === 'Engagement de conformité à déposer');

    expect($fiche->type_modification)->toBeNull();
    expect($fiche->evenements()->first()->commentaire)->toContain('Modification substantielle');
});

test("un changement non substantiel ne crée ni engagement ni tâche", function () {
    [$organisation, $m] = msOrganisation();
    $fiche = msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['service' => 'Sûreté'], 'modification');

    expect($fiche->engagements()->count())->toBe(0);
    expect(Tache::count())->toBe(0);
    expect($fiche->evenements()->first()->commentaire)->toContain('non substantielle');
});

test("sans DPO, la tâche va au responsable, qui n'est pas notifié de sa propre signature", function () {
    [$organisation, $m] = msOrganisation(avecDpo: false);
    msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['finalite' => 'Sécurité des locaux et du parking']);

    $tache = Tache::first();
    expect($tache->assigne_a)->toBe($m['responsable']->id);
    Notification::assertNotSentTo($m['responsable'], AlerteSitael::class, fn ($n) => $n->toArray($m['responsable'])['titre'] === 'Engagement de conformité à déposer');
});

test('la page Tâches montre mes tâches, et toutes les tâches au DPO et au responsable', function () {
    [$organisation, $m] = msOrganisation();
    msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['duree_conservation' => '90 jours']);
    $url = route('taches.index', ['current_team' => $organisation->slug]);

    $this->actingAs($m['dpo'])->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('taches/index')->has('taches', 1)->where('taches.0.peutTerminer', true));

    $this->actingAs($m['referent'])->get($url)
        ->assertInertia(fn (Assert $page) => $page->has('taches', 0)->where('voitTout', false));

    $this->actingAs($m['responsable'])->get($url.'?vue=toutes')
        ->assertInertia(fn (Assert $page) => $page->where('vue', 'toutes')->has('taches', 1));

    $this->actingAs($m['lecteur'])->get($url.'?vue=toutes')
        ->assertInertia(fn (Assert $page) => $page->where('vue', 'miennes')->has('taches', 0));
});

test("terminer la tâche exige la date de dépôt et marque l'engagement comme déposé", function () {
    [$organisation, $m] = msOrganisation();
    msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['duree_conservation' => '90 jours']);
    $tache = Tache::first();
    $url = route('taches.terminer', ['current_team' => $organisation->slug, 'tache' => $tache->id]);

    $this->actingAs($m['dpo'])->patch($url, [])->assertSessionHasErrors('depose_le');
    $this->actingAs($m['dpo'])->patch($url, ['depose_le' => now()->addDay()->toDateString()])->assertSessionHasErrors('depose_le');

    $this->actingAs($m['dpo'])->patch($url, ['depose_le' => now()->toDateString()])->assertSessionHasNoErrors();

    $tache->refresh();
    expect($tache->statut)->toBe('terminee');
    expect($tache->terminee_par)->toBe($m['dpo']->id);
    expect($tache->engagement->statut)->toBe('depose');
    expect($tache->engagement->depose_le->toDateString())->toBe(now()->toDateString());
});

test("on ne peut pas terminer la tâche d'un autre, ni celle d'une autre organisation", function () {
    [$organisation, $m] = msOrganisation();
    msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['duree_conservation' => '90 jours']);
    $tache = Tache::first();

    $this->actingAs($m['referent'])
        ->patch(route('taches.terminer', ['current_team' => $organisation->slug, 'tache' => $tache->id]), ['depose_le' => now()->toDateString()])
        ->assertForbidden();

    [$autre, $mAutre] = msOrganisation();
    $this->actingAs($mAutre['dpo'])
        ->patch(route('taches.terminer', ['current_team' => $autre->slug, 'tache' => $tache->id]), ['depose_le' => now()->toDateString()])
        ->assertNotFound();

    expect($tache->refresh()->statut)->toBe('a_faire');
});

test('le tableau de bord du DPO affiche la carte des tâches à faire', function () {
    [$organisation, $m] = msOrganisation();
    msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['duree_conservation' => '90 jours']);

    $this->actingAs($m['dpo'])
        ->get(route('dashboard', ['current_team' => $organisation->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/tableau-de-bord')
            ->where('organisation.actions', fn ($actions) => collect($actions)->contains(fn ($a) => str_contains($a['lien'], '/taches'))));
});

test("la fiche affiche l'engagement préparé", function () {
    [$organisation, $m] = msOrganisation();
    $fiche = msNouvelleVersion($this, msFicheSignee($organisation, $m), $m, ['duree_conservation' => '90 jours']);

    $this->actingAs($m['lecteur'])
        ->get(route('registre.fiche', ['current_team' => $organisation->slug, 'traitement' => $fiche->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('engagements', 1)
            ->where('engagements.0.type', EngagementConformite::TYPES['extension'])
            ->where('engagements.0.versions', 'v1 → v2')
            ->where('engagements.0.brouillon', true)
            ->has('circuit.typesModification', 4));
});