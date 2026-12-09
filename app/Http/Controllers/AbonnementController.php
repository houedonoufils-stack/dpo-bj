<?php

namespace App\Http\Controllers;

use App\Enums\StatutAbonnement;
use App\Models\Paiement;
use App\Models\Team;
use App\Support\PaiementFedapay;
use App\Support\Tarifs;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;


/**
 * Abonnement d'une organisation (cahier des charges, section 4.2).
 *
 * Réservé au titulaire et aux administrateurs du compte : le cahier leur confie
 * « abonnement, facturation » (section 2.3).
 * Paiement en ligne par FedaPay (App\Support\PaiementFedapay).
 */
class AbonnementController extends Controller
{
    /** La page Abonnement : situation actuelle, historique des paiements et offres. */
    public function show(Request $request, Team $team): Response
    {
        $this->autoriser($team);

        $actif = $team->abonnementActif();
        $enAttente = $team->abonnementEnAttente();

        // Après un retour de FedaPay : le résultat du paiement (uniquement s'il est à cette organisation)
        $dernier = $request->filled('paiement')
            ? $team->paiements()->find($request->integer('paiement'))
            : null;

        $paiements = $team->paiements()->with('abonnement')->latest('id')->limit(50)->get();
        $payes = $team->paiements()->where('statut', 'paye');

        return Inertia::render('abonnement/show', [
            'team' => [
                'name' => $team->name,
                'slug' => $team->slug,
                'enEssai' => $team->estEnEssai(),
                'essaiJusquAu' => $team->essai_jusqu_au?->format('d/m/Y'),
            ],
            'actif' => $actif ? [
                'offre' => $actif->offre,
                'nom' => $actif->nomOffre(),
                'finLe' => $actif->fin_le->format('d/m/Y'),
            ] : null,
            'enAttente' => $enAttente ? [
                'nom' => $enAttente->nomOffre(),
                'prixTtc' => Tarifs::format($enAttente->prix_ttc),
            ] : null,
            'resultatPaiement' => $dernier?->statut->value,
            'resume' => [
                'nombre' => (clone $payes)->count(),
                'total' => Tarifs::format((int) (clone $payes)->sum('montant_ttc')),
            ],
            'paiements' => $paiements->map(fn (Paiement $p) => [
                'id' => $p->id,
                'date' => ($p->paye_le ?? $p->created_at)->format('d/m/Y'),
                'offre' => $p->abonnement->nomOffre(),
                'periode' => $p->periode_debut && $p->periode_fin
                    ? $p->periode_debut->format('d/m/Y').' → '.$p->periode_fin->format('d/m/Y')
                    : null,
                'montant' => Tarifs::format($p->montant_ttc),
                'statut' => $p->statut->value,
                'statutLibelle' => $p->statut->label(),
                'numero' => $p->numero,
                'recu' => $p->estPaye()
                    ? route('abonnement.recu', ['team' => $team->slug, 'paiement' => $p->id])
                    : null,
            ])->all(),
            'offres' => collect(Tarifs::offres())->map(function (array $offre) {
                $prix = Tarifs::prixAnnuel($offre);

                return [
                    'slug' => $offre['slug'],
                    'nom' => $offre['nom'],
                    'prixHt' => Tarifs::format($prix['ht']),
                    'prixTtc' => Tarifs::format($prix['ttc']),
                    'inclus' => $offre['inclus'],
                ];
            })->all(),
        ]);
    }

    /** Enregistre l'offre choisie, en attente de paiement. */
    public function choisir(Request $request, Team $team): RedirectResponse
    {
        $this->autoriser($team);

        $valide = $request->validate([
            'offre' => ['required', 'string', Rule::in(array_column(Tarifs::offres(), 'slug'))],
        ], [
            'offre.required' => 'Choisissez une offre.',
            'offre.in' => "Cette offre n'existe pas.",
        ]);

        $prix = Tarifs::prixAnnuel(Tarifs::offre($valide['offre']));

        DB::transaction(function () use ($team, $valide, $prix, $request) {
            // Une seule offre en attente à la fois : l'ancien choix non payé est annulé
            $team->abonnements()
                ->where('statut', StatutAbonnement::EnAttente->value)
                ->update(['statut' => StatutAbonnement::Annule->value]);

            $team->abonnements()->create([
                'offre' => $valide['offre'],
                'prix_ht' => $prix['ht'],
                'tva' => $prix['tva'],
                'prix_ttc' => $prix['ttc'],
                'statut' => StatutAbonnement::EnAttente,
                'choisi_par' => $request->user()->id,
            ]);
        });

        return to_route('abonnement.paiement', ['team' => $team->slug]);
    }

    /** Récapitulatif de l'offre choisie, avant le paiement. */
    public function paiement(Team $team): Response|RedirectResponse
    {
        $this->autoriser($team);

        $abonnement = $team->abonnementEnAttente();

        if ($abonnement === null) {
            return to_route('abonnement.show', ['team' => $team->slug]);
        }

        $offre = Tarifs::offre($abonnement->offre);

        return Inertia::render('abonnement/paiement', [
            'team' => ['name' => $team->name, 'slug' => $team->slug],
            'recap' => [
                'nom' => $abonnement->nomOffre(),
                'inclus' => $offre['inclus'] ?? [],
                'prixHt' => Tarifs::format($abonnement->prix_ht),
                'tva' => Tarifs::format($abonnement->tva),
                'tauxTva' => round((float) config('tarifs.tva') * 100).' %',
                'prixTtc' => Tarifs::format($abonnement->prix_ttc),
            ],
            'emailFacturation' => config('dpo.emails.facturation'),
            'modeTest' => config('services.fedapay.environnement') !== 'live',
        ]);
    }

    /** « Payer » : crée la transaction FedaPay et envoie le client sur la page de paiement. */
    public function payer(Request $request, Team $team, PaiementFedapay $paiements): HttpResponse
    {
        $this->autoriser($team);

        $url = $paiements->demarrer($team, $request->user());

        // Sortie vers un autre site (FedaPay) : Inertia::location fait un vrai changement de page
        return Inertia::location($url);
    }

    /** FedaPay renvoie ici le client, avec ?id=<transaction>. On vérifie auprès de FedaPay. */
    public function retour(Request $request, Team $team, PaiementFedapay $paiements): RedirectResponse
    {
        $this->autoriser($team);

        $paiement = $request->filled('id')
            ? $paiements->retour($team, $request->integer('id'))
            : null;

        return to_route('abonnement.show', array_filter([
            'team' => $team->slug,
            'paiement' => $paiement?->id,
        ]));
    }

    /** Le reçu PDF d'un paiement réussi de cette organisation. */
       /** Le reçu PDF d'un paiement réussi de cette organisation. */
    public function recu(Team $team, Paiement $paiement): HttpResponse
    {
        $this->autoriser($team);

        // Le paiement d'une autre organisation, ou un paiement non réussi : introuvable
        abort_unless($paiement->team_id === $team->id && $paiement->estPaye(), 404);

        $paiement->load('abonnement');

        $html = view('exports.recu-paiement', [
            'paiement' => $paiement,
            'team' => $team,
            'editeur' => config('editeur'),
            'tauxTva' => round((float) config('tarifs.tva') * 100).' %',
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);   // aucune image ni police chargée depuis Internet
        $options->set('defaultFont', 'DejaVu Sans'); // gère les accents et le « → »

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="recu-'.$paiement->numero.'.pdf"',
        ]);
    }

    /** Organisation (pas l'espace personnel) dont l'utilisateur gère le compte. */
    private function autoriser(Team $team): void
    {
        abort_if($team->is_personal, 404);

        Gate::authorize('update', $team);
    }
}