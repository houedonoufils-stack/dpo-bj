<?php

use App\Enums\AccesAdmin;
use App\Enums\EvenementSecurite;
use App\Filament\Resources\JournalSecurite\Pages\ListJournalSecurite;
use App\Models\JournalSecurite;
use App\Models\User;
use App\Support\AccesAdministrateurs;
use App\Support\ExportPaiements;
use App\Support\Reglages;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification as NotificationsLaravel;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

// ---------- Aides (préfixe js) ----------

/** Un compte : client (null), formateur ou admin. Un admin est co-administrateur sauf si $principal. */
function jsCompte(?string $role = null, bool $principal = false, ?array $acces = null): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role_plateforme' => $role,
        'admin_principal' => $principal,
        'acces_admin' => $acces,
    ])->save();

    return $user->fresh();
}

/** Les lignes d'un événement, de la plus ancienne à la plus récente. */
function jsLignes(EvenementSecurite $evenement)
{
    return JournalSecurite::query()->where('evenement', $evenement->value)->orderBy('id')->get();
}

// ---------- Connexions ----------

test('une connexion réussie à Sitael est notée, sans e-mail ni adresse IP', function () {
    $user = jsCompte();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $ligne = jsLignes(EvenementSecurite::ConnexionReussie)->sole();

    expect($ligne->compte_id)->toBe($user->id)
        ->and($ligne->espace)->toBe('sitael')
        ->and($ligne->niveau)->toBe('info')
        ->and(strlen((string) $ligne->source))->toBe(16);

    $tout = JournalSecurite::all()->toJson();
    expect($tout)->not->toContain($user->email)->not->toContain('127.0.0.1');
});

test('une connexion échouée note le compte visé s\'il existe, jamais l\'adresse tapée', function () {
    $user = jsCompte();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'mauvais-mdp']);
    $this->post(route('login.store'), ['email' => 'personne@exemple.bj', 'password' => 'mauvais-mdp']);

    $lignes = jsLignes(EvenementSecurite::ConnexionEchouee);

    expect($lignes)->toHaveCount(2)
        ->and($lignes[0]->compte_id)->toBe($user->id)
        ->and($lignes[0]->details)->toBe(['compte_existe' => true])
        ->and($lignes[1]->compte_id)->toBeNull()
        ->and($lignes[1]->details)->toBe(['compte_existe' => false]);

    $tout = JournalSecurite::all()->toJson();
    expect($tout)->not->toContain('personne@exemple.bj')->not->toContain('mauvais-mdp');
});

test('5 échecs sur un compte du back-office préviennent l\'administrateur principal, une seule fois', function () {
    $principal = jsCompte('admin', principal: true);
    $coAdmin = jsCompte('admin', acces: [AccesAdmin::TableauDeBord->value]);

    foreach (range(1, 5) as $i) {
        $this->post(route('login.store'), ['email' => $coAdmin->email, 'password' => 'mauvais']);
    }

    expect($principal->notifications()->count())->toBe(1);

    // Un 6e échec un peu plus tard ne renvoie pas d'alerte
    $this->travel(2)->minutes();
    $this->post(route('login.store'), ['email' => $coAdmin->email, 'password' => 'mauvais']);

    expect($principal->notifications()->count())->toBe(1);
});

test('des échecs sur un compte client ne déclenchent pas d\'alerte', function () {
    $principal = jsCompte('admin', principal: true);
    $client = jsCompte();

    foreach (range(1, 5) as $i) {
        $this->post(route('login.store'), ['email' => $client->email, 'password' => 'mauvais']);
    }

    expect($principal->notifications()->count())->toBe(0);
});

// ---------- Protections déclenchées ----------

test('une connexion bloquée (trop de tentatives) est notée', function () {
    $user = jsCompte();
    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'mauvais'])->assertTooManyRequests();

    $ligne = jsLignes(EvenementSecurite::LimiteAtteinte)->sole();
    expect($ligne->details['route'])->toBe('login.store')
        ->and($ligne->niveau)->toBe('alerte');
});

test('un formulaire bloqué (mot de passe oublié) est noté', function () {
    NotificationsLaravel::fake();

    foreach (range(1, 4) as $i) {
        $this->post(route('password.email'), ['email' => 'cible@exemple.bj']);
    }

    $ligne = jsLignes(EvenementSecurite::LimiteAtteinte)->sole();
    expect($ligne->details)->toBe(['route' => 'password.email', 'par' => 'email']);
});

test('un accès refusé est noté une seule fois par minute et par source', function () {
    $client = jsCompte();

    $this->actingAs($client)->get('/admin')->assertForbidden();
    $this->actingAs($client)->get('/admin')->assertForbidden();
    $this->actingAs($client)->get('/admin')->assertForbidden();

    $lignes = jsLignes(EvenementSecurite::AccesRefuse);
    expect($lignes)->toHaveCount(1)
        ->and($lignes[0]->espace)->toBe('back-office')
        ->and($lignes[0]->auteur_id)->toBe($client->id);

    // Une minute plus tard, une nouvelle ligne
    $this->travel(61)->seconds();
    $this->actingAs($client)->get('/admin')->assertForbidden();

    expect(jsLignes(EvenementSecurite::AccesRefuse))->toHaveCount(2);
});

// ---------- Changements sur les comptes ----------

test('désactiver un compte est noté avec l\'administrateur, sans le motif écrit', function () {
    $admin = jsCompte('admin', principal: true);
    $client = jsCompte();
    $this->actingAs($admin);

    $client->desactiver($admin, 'motif confidentiel');
    $client->reactiver();

    $desactive = jsLignes(EvenementSecurite::CompteDesactive)->sole();
    expect($desactive->compte_id)->toBe($client->id)
        ->and($desactive->auteur_id)->toBe($admin->id)
        ->and(jsLignes(EvenementSecurite::CompteReactive))->toHaveCount(1)
        ->and(JournalSecurite::all()->toJson())->not->toContain('motif confidentiel');
});

test('un mot de passe ou un e-mail modifié est noté, jamais leur valeur', function () {
    $user = jsCompte();

    $user->forceFill(['password' => 'NouveauSecret!2026', 'email' => 'nouvelle@exemple.bj'])->save();

    expect(jsLignes(EvenementSecurite::MotDePasseModifie))->toHaveCount(1)
        ->and(jsLignes(EvenementSecurite::EmailModifie))->toHaveCount(1)
        ->and(JournalSecurite::all()->toJson())->not->toContain('NouveauSecret')->not->toContain('nouvelle@exemple.bj');
});

test('la double authentification désactivée sur un compte du back-office alerte le principal', function () {
    $principal = jsCompte('admin', principal: true);
    $coAdmin = jsCompte('admin', acces: []);
    $coAdmin->forceFill(['app_authentication_secret' => 'SECRETDETEST1234'])->save();

    expect(jsLignes(EvenementSecurite::DeuxFacteursActivee))->toHaveCount(1);

    $coAdmin->forceFill(['app_authentication_secret' => null])->save();

    $ligne = jsLignes(EvenementSecurite::DeuxFacteursDesactivee)->sole();
    expect($ligne->details)->toBe(['porte' => 'back-office'])
        ->and($principal->notifications()->count())->toBe(1);
});

test('changer les accès d\'un co-administrateur est noté avec ce qui est ajouté et retiré', function () {
    $principal = jsCompte('admin', principal: true);
    $coAdmin = jsCompte('admin', acces: [AccesAdmin::TableauDeBord->value, AccesAdmin::Organisations->value]);

    AccesAdministrateurs::definir($coAdmin, [AccesAdmin::TableauDeBord->value, AccesAdmin::Reglages->value], $principal);

    $ligne = jsLignes(EvenementSecurite::AccesModifies)->last();
    expect($ligne->compte_id)->toBe($coAdmin->id)
        ->and($ligne->details['ajoutes'])->toContain('reglages')
        ->and($ligne->details['retires'])->toContain('organisations');
});

test('les réglages modifiés sont notés par leur nom, jamais par leur valeur', function () {
    $admin = jsCompte('admin', principal: true);

    Reglages::enregistrer(['emails.contact' => 'test-journal@exemple.bj'], $admin);

    $ligne = jsLignes(EvenementSecurite::ReglagesModifies)->sole();
    expect($ligne->details)->toBe(['reglages' => ['emails.contact']])
        ->and($ligne->auteur_id)->toBe($admin->id)
        ->and(JournalSecurite::all()->toJson())->not->toContain('test-journal@exemple.bj');
});

test('l\'export comptable est noté avec la période', function () {
    $this->actingAs(jsCompte('admin', principal: true));

    ExportPaiements::telecharger(now()->setDate(2026, 11, 1), now()->setDate(2026, 11, 30));

    $ligne = jsLignes(EvenementSecurite::ExportComptable)->sole();
    expect($ligne->details)->toBe(['du' => '2026-11-01', 'au' => '2026-11-30', 'payes_seulement' => true]);
});

// ---------- Le journal lui-même ----------

test('une ligne du journal ne peut être ni modifiée ni effacée', function () {
    jsCompte('formateur'); // donner un rôle crée une ligne « Rôle plateforme modifié »
    $ligne = jsLignes(EvenementSecurite::RoleModifie)->sole();

    $niveau = $ligne->niveau;
    $ligne->forceFill(['niveau' => 'info']);

    expect($ligne->save())->toBeFalse()
        ->and($ligne->fresh()->niveau)->toBe($niveau)
        ->and($ligne->delete())->toBeFalse()
        ->and(JournalSecurite::query()->whereKey($ligne->id)->exists())->toBeTrue();
});

test('les lignes de plus de 12 mois sont effacées automatiquement, pas les récentes', function () {
    jsCompte();
    $ancienne = new JournalSecurite;
    $ancienne->forceFill([
        'evenement' => EvenementSecurite::ConnexionReussie,
        'niveau' => 'info',
        'espace' => 'sitael',
        'created_at' => now()->subMonths(13),
    ])->save();
    $recentes = JournalSecurite::query()->where('created_at', '>', now()->subMonth())->count();

    Artisan::call('model:prune', ['--model' => [JournalSecurite::class]]);

    expect(JournalSecurite::query()->whereKey($ancienne->id)->exists())->toBeFalse()
        ->and(JournalSecurite::query()->count())->toBe($recentes);
});

// ---------- La page du back-office ----------

test('la page du journal : l\'administrateur principal, ou un co-administrateur avec l\'accès', function () {
    $this->actingAs(jsCompte('admin', principal: true))->get('/admin/journal-securite')->assertOk();
    $this->actingAs(jsCompte('admin', acces: [AccesAdmin::JournalSecurite->value]))->get('/admin/journal-securite')->assertOk();
    $this->actingAs(jsCompte('admin', acces: [AccesAdmin::Reglages->value]))->get('/admin/journal-securite')->assertForbidden();
    $this->actingAs(jsCompte('formateur'))->get('/admin/journal-securite')->assertForbidden();
});

test('un nouveau co-administrateur n\'a pas l\'accès au journal', function () {
    expect(AccesAdmin::parDefaut())->not->toContain(AccesAdmin::JournalSecurite);
});

test('la page affiche les événements', function () {
    $principal = jsCompte('admin', principal: true);
    $client = jsCompte();
    $client->forceFill(['password' => 'AutreSecret!2026'])->save();
    $ligne = jsLignes(EvenementSecurite::MotDePasseModifie)->sole();

    $this->actingAs($principal);

    Livewire::test(ListJournalSecurite::class)
        ->assertCanSeeTableRecords([$ligne])
        ->assertSee('Mot de passe modifié')
        ->assertSee('Compte n° '.$client->id);
});
