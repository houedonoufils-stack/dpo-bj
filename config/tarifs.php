<?php

/*
|--------------------------------------------------------------------------
| Offres et tarifs (section 4.2 du cahier des charges)
|--------------------------------------------------------------------------
| Montants HT en FCFA. Vente à l'année uniquement : 12 mois facturés 10.
| Corrections du boss (30/11) : Basic, Essentiel (500 000 FCFA/an), Pro (700 000 FCFA/an) ;
| l'offre Accompagnement sur devis est retirée pour le moment.
| 'prix_mensuel' × 10 = prix annuel affiché.
*/

return [

    'tva' => 0.18,                  // TVA béninoise, à confirmer par le fiscaliste
    'remise_annuelle_mois' => 2,    // en annuel, 2 mois offerts (12 mois payés 10)
    'essai_jours' => 15,

    'offres' => [
        [
            'slug' => 'basic',
            'nom' => 'Basic',
            'cible' => 'Startups et PME',
            'prix_mensuel' => 20000,        // 200 000 FCFA HT par an (prix inchangé : à confirmer)
            'complement' => null,
            'mise_en_avant' => false,
            'inclus' => [
                '1 organisation, 3 utilisateurs',
                'Registre et qualification du régime',
                'Accompagnement pour vos déclarations de données personnelles',
                "Prise en compte des injonctions de l'APDP",
                'Formation à la protection des données personnelles',
            ],
        ],
        [
            'slug' => 'essentiel',
            'nom' => 'Essentiel',
            'cible' => 'Institutions et administrations',
            'prix_mensuel' => 50000,        // 500 000 FCFA HT par an
            'complement' => null,
            'mise_en_avant' => false,
            'inclus' => [
                '10 utilisateurs',
                'Tout Basic',
                'Registre des traitements de données',
                'Demandes de droits et violations',
            ],
        ],
        [
            'slug' => 'pro',
            'nom' => 'Pro',
            'cible' => 'Grandes organisations',   // à confirmer par le boss
            'prix_mensuel' => 70000,        // 700 000 FCFA HT par an
            'complement' => null,
            'mise_en_avant' => false,
            'inclus' => [
                'Tout Essentiel',
                'Transferts hors du Bénin',
                "Analyses d'impact (AIPD)",
            ],
        ],
    ],

];