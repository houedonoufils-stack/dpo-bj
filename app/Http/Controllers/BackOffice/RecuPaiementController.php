<?php

namespace App\Http\Controllers\BackOffice;

use App\Enums\AccesAdmin;
use App\Http\Controllers\Controller;
use App\Models\Paiement;
use App\Models\User;
use App\Support\RecuPaiement;
use Symfony\Component\HttpFoundation\Response;

/**
 * Back-office : l'admin télécharge le reçu de n'importe quel paiement réussi.
 * Le reçu est le même PDF que celui du client (RecuPaiement).
 */
class RecuPaiementController extends Controller
{
    public function __invoke(Paiement $paiement): Response
    {
        abort_unless(User::connecteA(AccesAdmin::Paiements), 403);

        return RecuPaiement::telecharger($paiement);
    }
}