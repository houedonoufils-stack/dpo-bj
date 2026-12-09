<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un risque de l'AIPD, noté gravité × vraisemblance, avant et après les mesures (cahier §3.8).
 *
 * @property int $id
 * @property int $aipd_id
 * @property string $libelle
 * @property int $gravite
 * @property int $vraisemblance
 * @property string|null $mesures
 * @property int|null $gravite_residuelle
 * @property int|null $vraisemblance_residuelle
 */
class AipdRisque extends Model
{
    protected $fillable = [
        'libelle', 'gravite', 'vraisemblance', 'mesures',
        'gravite_residuelle', 'vraisemblance_residuelle',
    ];

    protected function casts(): array
    {
        return [
            'gravite' => 'integer',
            'vraisemblance' => 'integer',
            'gravite_residuelle' => 'integer',
            'vraisemblance_residuelle' => 'integer',
        ];
    }

    public function aipd(): BelongsTo
    {
        return $this->belongsTo(Aipd::class);
    }

    /** Le risque avant les mesures est-il élevé ? (gravité ET vraisemblance au seuil) */
    public function estEleve(): bool
    {
        return self::eleve($this->gravite, $this->vraisemblance);
    }

    /**
     * Le risque résiduel, après les mesures, est-il élevé ?
     * Tant qu'il n'est pas noté, on garde le risque de départ : on ne suppose pas que les mesures suffisent.
     */
    public function residuelEleve(): bool
    {
        return self::eleve(
            $this->gravite_residuelle ?? $this->gravite,
            $this->vraisemblance_residuelle ?? $this->vraisemblance,
        );
    }

    private static function eleve(int $gravite, int $vraisemblance): bool
    {
        $seuil = (int) config('aipd.seuil_risque_eleve', 3);

        return $gravite >= $seuil && $vraisemblance >= $seuil;
    }
}