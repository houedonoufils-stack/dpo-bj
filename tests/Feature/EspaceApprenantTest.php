<?php

use App\Models\CodePresence;
use App\Models\Formation;
use App\Models\FormationSession;

use App\Models\Presence;
use App\Models\User;
use App\Support\EspaceApprenant;


/** Une session qui se déroule en ce moment, avec un apprenant inscrit par son e-mail. */
function sessionApprenant(string $email = 'koffi@exemple.bj'): array
{
    $formation = Formation::create(['slug' => 'adb-apprenant', 'titre' => 'Formation apprenant', 'active' => true]);

    $session = FormationSession::create([
        'formation_id' => $formation->id,
        'debut' => now()->subHour(),
        'fin' => now()->addDays(2),
    ]);

    $inscription = $session->inscriptions()->create(['nom' => 'Koffi Test', 'email' => $email]);

    return [$session, $inscription];
}

function apprenantConfirme(string $email = 'koffi@exemple.bj'): User
{
    return User::factory()->create(['email' => $email, 'email_verified_at' => now()]);
}

test("un compte confirmé est relié aux inscriptions faites avec son adresse, même en majuscules", function () {
    [, $inscription] = sessionApprenant('Koffi@Exemple.bj');
    $user = apprenantConfirme('koffi@exemple.bj');

    EspaceApprenant::relierInscriptions($user);

    expect($inscription->fresh()->user_id)->toBe($user->id);
});

test("un compte dont l'adresse n'est pas confirmée n'est relié à aucune inscription", function () {
    [, $inscription] = sessionApprenant();
    $user = User::factory()->unverified()->create(['email' => 'koffi@exemple.bj']);

    EspaceApprenant::relierInscriptions($user);

    expect($inscription->fresh()->user_id)->toBeNull();
});

test("le tableau de bord de l'apprenant présente sa session en cours et ses formations", function () {
    sessionApprenant();
    $donnees = EspaceApprenant::pour(apprenantConfirme());

    expect($donnees['sessionEnCours']['titre'])->toBe('Formation apprenant')
        ->and($donnees['sessionEnCours']['totalJours'])->toBe(3)
        ->and($donnees['sessionEnCours']['presenceDuJour'])->toBeFalse()
        ->and($donnees['stats']['formations'])->toBe(1)
        ->and($donnees['formations'][0]['etat'])->toBe('en_cours');
});

test("l'apprenant valide sa présence avec le bon code du jour", function () {
    [$session, $inscription] = sessionApprenant();
    $user = apprenantConfirme();
    $code = CodePresence::generer($session, User::factory()->create());

    $this->actingAs($user)
        ->post('/presence', ['code' => $code->code])
        ->assertSessionHasNoErrors();

    $presence = Presence::where('inscription_id', $inscription->id)->first();

    expect($presence->statut)->toBe('present')
        ->and($presence->methode)->toBe('code')
        ->and(EspaceApprenant::pour($user)['sessionEnCours']['presenceDuJour'])->toBeTrue();
});

test('un mauvais code ou un code expiré est refusé', function () {
    [$session] = sessionApprenant();
    $user = apprenantConfirme();
    $code = CodePresence::generer($session, User::factory()->create());

    $faux = $code->code === '000000' ? '111111' : '000000';

    $this->actingAs($user)->post('/presence', ['code' => $faux])->assertSessionHasErrors('code');

    $code->update(['expire_le' => now()->subMinute()]);

    $this->actingAs($user)->post('/presence', ['code' => $code->code])->assertSessionHasErrors('code');

    expect(Presence::count())->toBe(0);
});

test("sans session en cours, la saisie du code est refusée", function () {
    $user = apprenantConfirme();

    $this->actingAs($user)->post('/presence', ['code' => '123456'])->assertSessionHasErrors('code');
});

test("un compte non confirmé ne peut pas saisir de code", function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->post('/presence', ['code' => '123456'])->assertRedirect();

    expect(Presence::count())->toBe(0);
});

test('la saisie du code est limitée pour empêcher de le deviner', function () {
    $user = apprenantConfirme();

    foreach (range(1, 10) as $essai) {
        $this->actingAs($user)->post('/presence', ['code' => '123456']);
    }

    $this->actingAs($user)->post('/presence', ['code' => '123456'])->assertStatus(429);
});