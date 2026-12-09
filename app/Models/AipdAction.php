<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une action du plan d'action de l'AIPD, liée à la fiche de traitement (cahier §3.8).
 *
 * @property int $id
 * @property int $aipd_id
 * @property string $libelle
 * @property int|null $responsable_id
 * @property CarbonInterface|null $echeance
 * @property CarbonInterface|null $faite_le
 */
class AipdAction extends Model
{
    protected $fillable = ['libelle', 'responsable_id', 'echeance', 'faite_le'];

    protected function casts(): array
    {
        return ['echeance' => 'date', 'faite_le' => 'date'];
    }

    public function aipd(): BelongsTo
    {
        return $this->belongsTo(Aipd::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** En retard : pas faite, et l'échéance est passée. */
    public function estEnRetard(): bool
    {
        return $this->faite_le === null && $this->echeance !== null && $this->echeance->lt(today());
    }
}