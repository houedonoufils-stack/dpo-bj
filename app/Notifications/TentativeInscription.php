<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Prévient le titulaire d'une adresse que quelqu'un a essayé de créer un compte Sitael avec elle.
 * Envoyé au plus une fois par heure et par compte (CreateNewUser).
 * Aucune donnée sur la personne qui a essayé (ni IP, ni nom saisi).
 */
class TentativeInscription extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $le) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tentative d\'inscription avec votre adresse')
            ->greeting('Bonjour,')
            ->line("Le {$this->le}, quelqu'un a essayé de créer un compte Sitael avec votre adresse e-mail. Ce compte n'a pas été créé : votre adresse a déjà un compte.")
            ->line('Si c\'était vous, connectez-vous. Si vous avez oublié votre mot de passe, utilisez « Mot de passe oublié ».')
            ->action('Se connecter', route('login'))
            ->line('Si ce n\'était pas vous, vous n\'avez rien à faire : votre compte n\'a pas changé.')
            ->salutation('dpo.bj · notifications automatiques');
    }
}
