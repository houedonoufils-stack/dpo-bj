<?php

namespace App\Support;

use App\Enums\EvenementSecurite;
use App\Enums\StatutPaiement;
use App\Filament\Resources\Paiements\Tables\PaiementsTable;
use App\Models\Paiement;
use Carbon\CarbonInterface;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as OptionsExcel;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Back-office : export Excel des paiements pour le comptable.
 * Uniquement des informations de facturation : aucun numéro de téléphone ni de carte.
 */
class ExportPaiements
{
    public const ENTETES = [
        'N° de reçu', 'Payé le', 'Organisation', 'Offre', 'Période du', 'Période au',
        'Montant HT (FCFA)', 'TVA (FCFA)', 'Montant TTC (FCFA)', 'Moyen', 'Référence FedaPay', 'Statut',
    ];

    /** Télécharge le fichier, puis l'efface du serveur. */
    public static function telecharger(CarbonInterface $du, CarbonInterface $au, bool $payesSeulement = true): BinaryFileResponse
    {
        JournalSecurite::noter(EvenementSecurite::ExportComptable, details: [
            'du' => $du->format('Y-m-d'),
            'au' => $au->format('Y-m-d'),
            'payes_seulement' => $payesSeulement,
        ]);

        $chemin = tempnam(sys_get_temp_dir(), 'paiements_');
        self::ecrire($chemin, self::lignes($du, $au, $payesSeulement));

        $nom = 'paiements-'.$du->format('Y-m-d').'-au-'.$au->format('Y-m-d').'.xlsx';

        return response()
            ->download($chemin, $nom, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend();
    }

    /**
     * Les lignes du fichier (sans les en-têtes), puis une ligne TOTAL.
     * Payés seulement : filtrés sur la date de paiement. Sinon : sur la date de création.
     *
     * @return list<list<string|int>>
     */
    public static function lignes(CarbonInterface $du, CarbonInterface $au, bool $payesSeulement = true): array
    {
        $debut = $du->copy()->startOfDay();
        $fin = $au->copy()->endOfDay();

        $paiements = Paiement::query()
            ->with(['team', 'abonnement'])
            ->when($payesSeulement, fn ($q) => $q
                ->where('statut', StatutPaiement::Paye->value)
                ->whereBetween('paye_le', [$debut, $fin])
                ->orderBy('paye_le'))
            ->when(! $payesSeulement, fn ($q) => $q
                ->whereBetween('created_at', [$debut, $fin])
                ->orderBy('created_at'))
            ->orderBy('id')
            ->get();

        $lignes = [];
        $totaux = ['ht' => 0, 'tva' => 0, 'ttc' => 0];

        foreach ($paiements as $p) {
            $lignes[] = [
                (string) ($p->numero ?? ''),
                $p->paye_le?->format('d/m/Y H:i') ?? '',
                (string) ($p->team?->name ?? ''),
                (string) ($p->abonnement?->nomOffre() ?? ''),
                $p->periode_debut?->format('d/m/Y') ?? '',
                $p->periode_fin?->format('d/m/Y') ?? '',
                (int) $p->montant_ht,
                (int) $p->tva,
                (int) $p->montant_ttc,
                (string) (PaiementsTable::MOYENS[$p->moyen] ?? $p->moyen ?? ''),
                (string) ($p->fedapay_id ?? ''),
                $p->statut->label(),
            ];

            // Le total ne compte que l'argent vraiment encaissé.
            if ($p->estPaye()) {
                $totaux['ht'] += (int) $p->montant_ht;
                $totaux['tva'] += (int) $p->tva;
                $totaux['ttc'] += (int) $p->montant_ttc;
            }
        }

        $lignes[] = ['TOTAL encaissé', '', '', '', '', '', $totaux['ht'], $totaux['tva'], $totaux['ttc'], '', '', ''];

        return $lignes;
    }

    /** @param  list<list<string|int>>  $lignes */
    private static function ecrire(string $chemin, array $lignes): void
    {
        $options = new OptionsExcel;
        $options->setColumnWidth(16, 1, 2, 5, 6, 10, 12);
        $options->setColumnWidth(34, 3);
        $options->setColumnWidth(14, 4, 7, 8, 9, 11);

        $writer = new Writer($options);
        $writer->openToFile($chemin);

        $gras = (new Style)->setFontBold();

        $writer->addRow(new Row(
            array_map(fn (string $titre) => new StringCell($titre, null), self::ENTETES),
            $gras,
        ));

        $derniere = count($lignes) - 1;

        foreach ($lignes as $i => $valeurs) {
            // Montants = nombres (le comptable peut les additionner). Tout le reste = texte.
            $cellules = array_map(
                fn (string|int $v) => is_int($v) ? new NumericCell($v, null) : new StringCell($v, null),
                $valeurs,
            );

            $writer->addRow(new Row($cellules, $i === $derniere ? $gras : null));
        }

        $writer->close();
    }
}