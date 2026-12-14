<?php

use App\Enums\EvenementSecurite;
use App\Models\JournalSecurite;
use App\Models\User;
use App\Notifications\TentativeInscription;
use Illuminate\Support\Facades\Notification;

// ---------- Aides (préfixe ins) ----------

/** Les champs d'une inscription valide, à compléter. */
function insFormulaire(array $champs = []): array
{
    return array_merge([
        'name' => 'Nouvelle Personne',
        'email' => 'nouvelle@exemple.bj',
        'password' => 'Un-Mot-De-Passe-Solide-2026!',
        'password_confirmation' => 'Un-Mot-De-Passe-Solide-2026!',
    ], $champs);
}

function insLignes(EvenementSecurite $evenement): int
{
    return JournalSecurite::query()->where('evenement', $evenement->value)->count();
}

// ---------- Adresse déjà inscrite ----------

test('une inscription avec une adresse déjà inscrite est refusée et son titulaire est prévenu', function () {
    Notification::fake();
    $titulaire = User::factory()->create(['email' => 'deja@exemple.bj']);

    $this->post(route('register.store'), insFormulaire(['email' => 'deja@exemple.bj']))
        ->assertSessionHasErrors(['email' => 'Impossible de créer un compte avec cette adresse. Si elle est à vous, connectez-vous ou utilisez « Mot de passe oublié ».']);

    $this->assertGuest();
    expect(User::query()->where('email', 'deja@exemple.bj')->count())->toBe(1);
    Notification::assertSentTo($titulaire, TentativeInscription::class);
    expect(insLignes(EvenementSecurite::InscriptionAdresseExistante))->toBe(1);
});

test('le titulaire n\'est prévenu qu\'une fois par heure, même si on insiste', function () {
    Notification::fake();
    $titulaire = User::factory()->create(['email' => 'deja@exemple.bj']);

    foreach (range(1, 3) as $i) {
        $this->post(route('register.store'), insFormulaire(['email' => 'deja@exemple.bj']));
    }

    Notification::assertSentToTimes($titulaire, TentativeInscription::class, 1);
    expect(insLignes(EvenementSecurite::InscriptionAdresseExistante))->toBe(3);
});

test('l\'adresse est reconnue même écrite en majuscules', function () {
    Notification::fake();
    $titulaire = User::factory()->create(['email' => 'deja@exemple.bj']);

    $this->post(route('register.store'), insFormulaire(['email' => 'DEJA@Exemple.bj']));

    Notification::assertSentTo($titulaire, TentativeInscription::class);
});

test('l\'e-mail d\'alerte ne contient aucune donnée sur la personne qui a essayé', function () {
    $mail = (new TentativeInscription('14/12/2026 à 16:00'))->toMail(User::factory()->make());
    $texte = implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines);

    expect($texte)->toContain('14/12/2026 à 16:00')
        ->not->toContain('Nouvelle Personne')
        ->not->toContain('127.0.0.1');
});

// ---------- Champ piège contre les robots ----------

test('un robot qui remplit le champ piège ne crée aucun compte, et c\'est noté', function () {
    $this->post(route('register.store'), insFormulaire(['site_web' => 'https://spam.example']))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::query()->where('email', 'nouvelle@exemple.bj')->exists())->toBeFalse()
        ->and(insLignes(EvenementSecurite::RobotBloque))->toBe(1);
});

test('une personne (champ piège vide) s\'inscrit normalement', function () {
    $this->post(route('register.store'), insFormulaire(['site_web' => '']))
        ->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

// ---------- Format de l'adresse e-mail ----------

test('une adresse mal formée est refusée à l\'inscription', function (string $email) {
    $this->post(route('register.store'), insFormulaire(['email' => $email]))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
})->with([
    'trois @' => 'cossi@@@gmail.com',
    'sans point' => 'cossi@gmail',
    'sans domaine' => 'cossi@',
    'espace' => 'cossi @gmail.com',
]);

test('une adresse mal formée est refusée dans le profil et le formulaire de contact', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => 'cossi@gmail'])
        ->assertSessionHasErrors('email');

    auth()->logout();

    $this->post(route('site.contact.envoyer'), [
        'nom' => 'Test',
        'organisation' => 'Test',
        'email' => 'cossi@@@gmail.com',
        'objet' => array_key_first(\App\Models\DemandeContact::OBJETS),
    ])->assertSessionHasErrors('email');
});
