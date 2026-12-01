<?php

/*
|--------------------------------------------------------------------------
| Informations légales de l'éditeur de dpo.bj
|--------------------------------------------------------------------------
| Société éditrice : HOUEDONOU & FILS SARL, qui édite aussi sedjro.africa.
| Source : mentions légales de sedjro.africa (mises à jour le 16/11/2026).
| Une valeur null s'affiche « à compléter » : on n'invente jamais une
| information légale.
*/

return [

    'raison_sociale' => env('EDITEUR_RAISON_SOCIALE', 'HOUEDONOU & FILS'),
    'forme_juridique' => env('EDITEUR_FORME', 'SARL au capital de 1 000 000 FCFA'),
    'siege' => env('EDITEUR_SIEGE', 'Lot 147 Foun-Foun Sodji, Porto-Novo, République du Bénin'),
    'rccm' => env('EDITEUR_RCCM', 'RB/PNO/24 B 5316 du 17/05/2024'),
    'ifu' => env('EDITEUR_IFU', '320 265 9045 743'),
    'telephone' => env('EDITEUR_TELEPHONE', '+229 01 6161 4747'),
    'directeur_publication' => env('EDITEUR_DIRECTEUR_PUBLICATION', 'M. GBENOU Habib Isaac, Directeur Général'),

    // Hébergeur : Hostinger, hors du Bénin (depuis le 29/11/2026).
    // L'entité exacte et son adresse figurent sur la facture Hostinger (hPanel → Facturation).
    // Le pays des serveurs figure dans hPanel → Hébergement → Détails.
    'hebergeur' => [
        'nom' => env('HEBERGEUR_NOM', 'Hostinger'),
        'adresse' => env('HEBERGEUR_ADRESSE'),
        'site' => env('HEBERGEUR_SITE', 'https://www.hostinger.com'),
        'pays_serveurs' => env('HEBERGEUR_PAYS_SERVEURS'),
    ],

    // Formalités de dpo.bj auprès de l'APDP pour ses propres traitements
    'recepisse_apdp' => env('EDITEUR_RECEPISSE_APDP', 'N°2025-002/APDP/PT/AP/CFRI/SA'),

    // Formalité APDP pour le transfert vers l'hébergeur (art. 391) : à renseigner une fois faite
    'transfert_apdp' => env('EDITEUR_TRANSFERT_APDP'),

    // Ville des tribunaux compétents : à confirmer par le boss
    'tribunal' => env('EDITEUR_TRIBUNAL'),

    // Conservation des données des formations (inscriptions, présences) : à décider par le boss
    'conservation_formation' => env('EDITEUR_CONSERVATION_FORMATION'),

    'politique_mise_a_jour' => '01/12/2026',

];