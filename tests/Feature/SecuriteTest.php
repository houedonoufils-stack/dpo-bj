<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

// ---------- Aides (préfixe sec) ----------

/** Le message affiché quand une limite est atteinte (« Réessayez dans 60 minutes. »). */
function secTrop(int $minutes): string
{
    return "Trop de tentatives. Réessayez dans {$minutes} minute".($minutes > 1 ? 's' : '').'.';
}

// ---------- En-têtes de sécurité ----------

test('le site public envoie les consignes de sécurité au navigateur', function () {
    $reponse = $this->get('/tarifs')->assertOk();

    $reponse->assertHeader('X-Content-Type-Options', 'nosniff');
    $reponse->assertHeader('X-Frame-Options', 'DENY');
    $reponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $reponse->assertHeaderMissing('X-Powered-By');

    $csp = $reponse->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("base-uri 'self'");
});

test('la page de connexion du back-office envoie aussi les consignes de sécurité', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('la page de connexion de Sitael envoie aussi les consignes de sécurité', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY');
});

test('hors production, pas de HTTPS obligatoire (HSTS) pour ne pas gêner le travail en local', function () {
    $this->get('/tarifs')->assertHeaderMissing('Strict-Transport-Security');
});

test('en production et en https, le navigateur doit toujours utiliser https (HSTS)', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('https://dpo.bj/tarifs')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

// ---------- Mot de passe oublié : on ne révèle pas si une adresse a un compte ----------

test('mot de passe oublié : une adresse sans compte reçoit le même message qu\'une adresse avec compte', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));

    $this->post(route('password.email'), ['email' => 'personne@exemple.bj'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentTo($user, ResetPassword::class);
});

test('mot de passe oublié : un deuxième envoi rapproché ne révèle pas non plus le compte', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));
});

// ---------- Limites de tentatives ----------

test('mot de passe oublié : 3 demandes par heure au plus pour une même adresse', function () {
    Notification::fake();

    foreach (range(1, 3) as $i) {
        $this->post(route('password.email'), ['email' => 'cible@exemple.bj'])->assertSessionHasNoErrors();
    }

    $this->post(route('password.email'), ['email' => 'cible@exemple.bj'])
        ->assertSessionHasErrors(['email' => secTrop(60)]);
});

test('mot de passe oublié : 5 demandes par quart d\'heure au plus depuis une même connexion', function () {
    Notification::fake();

    foreach (range(1, 5) as $i) {
        $this->post(route('password.email'), ['email' => "adresse{$i}@exemple.bj"])->assertSessionHasNoErrors();
    }

    $this->post(route('password.email'), ['email' => 'adresse6@exemple.bj'])
        ->assertSessionHasErrors(['email' => secTrop(15)]);
});

test('inscription : 10 essais par heure au plus depuis une même connexion', function () {
    foreach (range(1, 10) as $i) {
        $this->post(route('register.store'), [])->assertSessionHasErrors('email');
    }

    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['email' => secTrop(60)]);
});

test('connexion : 20 essais par minute au plus depuis une même connexion, toutes adresses confondues', function () {
    foreach (range(1, 20) as $i) {
        $this->post(route('login.store'), [
            'email' => "essai{$i}@exemple.bj",
            'password' => 'mauvais-mot-de-passe',
        ])->assertStatus(302);
    }

    $this->post(route('login.store'), [
        'email' => 'essai21@exemple.bj',
        'password' => 'mauvais-mot-de-passe',
    ])->assertTooManyRequests();
});

test('confirmation du mot de passe : 5 essais au plus, puis il faut attendre', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'mauvais'])
            ->assertSessionHasErrors('password');
    }

    $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'mauvais'])
        ->assertSessionHasErrors(['password' => secTrop(5)]);
});

// ---------- Injection SQL : les champs sont traités comme du texte ----------

test('une injection SQL dans la connexion est refusée comme un mauvais mot de passe', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => "' OR '1'='1' --",
        'password' => "' OR '1'='1' --",
    ]);

    $this->assertGuest();
    expect(User::count())->toBe(1);
    expect($user->fresh())->not->toBeNull();
});

test('une injection SQL dans le formulaire de contact est enregistrée comme du simple texte', function () {
    Notification::fake();
    $texte = "Robert'); DROP TABLE users; --";

    $this->post(route('site.contact.envoyer'), [
        'nom' => $texte,
        'organisation' => 'Test',
        'email' => 'test@exemple.bj',
        'objet' => array_key_first(\App\Models\DemandeContact::OBJETS),
        'message' => $texte,
    ])->assertRedirect();

    $this->assertDatabaseHas('demande_contacts', ['nom' => $texte]);
    expect(\Illuminate\Support\Facades\Schema::hasTable('users'))->toBeTrue();
});

// ---------- Aucune donnée envoyée à un site extérieur ----------

test("la pastille de profil du back-office est dessinée sur place, sans envoyer le nom ailleurs", function () {
    $admin = User::factory()->create(['name' => 'Awa Test']);
    $admin->forceFill(['role_plateforme' => 'admin', 'admin_principal' => true])->save();

    $image = (new \App\Filament\AvatarInitiales)->get($admin);
    expect($image)->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr($image, strlen('data:image/svg+xml;base64,'))))->toContain('>AT<');

    $this->actingAs($admin->fresh())->get('/admin')
        ->assertOk()
        ->assertDontSee('ui-avatars.com');
});

// ---------- Les consignes s'appliquent aussi aux pages de refus et aux pages connectées ----------

test("la page « mot de passe du site de test » porte aussi les consignes, sans la version de PHP", function () {
    config(['recette.active' => true, 'recette.utilisateur' => 'boss', 'recette.mot_de_passe' => 'secret-de-test']);

    $this->get('/tarifs')
        ->assertStatus(401)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeaderMissing('X-Powered-By');
});

test("une page vue par une personne connectée n'est jamais gardée en cache", function () {
    $user = User::factory()->create();

    $reponse = $this->actingAs($user)->get(route('profile.edit'));

    expect($reponse->headers->get('Cache-Control'))->toContain('no-store');
});

test("une page publique peut rester en cache normal (pas de no-store)", function () {
    expect($this->get('/tarifs')->headers->get('Cache-Control'))->not->toContain('no-store');
});
