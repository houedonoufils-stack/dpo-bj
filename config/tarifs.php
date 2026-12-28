<?php

/*
|--------------------------------------------------------------------------
| Offres et tarifs (section 4.2 du cahier des charges)
|--------------------------------------------------------------------------
| Montants HT en FCFA. Vente à l'année uniquement : 12 mois facturés 10.
| Corrections du boss (01/12) : 4 offres, Basic 50 000, Essentiel 100 000,
| Avancé 200 000 et Pro 400 000 FCFA HT par an.
| 'prix_mensuel' × 10 = prix annuel affiché.
| 'cible' : public visé, à préciser par le boss (null = non affiché).
*/

return [

    'tva' => 0.18,                  // TVA béninoise, à confirmer par le fiscaliste
    'remise_annuelle_mois' => 2,    // en annuel, 2 mois offerts (12 mois payés 10)
    // L'essai gratuit est supprimé (décision du boss, 22/12). Limites sans abonnement payé
    // (on ne peut de toute façon pas travailler sans offre payée, voir config/sitael.php) :
    'essai_formulaires' => 1,
    'essai_modules' => [],

    'offres' => [
        [
            'slug' => 'basic',
            'nom' => 'Basic',
            'cible' => null,
            'prix_mensuel' => 5000,         // 50 000 FCFA HT par an
            'max_utilisateurs' => 1,  
            'formulaires' => 1,
            'modules' => [],      // le DPO n'est pas compté
            'complement' => null,
            'mise_en_avant' => false,
            'inclus' => [
                '1 formulaire APDP',
                '1 utilisateur',
                'Cartographie de vos traitements de données',
                'Accompagnement pour vos déclarations de données personnelles',
                'DPO externe',
            ],
        ],
        [
            'slug' => 'essentiel',
            'nom' => 'Essentiel',
            'cible' => null,
            'prix_mensuel' => 10000,        // 100 000 FCFA HT par an
            'max_utilisateurs' => 3,
            'formulaires' => 3,
            'modules' => [],
            'complement' => null,
            'mise_en_avant' => false,
            'inclus' => [
                '3 formulaires APDP',
                '3 utilisateurs',
                'Cartographie de vos traitements de données',
                'Accompagnement pour vos déclarations de données personnelles',
                'DPO externe',
            ],
        ],
        [
            'slug' => 'avance',
            'nom' => 'Avancé',
            'cible' => null,
            'prix_mensuel' => 20000,        // 200 000 FCFA HT par an
            'max_utilisateurs' => 5,
            'formulaires' => 5,
            'modules' => ['injonctions', 'rapport_annuel', 'formation'],
            'complement' => null,
            'mise_en_avant' => false,
            'inclus' => [
                '5 formulaires APDP',
                '5 utilisateurs',
                'Cartographie de vos traitements de données',
                'Accompagnement pour vos déclarations de données personnelles',
                'DPO externe',
                "Prise en compte des injonctions de l'APDP",
                "Rapport annuel à l'APDP",
                'Formation à la protection des données personnelles',
            ],
        ],
        [
            'slug' => 'pro',
            'nom' => 'Pro',
            'cible' => null,
            'prix_mensuel' => 40000,        // 400 000 FCFA HT par an
            'max_utilisateurs' => 10,
            'formulaires' => null,
            'modules' => ['registre', 'violations', 'audit_analyse_impact', 'injonctions', 'rapport_annuel', 'formation'],
            'complement' => null,
            'mise_en_avant' => false,
            'inclus' => [
                'Tous types de formulaires APDP',
                '10 utilisateurs',
                'Cartographie de vos traitements de données',
                'Accompagnement pour vos déclarations de données personnelles',
                'DPO externe',
                'Registre des traitements',
                'Gestion des incidents de violation de données',
                "Audit et analyse d'impact",
                "Prise en compte des injonctions de l'APDP",
                "Rapport annuel à l'APDP",
                'Formation à la protection des données personnelles',
            ],
        ],
    ],

];