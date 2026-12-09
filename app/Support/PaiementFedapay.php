<?php

namespace App\Support;

use App\Enums\StatutAbonnement;
use App\Enums\StatutPaiement;
use App\Models\Abonnement;
use App\Models\Paiement;
use App\Models\Team;
use App\Models\User;
use App\Support\Fedapay\Passerelle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Le paiement des abonnements par FedaPay.
 *
 * Règle d'or : on ne croit JAMAIS ce que dit le navigateur (adresse de retour) ni le contenu
 * du webhook. On redemande toujours à FedaPay l'état et le montant réels de la transaction.
 */
class PaiementFedapay
{
    public function __construct(private Passerelle $passerelle) {}

    /**
     * Crée le paiement et renvoie l'adresse de la page FedaPay où envoyer le client.
     */
    public function demarrer(Team $team, User $user): string
    {
        $abonnement = $team->abonnementEnAttente();

        if ($abonnement === null) {
            throw ValidationException::withMessages(['paiement' => "Choisissez d'abord une offre."]);
        }

        $paiement = new Paiement;
        $paiement->forceFill([
            'team_id' => $team->id,
            'abonnement_id' => $abonnement->id,
            'montant_ht' => $abonnement->prix_ht,
            'tva' => $abonnement->tva,
            'montant_ttc' => $abonnement->prix_ttc,   // le prix calculé par le serveur, jamais par le navigateur
            'statut' => StatutPaiement::EnAttente,
            'initie_par' => $user->id,
        ])->save();

        try {
            $transaction = $this->passerelle->creerTransaction(
                $paiement->montant_ttc,
                "Abonnement Sitael - offre {$abonnement->nomOffre()} - {$team->slug}",
                route('abonnement.retour', ['team' => $team->slug]),
            );
        } catch (Throwable $e) {
            $paiement->forceFill(['statut' => StatutPaiement::Annule])->save();
            Log::error("FedaPay : création de transaction impossible (paiement {$paiement->id}) : {$e->getMessage()}");

            throw ValidationException::withMessages([
                'paiement' => "Le paiement n'a pas pu démarrer. Réessayez dans quelques minutes.",
            ]);
        }

        $paiement->forceFill(['fedapay_id' => $transaction['id']])->save();

        return $transaction['url'];
    }

    /**
     * Retour du client depuis FedaPay : on retrouve le paiement DE CETTE organisation, puis on vérifie.
     */
    public function retour(Team $team, int $fedapayId): ?Paiement
    {
        $paiement = $team->paiements()->where('fedapay_id', $fedapayId)->first();

        return $paiement ? $this->synchroniser($paiement) : null;
    }

    /**
     * Webhook FedaPay : signature vérifiée par la passerelle, puis même vérification que le retour.
     */
        /**
     * Webhook FedaPay : signature vérifiée par la passerelle, puis même vérification que le retour.
     * Renvoie false seulement si la signature est fausse.
     */
    public function webhook(string $contenu, string $signature): bool
    {
        $verification = $this->passerelle->verifierWebhook($contenu, $signature);

        if (! $verification['valide']) {
            Log::warning('Webhook FedaPay refusé : signature invalide.');

            return false;
        }

        $fedapayId = $verification['transaction'];

        if ($fedapayId === null) {
            return true; // événement sans rapport avec un paiement : rien à faire
        }

        $paiement = Paiement::query()->where('fedapay_id', $fedapayId)->first();

        if ($paiement === null) {
            Log::info("Webhook FedaPay reçu : transaction {$fedapayId}, aucun paiement Sitael correspondant.");

            return true;
        }

        $paiement = $this->synchroniser($paiement);

        Log::info("Webhook FedaPay reçu : transaction {$fedapayId}, paiement {$paiement->id} : {$paiement->statut->value}.");

        return true;
    }

    /**
     * Redemande l'état réel à FedaPay et met le paiement à jour.
     * Sans effet si le paiement n'est plus en attente : on peut l'appeler plusieurs fois.
     */
    public function synchroniser(Paiement $paiement): Paiement
    {
        if (! $paiement->estEnAttente() || $paiement->fedapay_id === null) {
            return $paiement;
        }

        try {
            $transaction = $this->passerelle->transaction($paiement->fedapay_id);
        } catch (Throwable $e) {
            Log::error("FedaPay : vérification impossible (paiement {$paiement->id}) : {$e->getMessage()}");

            return $paiement; // on réessaiera au prochain retour ou webhook
        }

        match ($transaction['statut']) {
            'approved', 'transferred' => $this->confirmer($paiement, $transaction),
            'declined' => $this->terminer($paiement, StatutPaiement::Refuse),
            'canceled', 'refunded' => $this->terminer($paiement, StatutPaiement::Annule),
            default => null, // pending : le client n'a pas encore fini
        };

        return $paiement->fresh();
    }

    /**
     * Le paiement est confirmé par FedaPay : numéro du reçu, période, abonnement actif.
     *
     * @param  array{id: int, statut: string, montant: int, moyen: string|null}  $transaction
     */
    private function confirmer(Paiement $paiement, array $transaction): void
    {
        // Le montant payé doit être exactement celui que nous avons demandé
        if ($transaction['montant'] !== $paiement->montant_ttc) {
            Log::warning("FedaPay : montant différent pour le paiement {$paiement->id} ({$transaction['montant']} au lieu de {$paiement->montant_ttc}).");

            return;
        }

        DB::transaction(function () use ($paiement, $transaction) {
            // On reverrouille la ligne : si le retour et le webhook arrivent ensemble, un seul passe
            $paiement = Paiement::query()->lockForUpdate()->findOrFail($paiement->id);

            if (! $paiement->estEnAttente()) {
                return;
            }

            $abonnement = $paiement->abonnement;
            [$debut, $fin] = $this->periode($abonnement);

            $abonnement->forceFill([
                'statut' => StatutAbonnement::Actif,
                'debut_le' => $debut,
                'fin_le' => $fin,
            ])->save();

            $paiement->forceFill([
                'statut' => StatutPaiement::Paye,
                'numero' => $this->prochainNumero(),
                'moyen' => $transaction['moyen'],
                'paye_le' => Date::now(),
                'periode_debut' => $debut,
                'periode_fin' => $fin,
            ])->save();
        });
    }

    private function terminer(Paiement $paiement, StatutPaiement $statut): void
    {
        $paiement->forceFill(['statut' => $statut])->save();
    }

    /**
     * Même offre encore active : on enchaîne au lendemain de sa fin (aucun jour perdu).
     * Sinon : à partir d'aujourd'hui, pour un an.
     *
     * @return array{0: \Carbon\CarbonInterface, 1: \Carbon\CarbonInterface}
     */
    private function periode(Abonnement $abonnement): array
    {
        $actuel = $abonnement->team->abonnementActif();

        $debut = ($actuel !== null && $actuel->id !== $abonnement->id && $actuel->offre === $abonnement->offre)
            ? $actuel->fin_le->copy()->addDay()
            : Date::today();

        return [$debut, $debut->copy()->addYear()];
    }

    /** SIT-2026-0001, SIT-2026-0002… sans trou, recommence à 0001 chaque année. */
    private function prochainNumero(): string
    {
        $prefixe = 'SIT-'.Date::now()->year.'-';

        $dernier = Paiement::query()
            ->where('numero', 'like', $prefixe.'%')
            ->lockForUpdate()
            ->orderByDesc('numero')
            ->value('numero');

        $suivant = $dernier ? ((int) substr($dernier, strlen($prefixe))) + 1 : 1;

        return $prefixe.str_pad((string) $suivant, 4, '0', STR_PAD_LEFT);
    }
}