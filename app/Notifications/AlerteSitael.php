<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Une alerte affichée dans la cloche 🔔 de Sitael (pas d'e-mail).
 * Règle : aucune donnée personnelle dans le texte (pas de nom de personne).
 */
class AlerteSitael extends Notification
{
    use Queueable;

    public function __construct(
        public string $titre,
        public string $texte,
        public ?string $lien = null,
    ) {
        //
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Ce qui est enregistré dans la colonne « data » de la table notifications.
     *
     * @return array{titre: string, texte: string, lien: ?string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'titre' => $this->titre,
            'texte' => $this->texte,
            'lien' => $this->lien,
        ];
    }
}