<?php



use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use App\Notifications\AlerteSitael;
use Illuminate\Auth\Notifications\VerifyEmail;

/** Une invitation de « Clinique Exemple » pour l'adresse donnée. */
function invitationPour(string $email, array $etat = []): TeamInvitation
{
    $titulaire = User::factory()->create();
    $organisation = Team::factory()->create(['name' => 'Clinique Exemple']);
    $organisation->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);

    return TeamInvitation::factory()->create([
        'team_id' => $organisation->id,
        'email' => $email,
        'invited_by' => $titulaire->id,
        ...$etat,
    ]);
}

test("sans compte, le lien mène à l'inscription", function () {
    $invitation = invitationPour('nouveau@example.com');

    $this->get(route('invitations.afficher', $invitation->code))
        ->assertRedirect(route('register', ['invitation' => $invitation->code]));
});

test('avec un compte existant, le lien mène à la connexion, même en majuscules', function () {
    User::factory()->create(['email' => 'rh@example.com']);
    $invitation = invitationPour('RH@example.com');

    $this->get(route('invitations.afficher', $invitation->code))
        ->assertRedirect(route('login', ['invitation' => $invitation->code]));
});

test("l'inscription reçoit l'adresse invitée pour la pré-remplir", function () {
    $invitation = invitationPour('nouveau@example.com');

    $this->get(route('register', ['invitation' => $invitation->code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('teamInvitation.email', 'nouveau@example.com')
            ->where('teamInvitation.teamName', 'Clinique Exemple'));
});

test('connecté avec la bonne adresse, on arrive au tableau de bord pour accepter', function () {
    $invite = User::factory()->create(['email' => 'rh@example.com']);
    $invitation = invitationPour('rh@example.com');

    $this->actingAs($invite)
        ->get(route('invitations.afficher', $invitation->code))
        ->assertRedirectContains('/dashboard');
});

test('connecté avec un autre compte, on voit la page qui explique, avec l\'adresse masquée', function () {
    $autre = User::factory()->create(['email' => 'directeur@example.com']);
    $invitation = invitationPour('comptable@example.com');

    $this->actingAs($autre)
        ->get(route('invitations.afficher', $invitation->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invitations/autre-compte')
            ->where('organisation', 'Clinique Exemple')
            ->where('emailInvite', 'c********@example.com')
            ->where('emailConnecte', 'directeur@example.com'));
});

test('« Me déconnecter et continuer » déconnecte puis revient au lien', function () {
    $autre = User::factory()->create();
    $invitation = invitationPour('comptable@example.com');

    $this->actingAs($autre)
        ->post(route('invitations.changer-de-compte', $invitation->code))
        ->assertRedirect(route('invitations.afficher', $invitation->code));

    $this->assertGuest();
});

test("une invitation expirée ou déjà acceptée n'est plus valable", function () {
    $expiree = invitationPour('a@example.com', ['expires_at' => now()->subDay()]);
    $acceptee = invitationPour('b@example.com', ['accepted_at' => now()]);

    foreach ([$expiree, $acceptee] as $invitation) {
        $this->get(route('invitations.afficher', $invitation->code))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');
    }
});

test("un code d'invitation inventé donne une page introuvable", function () {
    $this->get('/invitations/code-invente')->assertNotFound();
});

test("s'inscrire depuis l'invitation confirme l'adresse et fait entrer dans l'organisation", function () {
    Notification::fake();
    $invitation = invitationPour('nouveau@example.com');

    $response = $this->post(route('register.store'), [
        'name' => 'Nouvelle Personne',
        'email' => 'nouveau@example.com',
        'password' => 'Mot-de-passe-Solide-2026!',
        'password_confirmation' => 'Mot-de-passe-Solide-2026!',
        'invitation' => $invitation->code,
    ]);

    // Après l'inscription : pas connecté, envoyé sur la connexion avec un message
    $response->assertRedirect(route('login'))->assertSessionHas('status');
    $this->assertGuest();

    $user = User::where('email', 'nouveau@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->belongsToTeam($invitation->team))->toBeTrue()
        ->and($user->roleConformite($invitation->team))->toBe($invitation->role_conformite)
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();

       // Pas d'e-mail de confirmation : le lien d'invitation prouve déjà l'adresse
    Notification::assertNotSentTo($user, VerifyEmail::class);

    // Mais l'alerte « Bienvenue » arrive dans la cloche
    Notification::assertSentTo($user, AlerteSitael::class);
});

test("avec une autre adresse que celle de l'invitation, rien n'est confirmé ni accepté", function () {
    Notification::fake();
    $invitation = invitationPour('nouveau@example.com');

    $this->post(route('register.store'), [
        'name' => 'Autre Personne',
        'email' => 'autre@example.com',
        'password' => 'Mot-de-passe-Solide-2026!',
        'password_confirmation' => 'Mot-de-passe-Solide-2026!',
        'invitation' => $invitation->code,
    ]);

    $user = User::where('email', 'autre@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->belongsToTeam($invitation->team))->toBeFalse()
        ->and($invitation->fresh()->accepted_at)->toBeNull();
});
test('un nouveau client sans invitation arrive sur le tableau de bord de son espace', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Nouveau Client',
        'email' => 'client@example.com',
        'password' => 'Mot-de-passe-Solide-2026!',
        'password_confirmation' => 'Mot-de-passe-Solide-2026!',
    ]);

    $user = User::where('email', 'client@example.com')->firstOrFail();

    $response->assertRedirect("/{$user->currentTeam->slug}/dashboard");
    $this->assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeFalse();
});
