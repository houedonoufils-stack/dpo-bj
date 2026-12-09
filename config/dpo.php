<?php

/*
|--------------------------------------------------------------------------
| Adresses e-mail de l'éditeur (section 4.5 du cahier des charges)
|--------------------------------------------------------------------------
| Le cahier prévoit contact@, support@, facturation@ et dpo@dpo.bj.
| Tant qu'elles n'existent pas, tout arrive sur l'adresse qui fonctionne
| (EDITEUR_EMAIL, dpo@houedonou.com). Le jour où une adresse @dpo.bj est
| créée, on l'écrit dans le .env du serveur (par exemple DPO_EMAIL_CONTACT=…).
|
| L'expéditeur des envois automatiques est réglé par MAIL_FROM_ADDRESS dans le .env.
*/

$adresseActuelle = env('EDITEUR_EMAIL', 'dpo@houedonou.com');

return [

    'emails' => [
        'contact' => env('DPO_EMAIL_CONTACT', $adresseActuelle),
        'support' => env('DPO_EMAIL_SUPPORT', $adresseActuelle),
        'facturation' => env('DPO_EMAIL_FACTURATION', $adresseActuelle),
        'dpo' => env('DPO_EMAIL_DPO', $adresseActuelle),
    ],

];