<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une ligne de l'historique des réglages. On l'ajoute, on ne la modifie jamais. */
class ReglageHistorique extends Model
{
    protected $table = 'reglages_historique';

    public const UPDATED_AT = null;

    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
} 