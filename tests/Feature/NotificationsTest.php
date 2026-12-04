<?php

use App\Enums\StatutAbonnement;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Notifications\AlerteSitael;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/** Une organisation avec un titulaire, un administrateur et un lecteur. */
function organisationAvecCloche(array $attributs = []): array
{
    $organisation = Team::factory()->create(['name' => 'Clinique Exemple', ...$attributs]);
    $titulaire = User::factory()->create(['name' => 'Directeur Exemple']);
    $admin = User::factory()->create();
    $lecteur = User::factory()->create();

    $organisation->members()->attach($titulaire, ['role' => TeamRole::Owner->value, 'role_conformite' => 'responsable']);
    $organisation->members()->attach($admin, ['role' => TeamRole::Admin->value, 'role_conformite' => 'lecteur']);
    $organisation->members()->attach($lecteur, ['role' => TeamRole::Member->value, 'role_conformite' => 'lecteur']);

    return [$organisation, $titulaire, $admin, $lecteur];
}

test("quand une invitation est acceptée, le nouveau membre et ceux qui gèrent le compte sont prévenus", function () {
    Notification::fake();
    [$organisation, $titulaire, $admin, $lecteur] = organisationAvecCloche();
    $invite = User::factory()->create(['name' => 'Cheffe RH', 'email' => 'rh@example.com']);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $organisation->id,
        'email' => 'rh@example.com',
        'invited_by' => $titulaire->id,
        'role_conformite' => 'referent',
    ]);

    $this->actingAs($invite)->post(route('invitations.accept', $invitation->code));

    Notification::assertSentTo($invite, AlerteSitael::class, fn (AlerteSitael $alerte) => $alerte->titre === 'Bienvenue'
        && str_contains($alerte->texte, 'Référent métier'));

    foreach ([$titulaire, $admin] as $gestionnaire) {
        Notification::assertSentTo($gestionnaire, AlerteSitael::class, fn (AlerteSitael $alerte) => $alerte->titre === 'Nouveau membre'
            && ! str_contains($alerte->texte, 'Cheffe RH')
            && $alerte->lien === "/organisations/{$organisation->slug}");
    }

    Notification::assertNotSentTo($lecteur, AlerteSitael::class);
});

test("le rappel de fin d'essai prévient le titulaire et l'administrateur, à J-3 et le jour même", function () {
    Notification::fake();
    [$dans3jours, $titulaire, $admin, $lecteur] = organisationAvecCloche(['essai_jusqu_au' => today()->addDays(3)]);
    [, $titulaireDuJour] = organisationAvecCloche(['essai_jusqu_au' => today()]);
    [, $titulairePlusTard] = organisationAvecCloche(['essai_jusqu_au' => today()->addDays(5)]);

    $this->artisan('sitael:rappels-essai')->assertSuccessful();

    Notification::assertSentTo($titulaire, AlerteSitael::class, fn (AlerteSitael $alerte) => $alerte->lien === "/organisations/{$dans3jours->slug}/abonnement");
    Notification::assertSentTo($admin, AlerteSitael::class);
    Notification::assertSentTo($titulaireDuJour, AlerteSitael::class, fn (AlerteSitael $alerte) => str_contains($alerte->texte, "aujourd'hui"));
    Notification::assertNotSentTo($lecteur, AlerteSitael::class);
    Notification::assertNotSentTo($titulairePlusTard, AlerteSitael::class);
});

test("pas de rappel de fin d'essai pour une organisation qui a déjà payé", function () {
    Notification::fake();
    [$organisation, $titulaire] = organisationAvecCloche(['essai_jusqu_au' => today()->addDays(3)]);

    $organisation->abonnements()->create([
        'offre' => 'basic', 'prix_ht' => 50000, 'tva' => 9000, 'prix_ttc' => 59000,
        'statut' => StatutAbonnement::Actif, 'debut_le' => today(), 'fin_le' => today()->addYear(),
    ]);

    $this->artisan('sitael:rappels-essai')->assertSuccessful();

    Notification::assertNotSentTo($titulaire, AlerteSitael::class);
});

test("la cloche reçoit le nombre de non lues et seulement les alertes de Sitael", function () {
    $user = User::factory()->create();
    $user->notify(new AlerteSitael('Bienvenue', 'Vous avez rejoint « Clinique Exemple ».', '/organisations/clinique'));

    // Une notification du back-office (Filament) : elle ne doit pas apparaître dans Sitael
    DB::table('notifications')->insert([
        'id' => (string) Str::uuid(),
        'type' => 'Filament\\Notifications\\DatabaseNotification',
        'notifiable_type' => User::class,
        'notifiable_id' => $user->id,
        'data' => json_encode(['title' => 'Session attribuée']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', ['current_team' => $user->personalTeam()->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.nonLues', 1)
            ->has('notifications.liste', 1)
            ->where('notifications.liste.0.titre', 'Bienvenue')
            ->where('notifications.liste.0.lue', false));
});

test('ouvrir une notification la marque lue et mène à sa page', function () {
    $user = User::factory()->create();
    $user->notify(new AlerteSitael('Fin de l\'essai', 'Texte', '/organisations/clinique/abonnement'));
    $notification = $user->notifications()->first();

    $this->actingAs($user)
        ->post(route('notifications.ouvrir', $notification->id))
        ->assertRedirect('/organisations/clinique/abonnement');

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test("on ne peut pas ouvrir la notification de quelqu'un d'autre", function () {
    $proprietaire = User::factory()->create();
    $proprietaire->notify(new AlerteSitael('Bienvenue', 'Texte', '/organisations/clinique'));
    $notification = $proprietaire->notifications()->first();

    $this->actingAs(User::factory()->create())
        ->post(route('notifications.ouvrir', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

test("un lien vers un autre site n'est jamais suivi", function () {
    $user = User::factory()->create();
    $user->notify(new AlerteSitael('Piège', 'Texte', '//site-pirate.example'));
    $notification = $user->notifications()->first();

    $response = $this->actingAs($user)
        ->from('/organisations')
        ->post(route('notifications.ouvrir', $notification->id));

    $response->assertRedirect('/organisations');
});

test('« Tout marquer comme lu » marque toutes les alertes', function () {
    $user = User::factory()->create();
    $user->notify(new AlerteSitael('Un', 'Texte'));
    $user->notify(new AlerteSitael('Deux', 'Texte'));

    $this->actingAs($user)->post(route('notifications.tout-lu'));

    expect($user->unreadNotifications()->count())->toBe(0);
});