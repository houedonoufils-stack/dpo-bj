<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne de la chronologie horodatée d'une violation (cahier §3.9).
 *
 * @property int $id
 * @property int $violation_id
 * @property int|null $user_id
 * @property string $type
 * @property CarbonInterface $survenu_le
 * @property string|null $texte
 */
class ViolationEvenement extends Model
{
    protected $fillable = ['user_id', 'type', 'survenu_le', 'texte'];

    protected function casts(): array
    {
        return ['survenu_le' => 'datetime'];
    }

    public function violation(): BelongsTo
    {
        return $this->belongsTo(Violation::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}