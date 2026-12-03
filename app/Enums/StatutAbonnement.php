<?php

namespace App\Enums;

/** Où en est l'abonnement d'une organisation. */
enum StatutAbonnement: string
{
    /** Offre choisie, paiement pas encore reçu. */
    case EnAttente = 'en_attente';

    /** Payé : valable jusqu'à la date de fin. */
    case Actif = 'actif';

    /** Abandonné (par exemple, une autre offre choisie avant de payer). */
    case Annule = 'annule';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente de paiement',
            self::Actif => 'Actif',
            self::Annule => 'Annulé',
        };
    }
}