<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Le brouillon d'engagement de conformité créé après une modification substantielle (cahier §3.1).
 *
 * @property \Illuminate\Support\Carbon|null $depose_le
 * @property array $changements
 */
class EngagementConformite extends Model
{
    protected $table = 'engagements_conformite';

    /** Les 4 types prévus par le cahier, avec leur texte. */
    public const TYPES = [
        'extension' => 'Extension',
        'reduction' => 'Réduction',
        'modification' => 'Modification',
        'renouvellement' => 'Renouvellement',
    ];

    public const STATUTS = [
        'brouillon' => 'Brouillon à déposer',
        'depose' => "Déposé à l'APDP",
    ];

    protected $fillable = ['team_id', 'type', 'motif', 'version_avant', 'version_apres', 'changements', 'statut', 'depose_le'];

    protected function casts(): array
    {
        return [
            'changements' => 'array',
            'version_avant' => 'integer',
            'version_apres' => 'integer',
            'depose_le' => 'date',
        ];
    }

    public function traitement(): BelongsTo
    {
        return $this->belongsTo(Traitement::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }
}