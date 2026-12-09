<?php

use App\Notifications\NouvelleDemandeContact;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

function demandeDeTest(array $modifs = []): array
{
    return array_merge([
        'nom' => 'Awa Dossou',
        'organisation' => 'Clinique Exemple',
        'email' => 'awa@exemple.bj',
        'objet' => 'demo',
        'message' => 'Bonjour, je souhaite une démo.',
    ], $modifs);
}

test("une nouvelle demande prévient l'adresse de contact", function () {
    Notification::fake();

    $this->post('/contact', demandeDeTest());

    Notification::assertSentOnDemand(
        NouvelleDemandeContact::class,
        fn ($notification, $canaux, $destinataire) => $destinataire->routes['mail'] === config('dpo.emails.contact')
    );
});

test("un robot ne déclenche aucune notification", function () {
    Notification::fake();

    $this->post('/contact', demandeDeTest(['site_web' => 'http://spam.example']));

    Notification::assertNothingSent();
});

test("la notification passe par la file d'attente", function () {
    expect(new NouvelleDemandeContact(1, 'Demander une démo', '24/11/2026 à 10:00'))
        ->toBeInstanceOf(ShouldQueue::class);
});

test("l'e-mail ne contient aucune donnée personnelle", function () {
    $mail = (new NouvelleDemandeContact(12, 'Demander une démo', '24/11/2026 à 10:00'))
        ->toMail(new AnonymousNotifiable);

    // L'objet de l'e-mail
    expect($mail->subject)->toBe('Nouvelle demande de contact n° 12');

    // Le corps de l'e-mail
    expect((string) $mail->render())
        ->toContain('Numéro : 12')
        ->toContain('Demander une démo')
        ->not->toContain('Awa Dossou')
        ->not->toContain('awa@exemple.bj');
});