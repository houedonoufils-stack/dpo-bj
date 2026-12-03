<?php

namespace App\Enums;

/**
 * Ce qu'un membre peut faire dans l'outil de conformité de son organisation.
 * Les modules (registre, AIPD, violations…) vérifieront ces permissions.
 */
enum PermissionConformite: string
{
    /** Voir le registre, les dossiers et les tableaux de bord. */
    case Consulter = 'conformite:consulter';

    /** Remplir les fiches de traitement et les tâches. */
    case RenseignerFiches = 'conformite:renseigner';

    /** Valider les fiches et signer les dossiers APDP (responsable du traitement). */
    case ValiderDossiers = 'conformite:valider';

    /** Tout gérer : demandes de droits, AIPD, violations, rapport annuel (DPO). */
    case GererConformite = 'conformite:gerer';

    /** Présenter l'organisation (onboarding) : responsable du traitement et DPO. */
    case PresenterOrganisation = 'conformite:presenter';
}