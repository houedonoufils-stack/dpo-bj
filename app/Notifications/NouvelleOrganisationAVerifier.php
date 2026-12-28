<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Prévient l'équipe dpo.bj qu'une nouvelle organisation attend sa vérification.
 *
 * Par sécurité, l'e-mail ne contient ni le nom de l'organisation ni aucune donnée personnelle :
 * seulement son numéro, à ouvrir dans le back-office.
 */
class NouvelleOrganisationAVerifier extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $organisationId) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Nouvelle organisation à vérifier (n° {$this->organisationId})")
            ->greeting('Bonjour,')
            ->line('Une nouvelle organisation a été créée dans Sitael. Elle attend votre vérification avant de pouvoir choisir une offre.')
            ->line("Numéro de l'organisation : {$this->organisationId}")
            ->action('Ouvrir le back-office', url("/admin/organisations/{$this->organisationId}"))
            ->line('Par sécurité, ce message ne contient aucune donnée personnelle.')
            ->salutation('dpo.bj · notifications automatiques');
    }
}
