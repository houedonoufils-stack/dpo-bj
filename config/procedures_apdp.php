<?php

/*
|--------------------------------------------------------------------------
| Procédures de l'APDP : contrôles, mises en demeure, injonctions, sanctions
|--------------------------------------------------------------------------
| Cahier §3.12 et entité « Procédure APDP » du §3.13.
| Les articles et les délais chiffrés viennent du cahier. Les libellés et le
| modèle de procédure d'accueil sont des PROPOSITIONS, à valider par le juriste.
*/

return [

    /*
    | Les types de procédure.
    | - delai_defaut : le délai proposé à la saisie (en jours) ;
    | - delai_max    : le délai le plus long accepté (art. 452 : 8 jours au plus) ;
    | - delai_fixe   : un délai qui ne se change pas (art. 457 à 459 : 15 jours) ;
    | - delai_requis : le délai doit être saisi (il figure sur le courrier de l'APDP).
    */
    'types' => [
        'controle' => [
            'label' => "Contrôle de l'APDP",
            'article' => 'art. 486 à 489',
            'delai_defaut' => null,
            'delai_max' => null,
            'delai_fixe' => null,
            'delai_requis' => false,
            'reponse' => 'Suites données au contrôle',
        ],
        'mise_en_demeure' => [
            'label' => 'Mise en demeure',
            'article' => 'art. 452',
            'delai_defaut' => 8,
            'delai_max' => 8,
            'delai_fixe' => null,
            'delai_requis' => true,
            'reponse' => 'Mise en conformité envoyée à l\'APDP',
        ],
        'injonction' => [
            'label' => 'Injonction',
            'article' => 'art. 456',
            'delai_defaut' => null,
            'delai_max' => null,
            'delai_fixe' => null,
            'delai_requis' => true,
            'reponse' => 'Exécution de l\'injonction',
        ],
        'procedure_sanction' => [
            'label' => 'Procédure de sanction : observations',
            'article' => 'art. 457 à 459',
            'delai_defaut' => 15,
            'delai_max' => null,
            'delai_fixe' => 15,
            'delai_requis' => true,
            'reponse' => 'Observations déposées',
        ],
        'sanction' => [
            'label' => 'Décision de sanction',
            'article' => 'art. 455 et 461',
            'delai_defaut' => null,
            'delai_max' => null,
            'delai_fixe' => null,
            'delai_requis' => false,
            'reponse' => 'Suites données à la décision',
        ],
    ],

    // Alerte au DPO et au responsable quelques jours avant l'échéance (PROPOSITION)
    'jours_alerte_avant' => 3,

    /*
    | Le rappel des pouvoirs de l'APDP lors d'un contrôle (§3.12, art. 486 à 489).
    | Seuls les points cités par le cahier : à compléter par le juriste.
    */
    'pouvoirs' => [
        "Les agents de l'APDP peuvent accéder aux locaux professionnels entre 6 h et 21 h (art. 486 à 489).",
        "Ils peuvent demander la communication des documents utiles au contrôle, quel qu'en soit le support (art. 486 à 489).",
    ],

    /*
    | Le modèle de procédure interne d'accueil d'un contrôle (§3.12) : PROPOSITION,
    | que chaque organisation adapte et enregistre dans Sitael.
    */
    'modele_accueil' => <<<'TXT'
1. La personne de l'accueil fait patienter les agents de l'APDP dans une salle, et prévient tout de suite le responsable du traitement et le DPO.
2. Le responsable ou le DPO vérifie la qualité des agents (carte professionnelle, ordre de mission) et note l'heure d'arrivée.
3. Une personne désignée accompagne les agents pendant toute la visite.
4. Le DPO rassemble les documents de conformité : registre des traitements, récépissés et autorisations de l'APDP, analyses d'impact, registre des violations.
5. Chaque document remis est listé ; l'organisation garde une copie de tout ce qui est remis.
6. À la fin du contrôle, le responsable relit le procès-verbal avant de le signer, et en garde un exemplaire.
7. Le contrôle est enregistré dans Sitael (Contrôles et injonctions), avec ses suites.
TXT,

];