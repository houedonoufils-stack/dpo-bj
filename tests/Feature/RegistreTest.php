<?php

use App\Enums\BaseLegale;
use App\Enums\EtapeFiche;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use App\Support\Registre;
use Inertia\Testing\AssertableInertia as Assert;

/** Une clinique (onboarding fait) avec une personne par rôle. */
function cliniqueAvecRegistre(): array
{
    $organisation = Team::factory()->create([
        'secteur' => 'sante', 'taille' => '11-50', 'statut' => 'prive', 'implantation' => 'benin',
        'dpo_designe' => 'oui', 'traitements_types' => ['dossier-patient', 'personnel-paie'],
        'onboarding_termine_le' => now(),
    ]);

    $comptes = [];
    foreach (['responsable' => TeamRole::Owner, 'dpo' => TeamRole::Member, 'referent' => TeamRole::Member, 'lecteur' => TeamRole::Member] as $role => $acces) {
        $comptes[$role] = User::factory()->create();
        $organisation->members()->attach($comptes[$role], ['role' => $acces->value, 'role_conformite' => $role]);
    }

    $comptes['admin'] = User::factory()->create();
    $organisation->members()->attach($comptes['admin'], ['role' => TeamRole::Admin->value, 'role_conformite' => null]);

    return [$organisation, $comptes];
}

function urlRegistre(Team $team, ?Traitement $fiche = null): string
{
    return $fiche
        ? route('registre.fiche', ['current_team' => $team->slug, 'traitement' => $fiche->id])
        : route('registre.index', ['current_team' => $team->slug]);
}

test("les fiches sont créées depuis l'onboarding, préremplies, sans doublon", function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();

    expect(Registre::creerDepuisOnboarding($organisation, $comptes['responsable']))->toBe(2)
        ->and(Registre::creerDepuisOnboarding($organisation))->toBe(0);

    $dossier = $organisation->traitements()->where('type_slug', 'dossier-patient')->first();

    expect($dossier->nom)->toBe('Dossier patient')
        ->and($dossier->formalite)->toBe('autorisation')
        ->and($dossier->donnees_sensibles)->toBeTrue()
        ->and($dossier->base_legale)->toBe(BaseLegale::ObligationLegale)
        ->and($dossier->etape)->toBe(EtapeFiche::Brouillon)
        ->and($dossier->cree_par)->toBe($comptes['responsable']->id);
});

test('la complétude et les contrôles de cohérence', function () {
    [$organisation] = cliniqueAvecRegistre();
    Registre::creerDepuisOnboarding($organisation);
    $dossier = $organisation->traitements()->where('type_slug', 'dossier-patient')->first();

    // Préremplie : il ne manque que le service où s'exercent les droits (7 champs sur 8)
    expect(Registre::completude($dossier))->toBe(88);

    $textes = collect(Registre::controles($dossier))->pluck('texte')->implode(' | ');
    expect($textes)->toContain("Service où s'exercent les droits")->toContain('art. 407');
});

test('tous les rôles de conformité consultent le registre, pas les autres', function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();

    foreach (['responsable', 'dpo', 'referent', 'lecteur'] as $role) {
        $this->actingAs($comptes[$role])->get(urlRegistre($organisation))->assertOk();
    }

    $this->actingAs($comptes['admin'])->get(urlRegistre($organisation))->assertForbidden();
});

test("l'espace personnel n'a pas de registre", function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('registre.index', ['current_team' => $user->personalTeam()->slug]))
        ->assertNotFound();
});

test('les filtres « À valider » et « Mes fiches à remplir »', function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();
    $organisation->traitements()->create(['nom' => 'À valider', 'etape' => EtapeFiche::AValider]);
    $organisation->traitements()->create(['nom' => 'Pour la RH', 'etape' => EtapeFiche::Brouillon, 'confie_a' => $comptes['referent']->id]);
    $organisation->traitements()->create(['nom' => 'Autre', 'etape' => EtapeFiche::Brouillon]);

    $this->actingAs($comptes['responsable'])
        ->get(urlRegistre($organisation).'?filtre=a_valider')
        ->assertInertia(fn (Assert $page) => $page->component('registre/index')
            ->has('fiches', 1)->where('fiches.0.nom', 'À valider')->where('compteurs.total', 3));

    $this->actingAs($comptes['referent'])
        ->get(urlRegistre($organisation).'?filtre=mes_fiches')
        ->assertInertia(fn (Assert $page) => $page->has('fiches', 1)->where('fiches.0.nom', 'Pour la RH'));
});

test('le DPO et le responsable créent une fiche, pas le référent ni le lecteur', function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();

    $this->actingAs($comptes['dpo'])
        ->post(urlRegistre($organisation), ['nom' => 'Gestion des stagiaires'])
        ->assertRedirect();

    foreach (['referent', 'lecteur'] as $role) {
        $this->actingAs($comptes[$role])
            ->post(urlRegistre($organisation), ['nom' => 'Interdit'])
            ->assertForbidden();
    }

    expect($organisation->traitements()->pluck('nom')->all())->toBe(['Gestion des stagiaires']);
});

test('le DPO modifie une fiche, le lecteur ne peut pas', function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();
    $fiche = $organisation->traitements()->create(['nom' => 'Paie', 'etape' => EtapeFiche::Brouillon]);

    $this->actingAs($comptes['dpo'])
        ->patch(urlRegistre($organisation, $fiche), ['nom' => 'Paie', 'base_legale' => 'obligation_legale', 'donnees_sensibles' => false, 'transfert_hors_benin' => false])
        ->assertRedirect(urlRegistre($organisation, $fiche));

    expect($fiche->fresh()->base_legale)->toBe(BaseLegale::ObligationLegale);

    $this->actingAs($comptes['lecteur'])
        ->patch(urlRegistre($organisation, $fiche), ['nom' => 'Piratée'])
        ->assertForbidden();

    $this->actingAs($comptes['lecteur'])
        ->get(urlRegistre($organisation, $fiche))
        ->assertInertia(fn (Assert $page) => $page->component('registre/fiche')->where('peutModifier', false));
});

test('le référent modifie seulement la fiche qui lui est confiée, tant qu\'elle est chez lui', function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();
    $referent = $comptes['referent'];
    $sienne = $organisation->traitements()->create(['nom' => 'Paie', 'etape' => EtapeFiche::Brouillon, 'confie_a' => $referent->id]);
    $autre = $organisation->traitements()->create(['nom' => 'Clients', 'etape' => EtapeFiche::Brouillon]);
    $envoyee = $organisation->traitements()->create(['nom' => 'Badges', 'etape' => EtapeFiche::AVerifier, 'confie_a' => $referent->id]);

    $donnees = ['nom' => 'Paie et primes', 'donnees_sensibles' => false, 'transfert_hors_benin' => false, 'confie_a' => null];

    $this->actingAs($referent)->patch(urlRegistre($organisation, $sienne), $donnees)->assertRedirect();
    $this->actingAs($referent)->patch(urlRegistre($organisation, $autre), $donnees)->assertForbidden();
    $this->actingAs($referent)->patch(urlRegistre($organisation, $envoyee), $donnees)->assertForbidden();

    // Il a modifié sa fiche, mais il ne peut pas se la retirer (« confier » est réservé au DPO et au responsable)
    expect($sienne->fresh()->nom)->toBe('Paie et primes')
        ->and($sienne->fresh()->confie_a)->toBe($referent->id);
});

test('une fiche ne peut être confiée qu\'à un référent de l\'organisation', function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();
    $fiche = $organisation->traitements()->create(['nom' => 'Paie', 'etape' => EtapeFiche::Brouillon]);
    $base = ['nom' => 'Paie', 'donnees_sensibles' => false, 'transfert_hors_benin' => false];

    $this->actingAs($comptes['dpo'])
        ->patch(urlRegistre($organisation, $fiche), [...$base, 'confie_a' => $comptes['lecteur']->id])
        ->assertSessionHasErrors('confie_a');

    $this->actingAs($comptes['dpo'])
        ->patch(urlRegistre($organisation, $fiche), [...$base, 'confie_a' => $comptes['referent']->id])
        ->assertSessionHasNoErrors();

    expect($fiche->fresh()->confie_a)->toBe($comptes['referent']->id);
});

test("on ne peut jamais ouvrir la fiche d'une autre organisation", function () {
    [$organisation, $comptes] = cliniqueAvecRegistre();
    [$autreOrganisation] = cliniqueAvecRegistre();
    $ficheAutre = $autreOrganisation->traitements()->create(['nom' => 'Secret', 'etape' => EtapeFiche::Brouillon]);

    $this->actingAs($comptes['dpo'])
        ->get(route('registre.fiche', ['current_team' => $organisation->slug, 'traitement' => $ficheAutre->id]))
        ->assertNotFound();
});