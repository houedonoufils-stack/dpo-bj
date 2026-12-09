<?php

/*
|--------------------------------------------------------------------------
| Analyse d'impact (AIPD) : cahier §3.8, art. 424, 428 et 429
|--------------------------------------------------------------------------
| Listes paramétrables : à compléter quand l'APDP publie ses listes,
| et à faire valider par le juriste. Les libellés sont des PROPOSITIONS.
*/

return [

    /*
    | Les déclencheurs d'une AIPD (art. 428). Les 3 premiers sont cités par le cahier.
    | 'apdp' : la place pour les listes publiées par l'APDP (vide tant qu'il n'y en a pas).
    */
    'declencheurs' => [
        'evaluation_automatisee' => "Évaluation systématique et automatisée d'aspects personnels (profilage), avec des effets juridiques ou importants pour les personnes",
        'sensibles_grande_echelle' => 'Traitement à grande échelle de données sensibles ou de données relatives aux condamnations et infractions',
        'surveillance_lieux_publics' => "Surveillance systématique à grande échelle d'un lieu accessible au public (vidéosurveillance…)",
    ],

    // Les listes publiées par l'APDP (art. 428) : à ajouter ici, clé => libellé
    'declencheurs_apdp' => [],

    /*
    | La check-list de protection dès la conception et par défaut (art. 424),
    | avec les 4 points cités par le cahier.
    */
    'conception' => [
        'minimisation' => 'Minimisation : seules les données nécessaires à la finalité sont collectées',
        'pseudonymisation' => 'Pseudonymisation ou chiffrement des données quand c\'est possible',
        'acces_limites' => 'Accès limités aux seules personnes qui en ont besoin',
        'parametres_defaut' => 'Paramètres protecteurs par défaut (les options les moins intrusives sont activées)',
    ],

    /*
    | La grille gravité × vraisemblance (§3.8), de 1 à 4.
    | Échelle habituelle des analyses d'impact : PROPOSITION à valider.
    */
    'echelle' => [
        1 => 'Négligeable',
        2 => 'Limitée',
        3 => 'Importante',
        4 => 'Maximale',
    ],

    // Un risque est « élevé » si la gravité ET la vraisemblance atteignent ce niveau (PROPOSITION)
    'seuil_risque_eleve' => 3,

    /*
    | La consultation préalable de l'APDP (art. 429) : réponse écrite sous 8 semaines,
    | prorogeable de 6 semaines, avec information du responsable sous 30 jours.
    */
    'consultation' => [
        'semaines_reponse' => 8,
        'semaines_prorogation' => 6,
        'jours_information_prorogation' => 30,
    ],

    // Réexamen de l'AIPD : PROPOSITION, tous les 3 ans au plus, ou dès que le risque change (§3.8)
    'reexamen_annees' => 3,

];