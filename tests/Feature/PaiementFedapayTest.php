<?php

use App\Enums\RoleConformite;
use App\Enums\StatutAbonnement;
use App\Enums\StatutPaiement;
use App\Enums\TeamRole;
use App\Models\Abonnement;
use App\Models\Paiement;
use App\Models\Team;
use App\Models\User;
use App\Support\Fedapay\Passerelle;
use App\Support\Tarifs;
use Illuminate\Support\Carbon;

use Illuminate\Support\Facades\Auth;
// ---------- La fausse passerelle : fait semblant d'être FedaPay ----------

class FaussePasserelleFedapay implements Passerelle
{
    /** @var array<int, array{statut: string, montant: int, moyen: string|null}> */
    public array $transactions = [];

    public int $prochainId = 5000;

    public bool $enPanne = false;

    public string $derniereDescription = '';

    public function creerTransaction(int $montant, string $description, string $adresseRetour): array
    {
        if ($this->enPanne) {
            throw new RuntimeException('FedaPay injoignable');
        }

        $id = $this->prochainId++;
        $this->transactions[$id] = ['statut' => 'pending', 'montant' => $montant, 'moyen' => null];
        $this->derniereDescription = $description;

        return ['id' => $id, 'url' => "https://checkout.fedapay.test/{$id}"];
    }

    public function transaction(int $id): array
    {
        return ['id' => $id] + $this->transactions[$id];
    }

        public function verifierWebhook(string $contenu, string $signature): array
    {
        if ($signature !== 'signature-valide') {
            return ['valide' => false, 'transaction' => null];
        }

        $evenement = json_decode($contenu, true);
        $id = str_starts_with($evenement['name'] ?? '', 'transaction.') ? ($evenement['entity']['id'] ?? null) : null;

        return ['valide' => true, 'transaction' => $id];
    }

    /** Le client « paie » chez FedaPay. */
    public function regler(int $id, string $statut = 'approved', ?int $montant = null): void
    {
        $this->transactions[$id]['statut'] = $statut;
        $this->transactions[$id]['moyen'] = 'mtn_open';

        if ($montant !== null) {
            $this->transactions[$id]['montant'] = $montant;
        }
    }
}

// ---------- Aides (préfixe pf) ----------

function pfPasserelle(): FaussePasserelleFedapay
{
    $fausse = new FaussePasserelleFedapay;
    app()->instance(Passerelle::class, $fausse);

    return $fausse;
}

function pfOrganisation(): Team
{
    return Team::factory()->create(['essai_jusqu_au' => now()->addDays(15)]);
}

function pfMembre(Team $team, RoleConformite $role = RoleConformite::Responsable): User
{
    $user = User::factory()->create();
    $acces = $role === RoleConformite::Responsable ? TeamRole::Owner : TeamRole::Member;

    $team->members()->attach($user, ['role' => $acces->value, 'role_conformite' => $role->value]);
    $user->switchTeam($team);

    return $user;
}

function pfEnAttente(Team $team, User $user, string $offre = 'avance'): Abonnement
{
    $prix = Tarifs::prixAnnuel(Tarifs::offre($offre));

    return $team->abonnements()->create([
        'offre' => $offre, 'prix_ht' => $prix['ht'], 'tva' => $prix['tva'], 'prix_ttc' => $prix['ttc'],
        'statut' => StatutAbonnement::EnAttente, 'choisi_par' => $user->id,
    ]);
}

/** Le titulaire clique sur « Payer » : renvoie le paiement créé. */
function pfPayer($test, Team $team, User $user): Paiement
{
    $test->actingAs($user)->post("/organisations/{$team->slug}/abonnement/payer")->assertRedirect();

    return Paiement::query()->latest('id')->firstOrFail();
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-09 10:00'));
});

// ---------- Démarrer le paiement ----------

test('« Payer » crée un paiement en attente, au prix du serveur, et envoie vers FedaPay', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    $abonnement = pfEnAttente($team, $titulaire);

    $this->actingAs($titulaire)
        ->post("/organisations/{$team->slug}/abonnement/payer", ['montant' => 1])   // un faux montant est ignoré
        ->assertRedirect('https://checkout.fedapay.test/5000');

    $paiement = Paiement::sole();

    expect($paiement->statut)->toBe(StatutPaiement::EnAttente)
        ->and($paiement->montant_ttc)->toBe($abonnement->prix_ttc)
        ->and($paiement->fedapay_id)->toBe(5000)
        ->and($paiement->numero)->toBeNull()
        ->and($fedapay->transactions[5000]['montant'])->toBe($abonnement->prix_ttc)
        // Aucune donnée personnelle envoyée à FedaPay
        ->and($fedapay->derniereDescription)->not->toContain($titulaire->email)
        ->and($fedapay->derniereDescription)->not->toContain($titulaire->name);
});

test('sans offre choisie, « Payer » est refusé avec un message', function () {
    pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);

    $this->actingAs($titulaire)
        ->post("/organisations/{$team->slug}/abonnement/payer")
        ->assertSessionHasErrors('paiement');

    expect(Paiement::count())->toBe(0);
});

test('si FedaPay ne répond pas, le client voit un message et le paiement est annulé', function () {
    $fedapay = pfPasserelle();
    $fedapay->enPanne = true;
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    pfEnAttente($team, $titulaire);

    $this->actingAs($titulaire)
        ->post("/organisations/{$team->slug}/abonnement/payer")
        ->assertSessionHasErrors('paiement');

    expect(Paiement::sole()->statut)->toBe(StatutPaiement::Annule);
});

test('le DPO et le lecteur ne peuvent pas payer', function () {
    pfPasserelle();
    $team = pfOrganisation();
    pfEnAttente($team, pfMembre($team));

    foreach ([RoleConformite::Dpo, RoleConformite::Lecteur] as $role) {
        $this->actingAs(pfMembre($team, $role))
            ->post("/organisations/{$team->slug}/abonnement/payer")
            ->assertForbidden();
    }

    expect(Paiement::count())->toBe(0);
});

// ---------- Le retour de FedaPay ----------

test('au retour, un paiement confirmé par FedaPay active l’abonnement pour un an, avec un reçu numéroté', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    $abonnement = pfEnAttente($team, $titulaire);
    $paiement = pfPayer($this, $team, $titulaire);

    $fedapay->regler($paiement->fedapay_id);

    $this->actingAs($titulaire)
        ->get("/organisations/{$team->slug}/abonnement/retour?id={$paiement->fedapay_id}&status=approved")
        ->assertRedirect("/organisations/{$team->slug}/abonnement?paiement={$paiement->id}");

    $paiement->refresh();
    $abonnement->refresh();

    expect($paiement->statut)->toBe(StatutPaiement::Paye)
        ->and($paiement->numero)->toBe('SIT-2026-0001')
        ->and($paiement->moyen)->toBe('mtn_open')
        ->and($paiement->periode_debut->toDateString())->toBe('2026-12-09')
        ->and($paiement->periode_fin->toDateString())->toBe('2027-12-09')
        ->and($abonnement->statut)->toBe(StatutAbonnement::Actif)
        ->and($team->fresh()->abonnementActif()?->id)->toBe($abonnement->id);
});

test("l'adresse de retour ne suffit pas : si FedaPay dit « en attente », rien n'est activé", function () {
    pfPasserelle();   // la transaction reste « pending » chez FedaPay
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    $abonnement = pfEnAttente($team, $titulaire);
    $paiement = pfPayer($this, $team, $titulaire);

    // Quelqu'un tape lui-même status=approved dans l'adresse
    $this->actingAs($titulaire)
        ->get("/organisations/{$team->slug}/abonnement/retour?id={$paiement->fedapay_id}&status=approved");

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::EnAttente)
        ->and($abonnement->fresh()->statut)->toBe(StatutAbonnement::EnAttente);
});

test("un montant payé différent du prix n'active pas l'abonnement", function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    $abonnement = pfEnAttente($team, $titulaire);
    $paiement = pfPayer($this, $team, $titulaire);

    $fedapay->regler($paiement->fedapay_id, montant: 100);

    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$paiement->fedapay_id}");

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::EnAttente)
        ->and($abonnement->fresh()->statut)->toBe(StatutAbonnement::EnAttente);
});

test('un paiement refusé par FedaPay est noté échoué, et l’offre reste à payer', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    $abonnement = pfEnAttente($team, $titulaire);
    $paiement = pfPayer($this, $team, $titulaire);

    $fedapay->regler($paiement->fedapay_id, 'declined');

    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$paiement->fedapay_id}");

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::Refuse)
        ->and($paiement->fresh()->numero)->toBeNull()
        ->and($abonnement->fresh()->statut)->toBe(StatutAbonnement::EnAttente);
});

test("une organisation ne peut pas confirmer le paiement d'une autre", function () {
    $fedapay = pfPasserelle();
    $autre = pfOrganisation();
    $titulaireAutre = pfMembre($autre);
    pfEnAttente($autre, $titulaireAutre);
    $paiementAutre = pfPayer($this, $autre, $titulaireAutre);
    $fedapay->regler($paiementAutre->fedapay_id);

    $team = pfOrganisation();
    $titulaire = pfMembre($team);

    $this->actingAs($titulaire)
        ->get("/organisations/{$team->slug}/abonnement/retour?id={$paiementAutre->fedapay_id}")
        ->assertRedirect("/organisations/{$team->slug}/abonnement");

    expect($paiementAutre->fresh()->statut)->toBe(StatutPaiement::EnAttente);
});

// ---------- Le webhook ----------

test('un webhook à la signature fausse est refusé et ne change rien', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    pfEnAttente($team, $titulaire);
    $paiement = pfPayer($this, $team, $titulaire);
    $fedapay->regler($paiement->fedapay_id);

    $this->postJson('/webhooks/fedapay',
        ['name' => 'transaction.approved', 'entity' => ['id' => $paiement->fedapay_id]],
        ['X-FEDAPAY-SIGNATURE' => 'signature-inventee'],
    )->assertStatus(400);

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::EnAttente);
});

test('un webhook signé qui ne concerne pas un paiement est accepté sans rien changer', function () {
    pfPasserelle();

    $this->postJson('/webhooks/fedapay',
        ['name' => 'customer.created', 'entity' => ['id' => 147422]],
        ['X-FEDAPAY-SIGNATURE' => 'signature-valide'],
    )->assertOk();

    expect(Paiement::count())->toBe(0);
});

test('un webhook signé active l’abonnement, même si le client a fermé son navigateur', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    $abonnement = pfEnAttente($team, $titulaire);
    $paiement = pfPayer($this, $team, $titulaire);
    $fedapay->regler($paiement->fedapay_id);

    Auth::forgetGuards();   // FedaPay n'est connecté à aucun compte   // FedaPay n'est connecté à aucun compte

    $this->postJson('/webhooks/fedapay',
        ['name' => 'transaction.approved', 'entity' => ['id' => $paiement->fedapay_id]],
        ['X-FEDAPAY-SIGNATURE' => 'signature-valide'],
    )->assertOk();

    expect($paiement->fresh()->statut)->toBe(StatutPaiement::Paye)
        ->and($abonnement->fresh()->statut)->toBe(StatutAbonnement::Actif);
});

test('le retour et le webhook ensemble : activé une seule fois, un seul numéro ; le paiement suivant prend le numéro suivant', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    pfEnAttente($team, $titulaire);
    $paiement = pfPayer($this, $team, $titulaire);
    $fedapay->regler($paiement->fedapay_id);

    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$paiement->fedapay_id}");
    $this->postJson('/webhooks/fedapay',
        ['name' => 'transaction.approved', 'entity' => ['id' => $paiement->fedapay_id]],
        ['X-FEDAPAY-SIGNATURE' => 'signature-valide'],
    )->assertOk();

    expect(Paiement::whereNotNull('numero')->pluck('numero')->all())->toBe(['SIT-2026-0001']);

    // Une autre organisation paie ensuite : SIT-2026-0002
    $autre = pfOrganisation();
    $titulaireAutre = pfMembre($autre);
    pfEnAttente($autre, $titulaireAutre, 'basic');
    $paiementAutre = pfPayer($this, $autre, $titulaireAutre);
    $fedapay->regler($paiementAutre->fedapay_id);
    $this->actingAs($titulaireAutre)->get("/organisations/{$autre->slug}/abonnement/retour?id={$paiementAutre->fedapay_id}");

    expect($paiementAutre->fresh()->numero)->toBe('SIT-2026-0002');
});

// ---------- Le renouvellement ----------

test('renouveler la même offre avant la fin : la nouvelle année commence le lendemain de la fin', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);

    $prix = Tarifs::prixAnnuel(Tarifs::offre('avance'));
    $team->abonnements()->create([
        'offre' => 'avance', 'prix_ht' => $prix['ht'], 'tva' => $prix['tva'], 'prix_ttc' => $prix['ttc'],
        'statut' => StatutAbonnement::Actif, 'debut_le' => '2026-03-01', 'fin_le' => '2027-03-01',
    ]);

    pfEnAttente($team, $titulaire, 'avance');
    $paiement = pfPayer($this, $team, $titulaire);
    $fedapay->regler($paiement->fedapay_id);
    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$paiement->fedapay_id}");

    $paiement->refresh();

    expect($paiement->periode_debut->toDateString())->toBe('2027-03-02')
        ->and($paiement->periode_fin->toDateString())->toBe('2028-03-02')
        ->and($team->fresh()->abonnementActif()->fin_le->toDateString())->toBe('2028-03-02');
});

// ---------- L'historique et le reçu ----------

test("la page Abonnement affiche l'historique, le nombre de paiements et le résultat du retour", function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    pfEnAttente($team, $titulaire);

    $echec = pfPayer($this, $team, $titulaire);
    $fedapay->regler($echec->fedapay_id, 'declined');
    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$echec->fedapay_id}");

    $reussi = pfPayer($this, $team, $titulaire);
    $fedapay->regler($reussi->fedapay_id);
    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$reussi->fedapay_id}");

    $this->actingAs($titulaire)
        ->get("/organisations/{$team->slug}/abonnement?paiement={$reussi->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('abonnement/show')
            ->where('resultatPaiement', 'paye')
            ->where('resume.nombre', 1)
            ->has('paiements', 2)
            ->where('paiements.0.statut', 'paye')
            ->where('paiements.0.numero', 'SIT-2026-0001')
            ->where('paiements.1.statut', 'refuse')
            ->where('paiements.1.recu', null));
});

test('le titulaire télécharge le reçu PDF ; pas pour un paiement échoué ni pour une autre organisation', function () {
    $fedapay = pfPasserelle();
    $team = pfOrganisation();
    $titulaire = pfMembre($team);
    pfEnAttente($team, $titulaire);

    $echec = pfPayer($this, $team, $titulaire);
    $fedapay->regler($echec->fedapay_id, 'declined');
    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$echec->fedapay_id}");

    $reussi = pfPayer($this, $team, $titulaire);
    $fedapay->regler($reussi->fedapay_id);
    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/retour?id={$reussi->fedapay_id}");

    $reponse = $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/recus/{$reussi->id}");
    $reponse->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($reponse->headers->get('Content-Disposition'))->toContain('recu-SIT-2026-0001.pdf');

    // Un paiement échoué n'a pas de reçu
    $this->actingAs($titulaire)->get("/organisations/{$team->slug}/abonnement/recus/{$echec->id}")->assertNotFound();

    // Le reçu d'une organisation, demandé depuis une autre organisation : introuvable
    $autre = pfOrganisation();
    $titulaireAutre = pfMembre($autre);
    $this->actingAs($titulaireAutre)->get("/organisations/{$autre->slug}/abonnement/recus/{$reussi->id}")->assertNotFound();

    // Le DPO de l'organisation n'a pas accès à l'abonnement
    $this->actingAs(pfMembre($team, RoleConformite::Dpo))
        ->get("/organisations/{$team->slug}/abonnement/recus/{$reussi->id}")
        ->assertForbidden();
});