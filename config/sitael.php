<?php

/*
|--------------------------------------------------------------------------
| Règles de Sitael (outil de conformité)
|--------------------------------------------------------------------------
*/

return [

    // Essai gratuit d'une nouvelle organisation, sans moyen de paiement (cahier, section 4.2)
    'essai_jours' => 15,
    
    // Nombre d'utilisateurs pendant l'essai, sans abonnement payé (le DPO n'est pas compté)
    'essai_max_utilisateurs' => 3,

];
