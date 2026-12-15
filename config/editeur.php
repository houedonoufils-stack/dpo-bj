<?php

/*
|--------------------------------------------------------------------------
| Informations légales de l'éditeur de dpo.bj
|--------------------------------------------------------------------------
| Société éditrice : HOUEDONOU & FILS SARL, qui édite aussi sedjro.africa.
| Décision du boss (09/12/2026) : mêmes informations que les mentions légales
| de sedjro.africa, sans ce qui est propre à Sedjro (santé, hébergeur NUBEVIA).
*/

return [

    'raison_sociale' => env('EDITEUR_RAISON_SOCIALE', 'HOUEDONOU & FILS'),
    'forme_juridique' => env('EDITEUR_FORME', 'SARL au capital de 1 000 000 FCFA'),
    'siege' => env('EDITEUR_SIEGE', 'Lot 147 Foun-Foun Sodji, Porto-Novo, République du Bénin'),

    // Où nous trouver (pied de page et page Contact) : le bureau, qui peut différer du siège social
    'bureau' => env('EDITEUR_BUREAU', "Lot 47 Akonaboè, Porto-Novo, entre la place de l'Unité et le commissariat du 5ᵉ arrondissement"),
    'rccm' => env('EDITEUR_RCCM', 'RB/PNO/24 B 5316 du 17/05/2024'),
    'ifu' => env('EDITEUR_IFU', '320 265 9045 743'),
    'telephone' => env('EDITEUR_TELEPHONE', '+229 01 6161 4747'),
    'directeur_publication' => env('EDITEUR_DIRECTEUR_PUBLICATION', 'M. GBENOU Habib Isaac, Directeur Général'),

    // Les adresses qui fonctionnent aujourd'hui. Quand contact@dpo.bj et dpo@dpo.bj
    // seront créées, on changera seulement ces 2 lignes (ou le .env).
    'email_site' => env('EDITEUR_EMAIL', 'dpo@houedonou.com'),
    'email_directeur' => env('EDITEUR_EMAIL_DIRECTEUR', 'houedonou.fils@gmail.com'),

    // Hébergeur : Hostinger. Pour le Bénin, l'entité contractante est Hostinger International Ltd
    // (conditions générales de Hostinger). À vérifier sur la facture : hPanel → Facturation.
    'hebergeur' => [
        'nom' => env('HEBERGEUR_NOM', 'Hostinger International Ltd'),
        'adresse' => env('HEBERGEUR_ADRESSE', '61 Lordou Vironos Street, 6023 Larnaca, Chypre'),
        'site' => env('HEBERGEUR_SITE', 'https://www.hostinger.com'),
        // Le serveur s'appelle « fr-int-… » : à vérifier dans hPanel → Hébergement → Détails.
        'pays_serveurs' => env('HEBERGEUR_PAYS_SERVEURS', 'France'),
    ],

    // Formalités de dpo.bj auprès de l'APDP pour ses propres traitements
    'recepisse_apdp' => env('EDITEUR_RECEPISSE_APDP', 'N°2025-002/APDP/PT/AP/CFRI/SA'),

    // Formalité APDP pour le transfert vers l'hébergeur (art. 391) : la phrase ne s'affiche
    // que lorsque la référence est renseignée (on n'écrit pas une formalité qui n'existe pas).
    'transfert_apdp' => env('EDITEUR_TRANSFERT_APDP'),

    // Tribunaux compétents : Cotonou, comme sedjro.africa (décision du boss)
    'tribunal' => env('EDITEUR_TRIBUNAL', 'Cotonou'),

    // Conservation des données des formations : PROPOSITION à faire valider par le boss
    'conservation_formation' => env('EDITEUR_CONSERVATION_FORMATION', '3 ans après la fin de la formation, puis suppression'),

    // L'adresse de l'APDP pour les réclamations (reprise des mentions de sedjro.africa)
    'apdp_email' => 'contact@apdp.bj',

    'politique_mise_a_jour' => '09/12/2026',

];