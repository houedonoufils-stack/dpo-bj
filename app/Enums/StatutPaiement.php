<?php

namespace App\Enums;

/** Où en est un paiement FedaPay. */
enum StatutPaiement: string
{
    /** Transaction créée, le client est sur la page FedaPay. */
    case EnAttente = 'en_attente';

    /** Payé : FedaPay a confirmé la transaction. */
    case Paye = 'paye';

    /** Refusé par FedaPay (solde insuffisant, code faux…). */
    case Refuse = 'refuse';

    /** Annulé par le client sur la page FedaPay, ou expiré. */
    case Annule = 'annule';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'En cours',
            self::Paye => 'Payé',
            self::Refuse => 'Échoué',
            self::Annule => 'Annulé',
        };
    }
}