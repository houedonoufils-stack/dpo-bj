<?php

namespace App\Http\Controllers;

use App\Enums\EvenementSecurite;
use App\Support\JournalSecurite;
use App\Models\Team;
use App\Support\ExportRegistre;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options as OptionsExcel;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export du registre des activités de traitement en PDF et en Excel (cahier §3.1, art. 435).
 */
class ExportRegistreController extends Controller
{
    public function pdf(Request $request, Team $current_team): Response
    {
        $this->autoriser($request, $current_team);

        JournalSecurite::noter(EvenementSecurite::ExportRegistre, details: ['organisation' => $current_team->id, 'format' => 'pdf']);

        $lignes = ExportRegistre::lignes($current_team);

        $html = view('exports.registre', [
            'entete' => ExportRegistre::entete($current_team, $lignes),
            'colonnes' => ExportRegistre::COLONNES,
            'lignes' => $lignes,
        ])->render();

        $options = new Options;
        $options->setIsRemoteEnabled(false);      // Jamais de chargement depuis Internet.
        $options->setDefaultFont('DejaVu Sans');  // Police avec tous les accents.

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // « Page 2 / 5 » en bas à droite : dompdf ne connaît le total qu'après le rendu.
        $canvas = $dompdf->getCanvas();
        $police = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 110, $canvas->get_height() - 34, 'Page {PAGE_NUM} / {PAGE_COUNT}', $police, 7.5, [0.39, 0.45, 0.55]);

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.ExportRegistre::nomFichier($current_team, 'pdf').'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function excel(Request $request, Team $current_team): StreamedResponse
    {
        $this->autoriser($request, $current_team);

        JournalSecurite::noter(EvenementSecurite::ExportRegistre, details: ['organisation' => $current_team->id, 'format' => 'excel']);

        $lignes = ExportRegistre::lignes($current_team);
        $colonnes = ExportRegistre::COLONNES;

        return response()->streamDownload(function () use ($lignes, $colonnes) {
            $options = new OptionsExcel;
            $options->setColumnWidth(30, 1);
            $options->setColumnWidthForRange(32, 2, count($colonnes));

            $writer = new Writer($options);
            $writer->openToFile('php://output');
            $writer->getCurrentSheet()->setName('Registre');

            $entete = (new Style)->setFontBold()->setShouldWrapText()->setBackgroundColor('E0F2FE');
            $corps = (new Style)->setShouldWrapText()->setCellVerticalAlignment(CellVerticalAlignment::TOP);

            $writer->addRow(self::ligneTexte(array_values($colonnes), $entete));

            foreach ($lignes as $ligne) {
                $writer->addRow(self::ligneTexte(
                    array_map(fn (string $champ) => (string) $ligne[$champ], array_keys($colonnes)),
                    $corps,
                ));
            }

            $writer->close();
        }, ExportRegistre::nomFichier($current_team, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Une ligne où CHAQUE cellule est du texte. Sans cela, OpenSpout transforme
     * un texte qui commence par « = » en formule (risque d'injection de formule).
     */
    private static function ligneTexte(array $valeurs, Style $style): Row
    {
        return new Row(array_map(fn (string $v) => new StringCell($v, null), $valeurs), $style);
    }

    /** Organisation seulement, et seulement le responsable ou le DPO. */
    private function autoriser(Request $request, Team $team): void
    {
        abort_if($team->is_personal, 404);
        abort_unless(ExportRegistre::peutExporter($request->user(), $team), 403);
    }
}