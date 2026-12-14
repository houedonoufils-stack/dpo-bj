<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une valeur de réglage changée par l'admin. Écrite uniquement par App\Support\Reglages. */
class Reglage extends Model
{
    protected $table = 'reglages';

    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
} 