<?php

/*
|--------------------------------------------------------------------------
| Préremplissage des fiches du registre (cahier des charges, section 6.1)
|--------------------------------------------------------------------------
| Pour chaque traitement type de l'onboarding (config/onboarding.php, par son slug),
| les valeurs habituelles. Le client les corrige dans sa fiche.
| PROPOSITION À FAIRE VALIDER PAR UN JURISTE, surtout les durées de conservation
| (marquées « à confirmer »). Un traitement absent d'ici reçoit seulement son nom.
*/

return [

    'personnel-paie' => [
        'service' => 'Ressources humaines',
        'finalite' => 'Gestion administrative du personnel, paie et déclarations sociales et fiscales.',
        'base_legale' => 'obligation_legale',
        'personnes_concernees' => 'Salariés, stagiaires, anciens salariés',
        'categories_donnees' => 'Identité, coordonnées, situation familiale, numéro de sécurité sociale, salaire, coordonnées bancaires',
        'destinataires' => 'Service RH, comptabilité, CNSS, administration fiscale',
        'duree_conservation' => 'Durée du contrat, puis 5 ans (à confirmer)',
        'mesures_securite' => 'Accès réservé au service RH, mot de passe personnel, sauvegarde régulière',
    ],

    'videosurveillance' => [
        'service' => 'Sécurité',
        'finalite' => 'Sécurité des biens et des personnes dans les locaux.',
        'base_legale' => 'interet_legitime',
        'personnes_concernees' => 'Salariés, visiteurs, clients',
        'categories_donnees' => 'Images des personnes filmées, date et heure',
        'destinataires' => 'Responsable de la sécurité ; forces de l\'ordre sur réquisition',
        'duree_conservation' => '30 jours au plus (à confirmer avec le décret de 2017)',
        'mesures_securite' => 'Accès aux images limité et journalisé, écran non visible du public, panneau d\'information',
    ],

    'clients-facturation' => [
        'service' => 'Comptabilité',
        'finalite' => 'Gestion des clients, des commandes et de la facturation.',
        'base_legale' => 'contrat',
        'personnes_concernees' => 'Clients',
        'categories_donnees' => 'Identité, coordonnées, historique des achats, factures',
        'destinataires' => 'Service commercial, comptabilité, administration fiscale',
        'duree_conservation' => 'Durée de la relation, puis 10 ans pour les factures (à confirmer)',
        'mesures_securite' => 'Accès par profil, sauvegarde régulière',
    ],

    'site-web' => [
        'service' => 'Communication',
        'finalite' => 'Répondre aux demandes envoyées par le formulaire de contact du site.',
        'base_legale' => 'interet_legitime',
        'personnes_concernees' => 'Visiteurs du site qui écrivent',
        'categories_donnees' => 'Nom, adresse e-mail, téléphone, message',
        'destinataires' => 'Personne chargée de répondre aux demandes',
        'duree_conservation' => '3 ans après le dernier contact (à confirmer)',
        'mesures_securite' => 'Site en HTTPS, accès à la boîte de réception limité',
    ],

    'dossier-patient' => [
        'service' => 'Soins',
        'finalite' => 'Suivi médical des patients : identité, antécédents, consultations, prescriptions et résultats d\'examens.',
        'base_legale' => 'obligation_legale',
        'personnes_concernees' => 'Patients, accompagnants',
        'categories_donnees' => 'Identité, coordonnées, données de santé',
        'donnees_sensibles' => true,
        'destinataires' => 'Personnel soignant ; laboratoire et assurances sur accord du patient',
        'duree_conservation' => '20 ans après la dernière consultation (à confirmer)',
        'mesures_securite' => 'Accès par mot de passe personnel, droits par profil, sauvegarde chiffrée, journal des accès',
    ],

    'rendez-vous' => [
        'service' => 'Accueil',
        'finalite' => 'Prise et rappel des rendez-vous.',
        'base_legale' => 'contrat',
        'personnes_concernees' => 'Patients',
        'categories_donnees' => 'Nom, téléphone, date et motif du rendez-vous',
        'destinataires' => 'Accueil, médecins',
        'duree_conservation' => '1 an après le rendez-vous (à confirmer)',
        'mesures_securite' => 'Accès réservé à l\'accueil et aux médecins',
    ],

    'laboratoire' => [
        'service' => 'Laboratoire',
        'finalite' => 'Réalisation des analyses et transmission des résultats.',
        'base_legale' => 'obligation_legale',
        'personnes_concernees' => 'Patients',
        'categories_donnees' => 'Identité, données de santé, résultats d\'analyses',
        'donnees_sensibles' => true,
        'destinataires' => 'Médecin prescripteur, patient',
        'duree_conservation' => 'À confirmer',
        'mesures_securite' => 'Accès réservé au laboratoire, transmission sécurisée des résultats',
    ],

    'connaissance-client' => [
        'service' => 'Conformité',
        'finalite' => 'Ouverture de compte et connaissance du client.',
        'base_legale' => 'obligation_legale',
        'personnes_concernees' => 'Clients',
        'categories_donnees' => 'Identité, pièce d\'identité, adresse, profession, revenus',
        'destinataires' => 'Agence, service conformité, autorités de contrôle',
        'duree_conservation' => 'Durée de la relation, puis 10 ans (à confirmer)',
        'mesures_securite' => 'Accès par profil, journal des consultations',
    ],

    'dossiers-scolaires' => [
        'service' => 'Scolarité',
        'finalite' => 'Inscription et suivi administratif des élèves.',
        'base_legale' => 'mission_interet_public',
        'personnes_concernees' => 'Élèves, parents',
        'categories_donnees' => 'Identité, coordonnées, classe, résultats',
        'destinataires' => 'Direction, enseignants, ministère',
        'duree_conservation' => 'Scolarité de l\'élève, puis archivage (à confirmer)',
        'mesures_securite' => 'Accès par profil, armoire fermée pour les dossiers papier',
    ],

];