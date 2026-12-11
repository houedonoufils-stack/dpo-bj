<?php

use App\Models\Formation;
use App\Models\FormationSession;
use App\Models\User;
use Illuminate\Database\QueryException;

function creerAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    return $admin;
}

function creerSession(): FormationSession
{
    $formation = Formation::create([
        'slug' => 'adb-dpo-test',
        'titre' => 'Formation DPO de test',
        'public' => 'Futurs DPO',
        'duree' => '36 h',
        'description' => 'Formation de test.',
        'active' => true,
    ]);

    return FormationSession::create([
        'formation_id' => $formation->id,
        'debut' => now()->addWeek(),
        'fin' => now()->addWeek()->addDays(4),
    ]);
}

test('un admin voit la liste des sessions avec le titre de la formation', function () {
    creerSession();

    $this->actingAs(creerAdmin())
        ->get('/admin/formation-sessions')
        ->assertOk()
        ->assertSee('Formation DPO de test');
});

test('un admin peut ouvrir le formulaire de création de session', function () {
    $this->actingAs(creerAdmin())
        ->get('/admin/formation-sessions/create')
        ->assertOk();
});

test('un utilisateur sans rôle ne peut pas voir les sessions', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/formation-sessions')
        ->assertForbidden();
});

test('une nouvelle session est planifiée par défaut', function () {
    expect(creerSession()->statut)->toBe('planifiee');
});

test('une même adresse ne peut pas être inscrite deux fois à la même session', function () {
    $session = creerSession();

    $session->inscriptions()->create(['nom' => 'Apprenant Un', 'email' => 'apprenant@exemple.bj']);

    expect(fn () => $session->inscriptions()->create(['nom' => 'Apprenant Bis', 'email' => 'apprenant@exemple.bj']))
        ->toThrow(QueryException::class);
});

test('on ne peut pas créer deux fois la même formation sur le même créneau', function () {
    $session = creerSession();

    $this->actingAs(creerAdmin());

    Livewire\Livewire::test(App\Filament\Resources\FormationSessions\Pages\CreateFormationSession::class)
        ->fillForm([
            'formation_id' => $session->formation_id,
            'debut' => $session->debut->format('Y-m-d H:i:s'),
            'fin' => $session->fin->format('Y-m-d H:i:s'),
            'statut' => 'planifiee',
        ])
        ->call('create')
        ->assertHasFormErrors(['formation_id']);
});

test('un formateur ne peut pas avoir deux sessions qui se chevauchent', function () {
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    $session = creerSession();
    $session->update(['formateur_id' => $formateur->id]);

    $autre = Formation::create(['slug' => 'adb-autre', 'titre' => 'Autre formation', 'active' => true]);

    $this->actingAs(creerAdmin());

    Livewire\Livewire::test(App\Filament\Resources\FormationSessions\Pages\CreateFormationSession::class)
        ->fillForm([
            'formation_id' => $autre->id,
            'formateur_id' => $formateur->id,
            'debut' => $session->debut->copy()->addHour()->format('Y-m-d H:i:s'),
            'fin' => $session->fin->copy()->addDay()->format('Y-m-d H:i:s'),
            'statut' => 'planifiee',
        ])
        ->call('create')
        ->assertHasFormErrors(['formateur_id']);
});

test('une session annulée libère le créneau', function () {
    $session = creerSession();
    $session->update(['statut' => 'annulee']);

    $this->actingAs(creerAdmin());

    Livewire\Livewire::test(App\Filament\Resources\FormationSessions\Pages\CreateFormationSession::class)
        ->fillForm([
            'formation_id' => $session->formation_id,
            'debut' => $session->debut->format('Y-m-d H:i:s'),
            'fin' => $session->fin->format('Y-m-d H:i:s'),
            'statut' => 'planifiee',
        ])
        ->call('create')
        ->assertHasNoFormErrors();
});

test('un admin voit la liste des formations', function () {
    creerSession();

    $this->actingAs(creerAdmin())
        ->get('/admin/formations')
        ->assertOk()
        ->assertSee('Formation DPO de test');
});

test('le tableau de bord affiche les compteurs et les prochaines sessions', function () {
    creerSession();

    $this->actingAs(creerAdmin())
        ->get('/admin')
        ->assertOk()
        ->assertSee('Sessions à venir')
        ->assertSee('Prochaines sessions')
        ->assertSee('Formation DPO de test');
});

test('un admin crée un formateur, qui reçoit un lien pour choisir son mot de passe', function () {
    Illuminate\Support\Facades\Notification::fake();

    $this->actingAs(creerAdmin());

    Livewire\Livewire::test(App\Filament\Resources\Formateurs\Pages\CreateFormateur::class)
        ->fillForm(['name' => 'Awa Formatrice', 'email' => 'awa@exemple.bj'])
        ->call('create')
        ->assertHasNoFormErrors();

    $formateur = User::where('email', 'awa@exemple.bj')->firstOrFail();

        expect($formateur->role_plateforme)->toBe('formateur')
            ->and($formateur->hasVerifiedEmail())->toBeTrue()
            ->and($formateur->currentTeam)->toBeNull(); // un compte formateur n'a pas d'espace Sitael

        Illuminate\Support\Facades\Notification::assertSentTo($formateur, App\Notifications\InvitationFormateur::class);
});

test('une adresse en majuscules est refusée pour un formateur', function () {
    $this->actingAs(creerAdmin());

    Livewire\Livewire::test(App\Filament\Resources\Formateurs\Pages\CreateFormateur::class)
        ->fillForm(['name' => 'Awa Formatrice', 'email' => 'Awa@Exemple.bj'])
        ->call('create')
        ->assertHasFormErrors(['email']);
});

test('un formateur ne peut pas gérer les autres formateurs', function () {
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    $this->actingAs($formateur)
        ->get('/admin/formateurs')
        ->assertForbidden();
});

test("l'invitation du formateur est en français et sans donnée personnelle", function () {
    $formateur = User::factory()->create(['name' => 'Awa Formatrice']);

    $mail = (new App\Notifications\InvitationFormateur('jeton-test'))->toMail($formateur);

    expect($mail->subject)->toBe('Votre accès formateur au back-office dpo.bj')
        ->and($mail->actionText)->toBe('Choisir mon mot de passe')
        ->and(implode(' ', $mail->introLines))->not->toContain('Awa');
});

test('après avoir choisi son mot de passe, un formateur est envoyé vers le back-office', function () {
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    $this->post('/reset-password', [
        'token' => $formateur->creerJetonMotDePasse(),
        'email' => $formateur->email,
        'password' => 'Formateur-Solide-2026!',
        'password_confirmation' => 'Formateur-Solide-2026!',
    ], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/admin/login'));
});

function creerFormateur(): User
{
    $formateur = User::factory()->create();
    $formateur->forceFill(['role_plateforme' => 'formateur'])->save();

    return $formateur;
}

test('un formateur ne voit que ses propres sessions', function () {
    $formateur = creerFormateur();

    creerSession()->update(['formateur_id' => $formateur->id]);

    $autre = Formation::create(['slug' => 'adb-autre', 'titre' => 'Formation du collègue', 'active' => true]);
    FormationSession::create(['formation_id' => $autre->id, 'debut' => now()->addMonth(), 'fin' => now()->addMonth()->addDay()]);

    $this->actingAs($formateur)
        ->get('/admin/formation-sessions')
        ->assertOk()
        ->assertSee('Formation DPO de test')
        ->assertDontSee('Formation du collègue');
});

test("un formateur ne peut pas ouvrir la session d'un collègue", function () {
    $session = creerSession();

    $this->actingAs(creerFormateur())
        ->get('/admin/formation-sessions/'.$session->id)
        ->assertNotFound();
});

test('un formateur consulte sans pouvoir créer ni modifier', function () {
    $formateur = creerFormateur();
    $session = creerSession();
    $session->update(['formateur_id' => $formateur->id]);

    $this->actingAs($formateur);

    $this->get('/admin/formation-sessions/'.$session->id)->assertOk();
    $this->get('/admin/formation-sessions/create')->assertForbidden();
    $this->get('/admin/formation-sessions/'.$session->id.'/edit')->assertForbidden();
    $this->get('/admin/formations/create')->assertForbidden();
});

test("le tableau de bord du formateur ne montre pas les chiffres de l'entreprise", function () {
    $this->actingAs(creerFormateur())
        ->get('/admin')
        ->assertOk()
        ->assertSee('Mes prochaines sessions')
        ->assertDontSee('Demandes de contact');
});

test('le formateur voit sa prochaine session avec le lien de la visio et ses statistiques', function () {
    $formateur = creerFormateur();
    creerSession()->update(['formateur_id' => $formateur->id, 'lien_visio' => 'https://visio.exemple.bj/dpo']);

    $this->actingAs($formateur)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Ma prochaine session')
        ->assertSee('Formation DPO de test')
        ->assertSee('Ouvrir la visio')
        ->assertSee('https://visio.exemple.bj/dpo', false)
        ->assertSee('Mes sessions à venir');
});

test("l'admin ne voit pas les blocs réservés au formateur", function () {
    $this->actingAs(creerAdmin())
        ->get('/admin')
        ->assertOk()
        ->assertDontSee('Ma prochaine session')
        ->assertDontSee('Mes sessions à venir');
});

test('un code de présence a 6 chiffres, expire en 15 minutes et se remplace le même jour', function () {
    $formateur = creerFormateur();
    $session = creerSession();

    $code = App\Models\CodePresence::generer($session, $formateur);

    expect($code->code)->toMatch('/^\d{6}$/')
        ->and($code->estValide())->toBeTrue()
        ->and((int) round(now()->diffInMinutes($code->expire_le)))->toBe(15);

    App\Models\CodePresence::generer($session, $formateur);

    expect(App\Models\CodePresence::where('formation_session_id', $session->id)->count())->toBe(1);
});

test('une seule présence par inscrit et par jour', function () {
    $inscription = creerSession()->inscriptions()->create(['nom' => 'Apprenant', 'email' => 'apprenant@exemple.bj']);

    $presence = ['inscription_id' => $inscription->id, 'jour' => today(), 'statut' => 'present', 'methode' => 'manuel'];
    App\Models\Presence::create($presence);

    expect(fn () => App\Models\Presence::create($presence))->toThrow(QueryException::class);
});

function sessionEnCours(User $formateur): FormationSession
{
    $session = creerSession();
    $session->update(['formateur_id' => $formateur->id, 'debut' => now()->subHour(), 'fin' => now()->addDays(2)]);

    return $session;
}

test('le formateur pointe un inscrit présent puis absent, avec une seule ligne par jour', function () {
    $formateur = creerFormateur();
    $inscription = sessionEnCours($formateur)->inscriptions()->create(['nom' => 'Apprenant Un', 'email' => 'un@exemple.bj']);

    $this->actingAs($formateur);

    Livewire\Livewire::test(App\Filament\Widgets\PresencesDuJour::class)
        ->call('marquer', $inscription->id, 'present')
        ->call('marquer', $inscription->id, 'absent');

    $presences = App\Models\Presence::where('inscription_id', $inscription->id)->get();

    expect($presences)->toHaveCount(1)
        ->and($presences->first()->statut)->toBe('absent')
        ->and($presences->first()->methode)->toBe('manuel')
        ->and($presences->first()->valide_par)->toBe($formateur->id);
});

test("un formateur ne peut pas pointer l'inscrit d'une autre session", function () {
    $formateur = creerFormateur();
    sessionEnCours($formateur);

    $autre = Formation::create(['slug' => 'adb-autre', 'titre' => 'Autre', 'active' => true]);
    $inscritAilleurs = FormationSession::create(['formation_id' => $autre->id, 'debut' => now(), 'fin' => now()->addDay()])
        ->inscriptions()->create(['nom' => 'Ailleurs', 'email' => 'ailleurs@exemple.bj']);

    $this->actingAs($formateur);

        Livewire\Livewire::test(App\Filament\Widgets\PresencesDuJour::class)
        ->call('marquer', $inscritAilleurs->id, 'present')
        ->assertNotFound();

    expect(App\Models\Presence::count())->toBe(0);
});

test('le formateur génère le code de présence de sa session en cours', function () {
    $formateur = creerFormateur();
    $session = sessionEnCours($formateur);

    $this->actingAs($formateur);

    Livewire\Livewire::test(App\Filament\Widgets\MaProchaineSession::class)->call('genererCode');

    expect(App\Models\CodePresence::where('formation_session_id', $session->id)->count())->toBe(1);
});

test('le formateur est prévenu quand on lui attribue une session et quand quelqu\'un s\'inscrit', function () {
    $formateur = creerFormateur();
    $session = creerSession();

    $session->update(['formateur_id' => $formateur->id]);
    $session->inscriptions()->create(['nom' => 'Awa Secrète', 'email' => 'awa@exemple.bj']);

    $titres = $formateur->notifications()->pluck('data')->pluck('title');
    

    expect($titres)->toContain('Une session vous a été attribuée')
        ->and($titres)->toContain('Nouvel inscrit à votre session')
        ->and($formateur->notifications()->pluck('data')->toJson())->not->toContain('Awa');
});