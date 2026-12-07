<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une tâche affectée à un membre de l'organisation, avec une échéance (cahier §3.12).
 *
 * @property \Illuminate\Support\Carbon|null $echeance
 * @property \Illuminate\Support\Carbon|null $terminee_le
 */
class Tache extends Model
{
    protected $fillable = [
        'team_id', 'traitement_id', 'engagement_id', 'type', 'titre', 'description',
        'assigne_a', 'cree_par', 'echeance', 'statut', 'terminee_le', 'terminee_par',
    ];

    protected function casts(): array
    {
        return [
            'echeance' => 'date',
            'terminee_le' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function traitement(): BelongsTo
    {
        return $this->belongsTo(Traitement::class);
    }

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(EngagementConformite::class, 'engagement_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigne_a');
    }

    /** Seulement les tâches pas encore terminées. */
    public function scopeAFaire(Builder $query): Builder
    {
        return $query->where('statut', 'a_faire');
    }

    public function estEnRetard(): bool
    {
        return $this->statut === 'a_faire' && $this->echeance !== null && $this->echeance->isPast() && ! $this->echeance->isToday();
    }
}