<?php

namespace App\Support;

use App\Models\Paiement;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le reçu PDF d'un paiement réussi. Utilisé par l'espace client (Sitael) et par le back-office :
 * les deux téléchargent exactement le même document.
 * Les droits (qui peut télécharger quel reçu) sont vérifiés AVANT, par l'appelant.
 */
class RecuPaiement
{
    public static function telecharger(Paiement $paiement): Response
    {
        // Pas de reçu pour un paiement échoué, annulé ou en attente
        abort_unless($paiement->estPaye(), 404);

        $paiement->loadMissing(['abonnement', 'team']);

        $html = view('exports.recu-paiement', [
            'paiement' => $paiement,
            'team' => $paiement->team,
            'editeur' => config('editeur'),
            'tauxTva' => round((float) config('tarifs.tva') * 100).' %',
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);    // aucune image ni police chargée depuis Internet
        $options->set('defaultFont', 'DejaVu Sans'); // accents et « → »

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="recu-'.$paiement->numero.'.pdf"',
        ]);
    }
}