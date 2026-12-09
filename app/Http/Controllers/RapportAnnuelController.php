<?php

namespace App\Http\Controllers;

use App\Models\RapportAnnuel;
use App\Models\Team;
use App\Support\RapportsAnnuels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response as HttpResponse;

/**
 * Le rapport annuel à l'APDP (cahier §3.10), module des offres Avancé et Pro.
 */
class RapportAnnuelController extends Controller
{
    /** La liste des rapports, et le rapport de l'année passée à préparer. */
    public function index(Request $request, Team $current_team): Response
    {
        $this->verifierAcces($request, $current_team, verifierModule: false);

        $actif = RapportsAnnuels::moduleActif($current_team);

        $rapports = ! $actif ? collect() : $current_team->rapportsAnnuels()->get()->map(fn (RapportAnnuel $r) => [
            'id' => $r->id,
            'annee' => $r->annee,
            'statut' => $r->statut,
            'echeance' => $r->echeance()->format('d/m/Y'),
            'finaliseLe' => $r->finalise_le?->timezone('Africa/Porto-Novo')->format('d/m/Y'),
            'transmisLe' => $r->transmis_le?->format('d/m/Y'),
        ]);

        return Inertia::render('rapports-annuels/index', [
            'slug' => $current_team->slug,
            'moduleActif' => $actif,
            'rapports' => $rapports,
            'aPreparer' => $actif ? RapportsAnnuels::aPreparer($current_team) : null,
            'anneeEnCours' => (int) now()->year,
            'peutGerer' => RapportsAnnuels::peutGerer($request->user(), $current_team),
        ]);
    }

    /** Crée le rapport d'une année. */
    public function store(Request $request, Team $current_team): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless(RapportsAnnuels::peutGerer($request->user(), $current_team), 403);

        $rapport = RapportsAnnuels::creer($request->user(), $current_team, $request->input('annee'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Rapport {$rapport->annee} créé."]);

        return to_route('rapports-annuels.show', [$current_team->slug, $rapport->id]);
    }

    /** Un rapport : les rubriques, la saisie, la finalisation. */
    public function show(Request $request, Team $current_team, RapportAnnuel $rapport): Response
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($rapport->team_id === $current_team->id, 404);

        $rapport->load(['team', 'auteurFinalisation:id,name']);
        $user = $request->user();
        $options = fn (array $liste) => collect($liste)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        return Inertia::render('rapports-annuels/show', [
            'slug' => $current_team->slug,
            'rapport' => [
                'id' => $rapport->id,
                'annee' => $rapport->annee,
                'statut' => $rapport->statut,
                'echeance' => $rapport->echeance()->format('d/m/Y'),
                'securite' => $rapport->securite ?? [],
                'demandes' => $rapport->demandes ?? [],
                'commentaire' => $rapport->commentaire,
                'finaliseLe' => $rapport->finalise_le?->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i'),
                'finalisePar' => $rapport->auteurFinalisation?->name,
                'transmisLe' => $rapport->transmis_le?->format('d/m/Y'),
            ],
            'contenu' => RapportsAnnuels::contenu($rapport),
            'manques' => RapportsAnnuels::manques($rapport),
            'rubriques' => config('rapport_annuel.rubriques', []),
            'listes' => [
                'securite' => $options(config('rapport_annuel.securite', [])),
                'demandes' => $options(config('rapport_annuel.demandes', [])),
            ],
            'peutGerer' => RapportsAnnuels::peutGerer($user, $current_team) && ! $rapport->estFinalise(),
            'peutFinaliser' => RapportsAnnuels::peutFinaliser($user, $current_team) && ! $rapport->estFinalise(),
            'peutMarquerTransmis' => RapportsAnnuels::peutGerer($user, $current_team) && $rapport->estFinalise() && $rapport->transmis_le === null,
            'aujourdhui' => today()->format('Y-m-d'),
        ]);
    }

    /** Une action : enregistrer la saisie, finaliser, noter l'envoi à l'APDP. */
    public function action(Request $request, Team $current_team, RapportAnnuel $rapport): RedirectResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($rapport->team_id === $current_team->id, 404);
        abort_unless(RapportsAnnuels::peutGerer($request->user(), $current_team), 403);

        $request->validate(['action' => ['required', Rule::in(['enregistrer', 'finaliser', 'transmis'])]]);

        $rapport->load('team');

        match ($request->string('action')->toString()) {
            'enregistrer' => RapportsAnnuels::enregistrer($rapport, $request->only(['securite', 'demandes', 'commentaire'])),
            'finaliser' => RapportsAnnuels::finaliser($request->user(), $rapport),
            'transmis' => RapportsAnnuels::marquerTransmis($rapport, $request->input('date')),
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Enregistré.']);

        return back();
    }

        /** Le rapport en PDF : la copie figée s'il est finalisé, sinon un brouillon marqué comme tel. */
    public function pdf(Request $request, Team $current_team, RapportAnnuel $rapport): HttpResponse
    {
        $this->verifierAcces($request, $current_team);
        abort_unless($rapport->team_id === $current_team->id, 404);

        $rapport->load(['team', 'auteurFinalisation:id,name']);

        $html = view('exports.rapport-annuel', [
            'rapport' => $rapport,
            'contenu' => RapportsAnnuels::contenu($rapport),
            'rubriques' => config('rapport_annuel.rubriques', []),
            'securite' => config('rapport_annuel.securite', []),
            'demandes' => config('rapport_annuel.demandes', []),
        ])->render();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setIsRemoteEnabled(false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        // Les numéros de page, ajoutés après le rendu (counter(pages) ne marche pas dans dompdf)
        $dompdf->getCanvas()->page_text(495, 815, 'Page {PAGE_NUM} / {PAGE_COUNT}', $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.4, 0.4, 0.4]);

        $nom = 'rapport-annuel-'.$current_team->slug.'-'.$rapport->annee.($rapport->estFinalise() ? '' : '-brouillon').'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nom.'"',
        ]);
    }

    // ---------- Aides ----------

    /** Espace d'organisation, droit de consulter, et module dans l'offre (sinon 403). */
    private function verifierAcces(Request $request, Team $team, bool $verifierModule = true): void
    {
        abort_if($team->is_personal, 404);
        abort_unless(RapportsAnnuels::peutVoir($request->user(), $team), 403);

        if ($verifierModule) {
            abort_unless(RapportsAnnuels::moduleActif($team), 403, "Le rapport annuel à l'APDP fait partie des offres Avancé et Pro.");
        }
    }
}