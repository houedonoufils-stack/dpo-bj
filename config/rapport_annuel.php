<?php

/*
|--------------------------------------------------------------------------
| Rapport annuel à l'APDP : cahier §3.10 (art. 387 et 426)
|--------------------------------------------------------------------------
| Le cahier demande une échéance et un format PARAMÉTRABLES, « à confirmer
| auprès de l'APDP ». Tout ce fichier est donc à faire valider (boss, juriste,
| APDP) : on le modifie ici, sans toucher au code.
*/

return [

    /*
    | L'échéance de dépôt du rapport de l'année N, pendant l'année N+1.
    | PROPOSITION en attendant la réponse de l'APDP : le 31 mars.
    */
    'echeance' => ['mois' => 3, 'jour' => 31],

    // Le tableau de bord rappelle le rapport à préparer à partir de cette date de l'année N+1 (PROPOSITION)
    'rappel_a_partir_du' => ['mois' => 1, 'jour' => 15],

    /*
    | La check-list de sécurité (§3.10) : les obligations du responsable (art. 387)
    | et les mesures de l'art. 426, telles que le cahier les liste.
    */
    'securite' => [
        'chiffrement' => 'Chiffrement des données (stockage et échanges)',
        'pseudonymisation' => 'Pseudonymisation des données quand c\'est possible',
        'confidentialite' => 'Confidentialité : accès limités et protégés (mots de passe, droits par rôle)',
        'integrite' => 'Intégrité : les données ne peuvent pas être modifiées sans contrôle',
        'disponibilite' => 'Disponibilité et résilience des systèmes',
        'restauration' => 'Restauration des données après un incident (sauvegardes testées)',
        'tests' => 'Tests réguliers de l\'efficacité des mesures de sécurité',
    ],

    /*
    | Les types de demandes de droits à compter (§3.5), saisis à la main
    | tant que le module « Droits des personnes » n'existe pas.
    */
    'demandes' => [
        'acces' => "Demandes d'accès",
        'rectification' => 'Demandes de rectification',
        'opposition' => "Demandes d'opposition",
        'effacement' => "Demandes d'effacement",
        'autres' => 'Autres demandes',
    ],

    /*
    | Les rubriques du rapport, dans l'ordre (format PARAMÉTRABLE, §3.10).
    | Chaque rubrique est remplie automatiquement à partir des modules de Sitael,
    | sauf « demandes », « securite » et « commentaire », saisies par l'organisation.
    */
    'rubriques' => [
        'organisation' => '1. L\'organisation et son DPO',
        'registre' => '2. Le registre des traitements',
        'formalites' => '3. Les formalités auprès de l\'APDP',
        'demandes' => '4. Les demandes des personnes',
        'violations' => '5. Les violations de données',
        'aipd' => '6. Les analyses d\'impact',
        'procedures' => '7. Les contrôles et procédures de l\'APDP',
        'securite' => '8. Les mesures de sécurité',
        'commentaire' => '9. Bilan et actions prévues',
    ],

];