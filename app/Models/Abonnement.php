<?php

namespace App\Models;

use App\Enums\StatutAbonnement;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Abonnement d'une organisation à une offre (cahier des charges, section 4.2).
 *
 * @property int $id
 * @property int $team_id
 * @property string $offre
 * @property int $prix_ht
 * @property int $tva
 * @property int $prix_ttc
 * @property StatutAbonnement $statut
 * @property Carbon|null $debut_le
 * @property Carbon|null $fin_le
 * @property int|null $choisi_par
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 */
#[Fillable(['team_id', 'offre', 'prix_ht', 'tva', 'prix_ttc', 'statut', 'debut_le', 'fin_le', 'choisi_par'])]
class Abonnement extends Model
{
    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

        /**
     * @return HasMany<Paiement, $this>
     */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'statut' => StatutAbonnement::class,
            'debut_le' => 'date',
            'fin_le' => 'date',
        ];
    }

    /** Nom affiché de l'offre (« Essentiel »), lu dans config/tarifs.php. */
    public function nomOffre(): string
    {
        $offre = collect(config('tarifs.offres'))->firstWhere('slug', $this->offre);

        return $offre['nom'] ?? ucfirst($this->offre);
    }

    /** Payé et pas encore expiré. */
    public function estActif(): bool
    {
        return $this->statut === StatutAbonnement::Actif
            && $this->fin_le !== null
            && $this->fin_le->endOfDay()->isFuture();
    }
}