<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une ligne de l'historique des accès. On l'ajoute, on ne la modifie jamais. */
class AccesHistorique extends Model
{
    protected $table = 'acces_historique';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'ajoutes' => 'array',
            'retires' => 'array',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
} 