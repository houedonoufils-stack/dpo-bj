<?php

/**
 * Réglages du module « Formation à la protection des données » (cahier §3.12).
 *
 * ⚠️ Les thèmes et la durée de validité sont des PROPOSITIONS, à faire valider par le boss.
 * ⚠️ Les ressources APDP et les vidéos restent VIDES tant que le boss ne les fournit pas :
 *    on n'invente aucun lien.
 */
return [

    /*
    | Les thèmes de sensibilisation (proposition).
    | La clé est enregistrée en base, le libellé est affiché au client.
    */
    'themes' => [
        'bases'             => 'Les bases de la protection des données (Livre V du Code du numérique)',
        'droits_personnes'  => 'Les droits des personnes concernées',
        'securite'          => 'La sécurité des données (mots de passe, postes de travail, partages)',
        'violations'        => 'Reconnaître et signaler une violation de données',
        'videosurveillance' => 'La vidéosurveillance',
        'donnees_sante'     => 'Les données de santé et les données sensibles',
        'prospection'       => 'La prospection commerciale et le consentement',
        'autre'             => 'Autre thème',
    ],

    /*
    | Les modes de sensibilisation.
    */
    'modes' => [
        'presentiel' => 'En présentiel',
        'en_ligne'   => 'En ligne',
        'academie'   => 'Académie dpo.bj',
    ],

    /*
    | Durée pendant laquelle une sensibilisation compte dans le pourcentage (proposition).
    | Après ce délai, la personne doit être sensibilisée à nouveau.
    | null = une sensibilisation compte pour toujours.
    */
    'validite_mois' => 12,

    /*
    | Les ressources de l'APDP (guides, délibérations, fiches pratiques).
    | À remplir avec des liens OFFICIELS fournis par le boss. Format :
    |   ['titre' => 'Guide …', 'url' => 'https://…', 'description' => '…'],
    */
    'ressources_apdp' => [],

    /*
    | Les vidéos tutorielles, rangées par module de Sitael.
    | À remplir quand les vidéos existent. Format :
    |   'violations' => [
    |       ['titre' => 'Déclarer une violation', 'url' => 'https://…'],
    |   ],
    | Clés possibles : registre, formalites, violations, audit_analyse_impact,
    | injonctions, rapport_annuel, formation.
    */
    'videos' => [],

];