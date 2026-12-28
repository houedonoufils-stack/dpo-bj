<?php

use App\Enums\EvenementSecurite;
use App\Enums\StatutAbonnement;
use App\Enums\StatutValidation;
use App\Enums\TeamRole;
use App\Filament\Resources\Organisations\OrganisationResource;
use App\Filament\Resources\Organisations\Pages\ListOrganisations;
use App\Filament\Resources\Organisations\Pages\ViewOrganisation;
use App\Models\JournalSecurite;
use App\Models\Team;
use App\Models\User;
use App\Notifications\DecisionOrganisation;
use App\Notifications\NouvelleOrganisationAVerifier;
use App\Support\EspaceOrganisation;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

/*
 * Décision du boss (22/12) : plus d'essai gratuit. Une organisation créée dans Sitael doit être
 * vérifiée et acceptée par l'équipe dpo.bj, puis payer une offre, avant de travailler.
 */

beforeEach(function () {
    // La règle de l'offre payée est coupée pour les autres tests (phpunit.xml) : ici, on la remet
    config(['sitael.abonnement_obligatoire' => true]);
});

function aoAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $admin;
}

/** Une organisation avec son titulaire et un lecteur, dans l'état de vérification demandé. */
function aoOrganisation(StatutValidation $statut = StatutValidation::EnAttente): array
{
    $titulaire = User::factory()->create();
    $lecteur = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Clinique Exemple']);
    $team->forceFill(['validation' => $statut])->save();

    $team->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);
    $team->members()->attach($lecteur, ['role' => TeamRole::Member->value, 'role_conformite' => 'lecteur']);

    return [$team->fresh(), $titulaire, $lecteur];
}

function aoPayer(Team $team): void
{
    $team->abonnements()->create([
        'offre' => 'essentiel', 'prix_ht' => 100000, 'tva' => 18000, 'prix_ttc' => 118000,
        'statut' => StatutAbonnement::Actif, 'debut_le' => today(), 'fin_le' => today()->addYear(),
    ]);
}

test("une organisation en attente ne montre que la page d'attente, sans menu de travail", function () {
    [$team, $titulaire, $lecteur] = aoOrganisation();

    foreach (['dashboard', 'registre', 'demarrage', 'formalites', 'taches'] as $page) {
        $this->actingAs($titulaire)->get("/{$team->slug}/{$page}")
            ->assertRedirect(route('organisation.attente', ['current_team' => $team->slug]));
    }

    $this->actingAs($titulaire)->get(route('organisation.attente', ['current_team' => $team->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organisation/attente')
            ->where('situation', 'en_attente')
            ->where('motif', null));

    expect(EspaceOrganisation::menu($titulaire, $team))->toBe([])
        ->and(EspaceOrganisation::menu($lecteur, $team))->toBe([]);
});

test("en attente, ni abonnement, ni page de l'organisation, ni invitation", function () {
    [$team, $titulaire] = aoOrganisation();
    $attente = route('organisation.attente', ['current_team' => $team->slug]);

    $this->actingAs($titulaire)->get(route('abonnement.show', ['team' => $team->slug]))->assertRedirect($attente);
    $this->actingAs($titulaire)->post(route('abonnement.choisir', ['team' => $team->slug]), ['offre' => 'basic'])->assertRedirect($attente);
    $this->actingAs($titulaire)->get(route('teams.edit', ['team' => $team->slug]))->assertRedirect($attente);
    $this->actingAs($titulaire)
        ->post(route('teams.invitations.store', ['team' => $team->slug]), ['email' => 'invite@exemple.bj', 'role' => 'member'])
        ->assertRedirect($attente);

    expect($team->abonnements()->count())->toBe(0)
        ->and($team->invitations()->count())->toBe(0);
});

test("créer une organisation prévient les administrateurs, par un e-mail sans nom", function () {
    Notification::fake();
    $admin = aoAdmin();
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    $this->actingAs(User::factory()->create())->post(route('teams.store'), ['name' => 'Clinique Secrète']);

    $team = Team::where('name', 'Clinique Secrète')->firstOrFail();

    expect($team->validation)->toBe(StatutValidation::EnAttente);

    Notification::assertSentTo($admin, NouvelleOrganisationAVerifier::class, function ($notification) use ($admin, $team) {
        $mail = $notification->toMail($admin);
        $texte = implode(' ', array_merge([$mail->subject], $mail->introLines, $mail->outroLines));

        return $notification->organisationId === $team->id && ! str_contains($texte, 'Clinique Secrète');
    });
    Notification::assertNotSentTo($formateur, NouvelleOrganisationAVerifier::class);
});

test("l'administrateur accepte : le titulaire est prévenu, et c'est noté au journal", function () {
    Notification::fake();
    [$team, $titulaire] = aoOrganisation();
    $admin = aoAdmin();

    $this->actingAs($admin);
    Livewire::test(ViewOrganisation::class, ['record' => $team->slug])
        ->callAction('accepter')
        ->assertHasNoActionErrors();

    $team->refresh();

    expect($team->validation)->toBe(StatutValidation::Acceptee)
        ->and($team->validee_par)->toBe($admin->id)
        ->and($team->validee_le)->not->toBeNull()
        ->and(JournalSecurite::where('evenement', EvenementSecurite::OrganisationAcceptee->value)->count())->toBe(1);

    Notification::assertSentTo($titulaire, DecisionOrganisation::class, fn ($n) => $n->acceptee === true);
});

test('refuser exige un motif ; le client voit le motif dans Sitael, pas dans le journal', function () {
    Notification::fake();
    [$team, $titulaire] = aoOrganisation();
    $this->actingAs(aoAdmin());

    Livewire::test(ViewOrganisation::class, ['record' => $team->slug])
        ->callAction('refuser', data: ['motif' => ''])
        ->assertHasActionErrors(['motif']);

    expect($team->fresh()->validation)->toBe(StatutValidation::EnAttente);

    Livewire::test(ViewOrganisation::class, ['record' => $team->slug])
        ->callAction('refuser', data: ['motif' => 'Informations incomplètes, contactez-nous'])
        ->assertHasNoActionErrors();

    expect($team->fresh()->validation)->toBe(StatutValidation::Refusee)
        ->and(JournalSecurite::all()->toJson())->not->toContain('Informations incomplètes');

    Notification::assertSentTo($titulaire, DecisionOrganisation::class, fn ($n) => $n->acceptee === false);

    $this->actingAs($titulaire)->get("/{$team->slug}/dashboard")
        ->assertRedirect(route('organisation.attente', ['current_team' => $team->slug]));

    $this->actingAs($titulaire)->get(route('organisation.attente', ['current_team' => $team->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('situation', 'refusee')
            ->where('motif', 'Informations incomplètes, contactez-nous'));
});

test('acceptée sans offre payée : le titulaire va choisir son offre, le lecteur attend', function () {
    [$team, $titulaire, $lecteur] = aoOrganisation(StatutValidation::Acceptee);

    $this->actingAs($titulaire)->get("/{$team->slug}/registre")
        ->assertRedirect(route('abonnement.show', ['team' => $team->slug]));
    $this->actingAs($titulaire)->get(route('abonnement.show', ['team' => $team->slug]))->assertOk();
    $this->actingAs($titulaire)->get(route('organisation.attente', ['current_team' => $team->slug]))
        ->assertRedirect(route('abonnement.show', ['team' => $team->slug]));

    $this->actingAs($lecteur)->get("/{$team->slug}/registre")
        ->assertRedirect(route('organisation.attente', ['current_team' => $team->slug]));
    $this->actingAs($lecteur)->get(route('organisation.attente', ['current_team' => $team->slug]))
        ->assertInertia(fn (Assert $page) => $page->where('situation', 'sans_abonnement'));

    // Le menu ne garde que le lien de l'abonnement, pour le titulaire
    expect(collect(EspaceOrganisation::menu($titulaire, $team))->pluck('cle')->all())->toBe(['abonnement'])
        ->and(EspaceOrganisation::menu($lecteur, $team))->toBe([]);
});

test("acceptée et payée : on travaille, et la page d'attente renvoie au tableau de bord", function () {
    [$team, $titulaire, $lecteur] = aoOrganisation(StatutValidation::Acceptee);
    aoPayer($team);

    $this->actingAs($titulaire)->get("/{$team->slug}/registre")->assertOk();
    $this->actingAs($lecteur)->get("/{$team->slug}/registre")->assertOk();
    $this->actingAs($lecteur)->get(route('organisation.attente', ['current_team' => $team->slug]))
        ->assertRedirect(route('dashboard', ['current_team' => $team->slug]));
});

test("l'espace personnel (apprenant) n'est jamais bloqué", function () {
    $user = User::factory()->create();
    $espace = $user->personalTeam();

    expect($espace->accesOuvert())->toBeTrue();

    $this->actingAs($user)->get("/{$espace->slug}/dashboard")->assertOk();
});

test('le back-office filtre les organisations à vérifier et les compte dans le menu', function () {
    [$enAttente] = aoOrganisation();
    $acceptee = Team::factory()->create();

    $this->actingAs(aoAdmin());

    Livewire::test(ListOrganisations::class)
        ->filterTable('validation', StatutValidation::EnAttente->value)
        ->assertCanSeeTableRecords([$enAttente])
        ->assertCanNotSeeTableRecords([$acceptee]);

    expect(OrganisationResource::getNavigationBadge())->toBe('1');
});

test('une organisation refusée peut être acceptée plus tard', function () {
    Notification::fake();
    [$team] = aoOrganisation(StatutValidation::Refusee);
    $this->actingAs(aoAdmin());

    Livewire::test(ViewOrganisation::class, ['record' => $team->slug])
        ->assertActionHidden('refuser')
        ->callAction('accepter');

    expect($team->fresh()->validation)->toBe(StatutValidation::Acceptee);
});
