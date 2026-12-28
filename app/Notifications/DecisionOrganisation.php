<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Prévient le titulaire que l'équipe dpo.bj a accepté ou refusé son organisation.
 *
 * Le motif d'un refus n'est pas écrit dans l'e-mail : il s'affiche dans Sitael, après connexion.
 * Aucune donnée personnelle dans le message.
 */
class DecisionOrganisation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $slug,
        public bool $acceptee,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->greeting('Bonjour,');

        if ($this->acceptee) {
            return $message
                ->subject('Votre organisation est acceptée sur Sitael')
                ->line("L'équipe dpo.bj a vérifié et accepté votre organisation.")
                ->line('Vous pouvez maintenant choisir votre offre et la payer, puis commencer votre mise en conformité.')
                ->action('Choisir mon offre', url("/organisations/{$this->slug}/abonnement"))
                ->salutation('dpo.bj · notifications automatiques');
        }

        return $message
            ->subject("Votre organisation n'a pas été acceptée sur Sitael")
            ->line("L'équipe dpo.bj n'a pas pu accepter votre organisation.")
            ->line('Connectez-vous à Sitael pour lire la raison, ou écrivez-nous depuis la page Contact du site.')
            ->action('Voir la raison', url("/{$this->slug}/en-attente"))
            ->salutation('dpo.bj · notifications automatiques');
    }
}
