<?php

use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Abonnement;
use App\Models\Team;
use App\Models\User;
use App\Support\Tarifs;
use Inertia\Testing\AssertableInertia as Assert;

/** Une organisation avec son titulaire, un DPO et un lecteur. */
function organisationAbonnable(): array
{
    $titulaire = User::factory()->create();
    $dpo = User::factory()->create();
    $lecteur = User::factory()->create();
    $organisation = Team::factory()->create(['name' => 'Clinique Exemple']);

    $organisation->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);
    $organisation->members()->attach($dpo, ['role' => TeamRole::Member->value, 'role_conformite' => 'dpo']);
    $organisation->members()->attach($lecteur, ['role' => TeamRole::Member->value, 'role_conformite' => 'lecteur']);

    return [$organisation, $titulaire, $dpo, $lecteur];
}

test('le prix annuel : 10 mois payés, TVA de 18 %', function () {
    $prix = Tarifs::prixAnnuel(Tarifs::offre('essentiel'));

    expect($prix)->toBe(['ht' => 100000, 'tva' => 18000, 'ttc' => 118000])
        ->and(Tarifs::format(118000))->toBe('118 000 FCFA');
});

test('le titulaire voit les 4 offres avec leurs prix', function () {
    [$organisation, $titulaire] = organisationAbonnable();

    $this->actingAs($titulaire)
        ->get(route('abonnement.show', ['team' => $organisation->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('abonnement/show')
            ->has('offres', 4)
            ->where('offres.0.slug', 'basic')
            ->where('offres.1.prixHt', '100 000 FCFA')
            ->where('offres.1.prixTtc', '118 000 FCFA')
            ->where('actif', null)
            ->where('enAttente', null));
});

test("choisir une offre l'enregistre en attente de paiement, au prix calculé par le serveur", function () {
    [$organisation, $titulaire] = organisationAbonnable();

    $this->actingAs($titulaire)
        ->post(route('abonnement.choisir', ['team' => $organisation->slug]), [
            'offre' => 'essentiel',
            'prix_ttc' => 1, // tentative de triche : ignorée
        ])
        ->assertRedirect(route('abonnement.paiement', ['team' => $organisation->slug]));

    $abonnement = $organisation->abonnementEnAttente();

    expect($abonnement)->not->toBeNull()
        ->and($abonnement->offre)->toBe('essentiel')
        ->and($abonnement->prix_ht)->toBe(100000)
        ->and($abonnement->tva)->toBe(18000)
        ->and($abonnement->prix_ttc)->toBe(118000)
        ->and($abonnement->statut)->toBe(StatutAbonnement::EnAttente)
        ->and($abonnement->choisi_par)->toBe($titulaire->id)
        ->and($abonnement->estActif())->toBeFalse();
});

test("choisir une autre offre annule l'ancien choix non payé", function () {
    [$organisation, $titulaire] = organisationAbonnable();
    $url = route('abonnement.choisir', ['team' => $organisation->slug]);

    $this->actingAs($titulaire)->post($url, ['offre' => 'basic']);
    $this->actingAs($titulaire)->post($url, ['offre' => 'pro']);

    expect(Abonnement::where('team_id', $organisation->id)->count())->toBe(2)
        ->and($organisation->abonnementEnAttente()->offre)->toBe('pro')
        ->and(Abonnement::where('offre', 'basic')->first()->statut)->toBe(StatutAbonnement::Annule);
});

test('une offre inventée est refusée', function () {
    [$organisation, $titulaire] = organisationAbonnable();

    $this->actingAs($titulaire)
        ->post(route('abonnement.choisir', ['team' => $organisation->slug]), ['offre' => 'gratuit'])
        ->assertSessionHasErrors('offre');

    expect(Abonnement::count())->toBe(0);
});

test('le récapitulatif affiche le prix enregistré', function () {
    [$organisation, $titulaire] = organisationAbonnable();
    $this->actingAs($titulaire)->post(route('abonnement.choisir', ['team' => $organisation->slug]), ['offre' => 'pro']);

    $this->actingAs($titulaire)
        ->get(route('abonnement.paiement', ['team' => $organisation->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('abonnement/paiement')
            ->where('recap.nom', 'Pro')
            ->where('recap.prixHt', '400 000 FCFA')
            ->where('recap.tauxTva', '18 %')
            ->where('recap.prixTtc', '472 000 FCFA'));
});

test('sans offre choisie, le récapitulatif renvoie à la page des offres', function () {
    [$organisation, $titulaire] = organisationAbonnable();

    $this->actingAs($titulaire)
        ->get(route('abonnement.paiement', ['team' => $organisation->slug]))
        ->assertRedirect(route('abonnement.show', ['team' => $organisation->slug]));
});

test("un abonnement payé est actif jusqu'à sa date de fin, puis ne l'est plus", function () {
    [$organisation] = organisationAbonnable();

    $abonnement = $organisation->abonnements()->create([
        'offre' => 'essentiel', 'prix_ht' => 100000, 'tva' => 18000, 'prix_ttc' => 118000,
        'statut' => StatutAbonnement::Actif, 'debut_le' => now()->subYear(), 'fin_le' => today(),
    ]);

    expect($abonnement->estActif())->toBeTrue()
        ->and($organisation->abonnementActif()?->id)->toBe($abonnement->id);

    $this->travel(1)->days();

    expect($abonnement->fresh()->estActif())->toBeFalse()
        ->and($organisation->abonnementActif())->toBeNull();
});

test("le DPO et le lecteur n'ont pas accès à l'abonnement", function () {
    [$organisation, , $dpo, $lecteur] = organisationAbonnable();

    foreach ([$dpo, $lecteur] as $membre) {
        $this->actingAs($membre)
            ->get(route('abonnement.show', ['team' => $organisation->slug]))
            ->assertForbidden();

        $this->actingAs($membre)
            ->post(route('abonnement.choisir', ['team' => $organisation->slug]), ['offre' => 'basic'])
            ->assertForbidden();
    }

    expect(Abonnement::count())->toBe(0);
});

test("une personne extérieure n'a pas accès à l'abonnement", function () {
    [$organisation] = organisationAbonnable();

    $this->actingAs(User::factory()->create())
        ->get(route('abonnement.show', ['team' => $organisation->slug]))
        ->assertForbidden();
});

test("l'espace personnel n'a pas d'abonnement", function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('abonnement.show', ['team' => $user->personalTeam()->slug]))
        ->assertNotFound();
});

test('les anciennes adresses des organisations redirigent vers les nouvelles', function () {
    [$organisation, $titulaire] = organisationAbonnable();

    $this->actingAs($titulaire)->get('/settings/teams')->assertRedirect('/organisations');
    $this->actingAs($titulaire)
        ->get("/settings/teams/{$organisation->slug}")
        ->assertRedirect("/organisations/{$organisation->slug}");
});