<?php

namespace App\Http\Controllers;

use App\Support\PaiementFedapay;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * FedaPay prévient le serveur qu'une transaction a changé (payée, refusée, annulée).
 * Pas de connexion ici : c'est la signature X-FEDAPAY-SIGNATURE qui prouve que le message vient de FedaPay.
 */
class WebhookFedapayController extends Controller
{
    public function __invoke(Request $request, PaiementFedapay $paiements): Response
    {
        $valide = $paiements->webhook(
            $request->getContent(),
            (string) $request->header('X-FEDAPAY-SIGNATURE', ''),
        );

        // 200 : bien reçu. 400 : signature fausse, FedaPay saura que ce n'est pas accepté.
        return response('', $valide ? 200 : 400);
    }
}