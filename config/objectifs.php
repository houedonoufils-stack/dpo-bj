<?php

/**
 * Les objectifs à 12 mois de dpo.bj (cahier des charges, « Indicateurs de succès »).
 * Ce sont des hypothèses, à ajuster après l'étude de marché : changer un chiffre ici suffit.
 */
return [
    // Organisations qui ont un abonnement payé et encore valable
    'organisations_actives' => 80,

    // Part des essais terminés qui ont payé au moins une fois (en %)
    'conversion_essai' => 20,

    // Temps moyen entre la création de l'organisation et la fin de l'onboarding (en jours, au plus)
    'delai_premier_plan_jours' => 1,

    // Dossiers de formalités APDP créés dans Sitael
    'dossiers_apdp' => 250,

    // Part des violations notifiées à l'APDP dans les 72 h (en %)
    'violations_72h' => 100,

    // Part des organisations actives au début du mois qui n'ont pas renouvelé (en %, au plus)
    'resiliation_mensuelle' => 3,
];