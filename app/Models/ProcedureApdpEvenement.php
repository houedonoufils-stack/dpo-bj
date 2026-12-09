<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne de la chronologie d'une procédure de l'APDP.
 *
 * @property int $id
 * @property int $procedure_apdp_id
 * @property int|null $user_id
 * @property string $type
 * @property CarbonInterface $survenu_le
 * @property string|null $texte
 */
class ProcedureApdpEvenement extends Model
{
    protected $table = 'procedure_apdp_evenements';

    protected $fillable = ['user_id', 'type', 'survenu_le', 'texte'];

    protected function casts(): array
    {
        return ['survenu_le' => 'date'];
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(ProcedureApdp::class, 'procedure_apdp_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}