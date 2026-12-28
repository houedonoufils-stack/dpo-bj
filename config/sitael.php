<?php

/*
|--------------------------------------------------------------------------
| Règles de Sitael (outil de conformité)
|--------------------------------------------------------------------------
*/

return [

    // L'essai gratuit de 15 jours est supprimé (décision du boss, 22/12) : une nouvelle organisation
    // doit être acceptée par un administrateur dpo.bj, puis payer une offre, avant de travailler.

    // Une offre payée est obligatoire pour travailler dans Sitael. Toujours « true » en ligne :
    // seuls les tests automatiques le coupent (phpunit.xml), pour tester chaque module sans payer.
    'abonnement_obligatoire' => (bool) env('SITAEL_ABONNEMENT_OBLIGATOIRE', true),

    // Nombre d'utilisateurs sans abonnement payé (le DPO n'est pas compté)
    'essai_max_utilisateurs' => 3,

];
