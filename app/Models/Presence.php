<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presence extends Model
{
    public const STATUTS = [
        'present' => 'Présent',
        'absent' => 'Absent',
    ];

    public const METHODES = [
        'code' => 'Code saisi',
        'manuel' => 'Pointage manuel',
    ];

    protected $fillable = [
        'inscription_id',
        'jour',
        'statut',
        'methode',
        'valide_par',
    ];

    protected function casts(): array
    {
        return [
            'jour' => 'date',
        ];
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /** Qui a validé la présence (le formateur pour un pointage manuel). */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }
}