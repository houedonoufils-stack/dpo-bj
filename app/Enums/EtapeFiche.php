<?php

namespace App\Enums;

/**
 * Où en est une fiche du registre dans le circuit de validation
 * (cahier, sections 2.3 et 6.2) : le référent remplit, le DPO vérifie, le responsable valide.
 */
enum EtapeFiche: string
{
    /** En cours de rédaction (par le référent à qui elle est confiée, ou le DPO). */
    case Brouillon = 'brouillon';

    /** Envoyée au DPO, qui la vérifie et la complète. */
    case AVerifier = 'a_verifier';

    /** Vérifiée par le DPO : attend la validation du responsable du traitement. */
    case AValider = 'a_valider';

    /** Validée et signée par le responsable du traitement. */
    case Validee = 'validee';

    /** Renvoyée pour correction, avec un commentaire. */
    case Renvoyee = 'renvoyee';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::AVerifier => 'À vérifier (DPO)',
            self::AValider => 'À valider',
            self::Validee => 'Validée',
            self::Renvoyee => 'Renvoyée pour correction',
        };
    }

    /**
     * Le référent peut encore la modifier (elle est « chez lui »).
     */
    public function chezLeReferent(): bool
    {
        return $this === self::Brouillon || $this === self::Renvoyee;
    }
}