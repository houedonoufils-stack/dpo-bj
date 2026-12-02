<?php

/*
|--------------------------------------------------------------------------
| Onboarding d'une organisation dans Sitael (cahier des charges, section 4.3)
|--------------------------------------------------------------------------
| PROPOSITION À FAIRE VALIDER : par le boss pour les listes, par un juriste
| béninois pour les formalités (autorisation ou déclaration) et les articles.
| Les traitements des 8 premiers secteurs reprennent config/secteurs.php
| (page « Secteurs » du site).
|
| formalite : 'autorisation' (art. 407) ou 'declaration' (art. 405).
*/

return [

    // Étape 1 : les 5 questions
    'secteurs' => [
        'sante' => 'Santé',
        'banque' => 'Banque',
        'microfinance' => 'Microfinance et monnaie électronique',
        'assurance' => 'Assurance',
        'telecoms' => 'Télécoms',
        'education' => 'Éducation',
        'public' => 'Administration publique et communes',
        'transport' => 'Transport et tourisme',
        'commerce' => 'Commerce et distribution',
        'association' => 'Association ou ONG',
        'autre' => 'Autre secteur',
    ],

    'tailles' => [
        '1-10' => '1 à 10 personnes',
        '11-50' => '11 à 50',
        '51-250' => '51 à 250',
        '250+' => 'Plus de 250',
    ],

    'statuts' => [
        'prive' => 'Privé',
        'public' => 'Public',
    ],

    'implantations' => [
        'benin' => 'Oui, établie au Bénin',
        'hors_benin' => 'Non, mais elle vise des personnes au Bénin',
    ],

    'dpo' => [
        'oui' => 'Oui',
        'en_cours' => 'En cours',
        'non' => 'Non',
    ],

    // Étape 2 : traitements proposés à toutes les organisations
    'traitements_communs' => [
        ['slug' => 'personnel-paie', 'nom' => 'Gestion du personnel et paie', 'formalite' => 'declaration'],
        ['slug' => 'videosurveillance', 'nom' => 'Vidéosurveillance des locaux', 'formalite' => 'declaration'],
        ['slug' => 'clients-facturation', 'nom' => 'Fichier clients et facturation', 'formalite' => 'declaration'],
        ['slug' => 'site-web', 'nom' => 'Site web et formulaire de contact', 'formalite' => 'declaration'],
    ],

    // Étape 2 : traitements propres à chaque secteur
    'traitements_par_secteur' => [
        'sante' => [
            ['slug' => 'dossier-patient', 'nom' => 'Dossier patient', 'formalite' => 'autorisation'],
            ['slug' => 'rendez-vous', 'nom' => 'Prise de rendez-vous', 'formalite' => 'declaration'],
            ['slug' => 'laboratoire', 'nom' => 'Résultats de laboratoire', 'formalite' => 'autorisation'],
            ['slug' => 'recherche-sante', 'nom' => 'Recherche en santé', 'formalite' => 'autorisation'],
        ],
        'banque' => [
            ['slug' => 'connaissance-client', 'nom' => 'Ouverture de compte et connaissance client', 'formalite' => 'declaration'],
            ['slug' => 'credits', 'nom' => 'Octroi et suivi des crédits', 'formalite' => 'declaration'],
            ['slug' => 'anti-blanchiment', 'nom' => 'Lutte contre le blanchiment', 'formalite' => 'autorisation'],
        ],
        'microfinance' => [
            ['slug' => 'dossiers-pret', 'nom' => 'Dossiers de prêt et de garantie', 'formalite' => 'declaration'],
            ['slug' => 'agents-terrain', 'nom' => "Réseau d'agents et collecte sur le terrain", 'formalite' => 'declaration'],
            ['slug' => 'monnaie-electronique', 'nom' => 'Portefeuilles de monnaie électronique', 'formalite' => 'autorisation'],
        ],
        'assurance' => [
            ['slug' => 'contrats', 'nom' => 'Souscription et gestion des contrats', 'formalite' => 'declaration'],
            ['slug' => 'sinistres', 'nom' => 'Gestion des sinistres', 'formalite' => 'declaration'],
            ['slug' => 'questionnaires-medicaux', 'nom' => 'Questionnaires médicaux', 'formalite' => 'autorisation'],
        ],
        'telecoms' => [
            ['slug' => 'identification-abonnes', 'nom' => 'Identification des abonnés et des cartes SIM', 'formalite' => 'autorisation'],
            ['slug' => 'trafic-localisation', 'nom' => 'Données de trafic et de localisation', 'formalite' => 'autorisation'],
            ['slug' => 'prospection-sms', 'nom' => 'Prospection par SMS', 'formalite' => 'declaration'],
        ],
        'education' => [
            ['slug' => 'dossiers-scolaires', 'nom' => 'Inscriptions et dossiers scolaires', 'formalite' => 'declaration'],
            ['slug' => 'notes-bulletins', 'nom' => 'Notes et bulletins', 'formalite' => 'declaration'],
            ['slug' => 'photos-eleves', 'nom' => 'Photos et vidéos des élèves', 'formalite' => 'declaration'],
            ['slug' => 'plateforme-en-ligne', 'nom' => "Plateforme d'enseignement en ligne", 'formalite' => 'declaration'],
        ],
        'public' => [
            ['slug' => 'etat-civil', 'nom' => 'État civil', 'formalite' => 'autorisation'],
            ['slug' => 'fiscalite-locale', 'nom' => 'Fiscalité locale', 'formalite' => 'autorisation'],
            ['slug' => 'recensements', 'nom' => 'Recensements', 'formalite' => 'autorisation'],
        ],
        'transport' => [
            ['slug' => 'passagers', 'nom' => 'Fichiers de passagers', 'formalite' => 'declaration'],
            ['slug' => 'reservations-fidelite', 'nom' => 'Réservations et programmes de fidélité', 'formalite' => 'declaration'],
            ['slug' => 'fiches-police', 'nom' => 'Fiches de police des hôtels', 'formalite' => 'declaration'],
        ],
        'commerce' => [
            ['slug' => 'fidelite', 'nom' => 'Programme de fidélité', 'formalite' => 'declaration'],
            ['slug' => 'livraisons', 'nom' => 'Commandes et livraisons', 'formalite' => 'declaration'],
            ['slug' => 'prospection', 'nom' => 'Prospection par SMS ou e-mail', 'formalite' => 'declaration'],
        ],
        'association' => [
            ['slug' => 'adherents', 'nom' => 'Fichier des adhérents et des donateurs', 'formalite' => 'declaration'],
            ['slug' => 'beneficiaires', 'nom' => 'Suivi des bénéficiaires', 'formalite' => 'declaration'],
        ],
    ],

];