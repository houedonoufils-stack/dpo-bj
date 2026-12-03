<?php

namespace App\Http\Controllers;

use App\Enums\StatutAbonnement;
use App\Models\Team;
use App\Support\Tarifs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Abonnement d'une organisation (cahier des charges, section 4.2).
 *
 * Réservé au titulaire et aux administrateurs du compte : le cahier leur confie
 * « abonnement, facturation » (section 2.3).
 * Le paiement en ligne (FedaPay ou KKiapay) viendra à l'étape 2.
 */
class AbonnementController extends Controller
{
    /** La page Abonnement : situation actuelle et offres. */
    public function show(Team $team): Response
    {
        $this->autoriser($team);

        $actif = $team->abonnementActif();
        $enAttente = $team->abonnementEnAttente();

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
        ]);
    }

    /** Organisation (pas l'espace personnel) dont l'utilisateur gère le compte. */
    private function autoriser(Team $team): void
    {
        abort_if($team->is_personal, 404);

        Gate::authorize('update', $team);
    }
}