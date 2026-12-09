<?php

namespace App\Models;

use App\Enums\StatutPaiement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un paiement d'abonnement par FedaPay (une ligne par tentative).
 *
 * Aucune colonne n'est remplissable par un formulaire : tout est rempli par le code
 * (App\Support\PaiementFedapay), avec forceFill.
 *
 * @property int $id
 * @property int $team_id
 * @property int $abonnement_id
 * @property string|null $numero
 * @property int $montant_ht
 * @property int $tva
 * @property int $montant_ttc
 * @property StatutPaiement $statut
 * @property int|null $fedapay_id
 * @property string|null $moyen
 * @property Carbon|null $paye_le
 * @property Carbon|null $periode_debut
 * @property Carbon|null $periode_fin
 * @property int|null $initie_par
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Abonnement $abonnement
 */
class Paiement extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'statut' => StatutPaiement::class,
            'paye_le' => 'datetime',
            'periode_debut' => 'date',
            'periode_fin' => 'date',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<Abonnement, $this> */
    public function abonnement(): BelongsTo
    {
        return $this->belongsTo(Abonnement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function initiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initie_par');
    }

    public function estPaye(): bool
    {
        return $this->statut === StatutPaiement::Paye;
    }

    /** Le paiement attend encore la réponse de FedaPay. */
    public function estEnAttente(): bool
    {
        return $this->statut === StatutPaiement::EnAttente;
    }
}