<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une étape datée du suivi d'un dossier de formalité (le « suivi façon colis »).
 *
 * @property string $etape
 * @property \Illuminate\Support\Carbon $date_etape
 */
class FormaliteEvenement extends Model
{
    protected $fillable = ['user_id', 'etape', 'date_etape', 'note'];

    protected function casts(): array
    {
        return [
            'date_etape' => 'date',
        ];
    }

    public function formalite(): BelongsTo
    {
        return $this->belongsTo(Formalite::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}