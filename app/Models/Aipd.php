<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une analyse d'impact relative à la protection des données (cahier §3.8, entité « AIPD » du §3.13).
 *
 * @property int $id
 * @property int $team_id
 * @property int $traitement_id
 * @property int $version_fiche
 * @property array<int, string>|null $declencheurs
 * @property array<int, string>|null $conception
 * @property string|null $description
 * @property string|null $necessite
 * @property string|null $consultation_personnes
 * @property string|null $avis_dpo
 * @property CarbonInterface|null $avis_dpo_le
 * @property int|null $avis_dpo_par
 * @property CarbonInterface|null $consultation_deposee_le
 * @property bool $consultation_prorogee
 * @property CarbonInterface|null $consultation_reponse_le
 * @property string|null $consultation_reponse
 * @property string $statut
 * @property CarbonInterface|null $reexamen_le
 * @property int|null $cree_par
 * @property-read Team $team
 * @property-read Traitement $traitement
 */
class Aipd extends Model
{
    protected $fillable = [
        'team_id', 'traitement_id', 'version_fiche',
        'declencheurs', 'conception',
        'description', 'necessite', 'consultation_personnes',
        'avis_dpo', 'avis_dpo_le', 'avis_dpo_par',
        'consultation_deposee_le', 'consultation_prorogee', 'consultation_reponse_le', 'consultation_reponse',
        'statut', 'reexamen_le', 'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'declencheurs' => 'array',
            'conception' => 'array',
            'avis_dpo_le' => 'datetime',
            'consultation_deposee_le' => 'date',
            'consultation_prorogee' => 'boolean',
            'consultation_reponse_le' => 'date',
            'reexamen_le' => 'date',
            'version_fiche' => 'integer',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** La fiche du registre analysée. */
    public function traitement(): BelongsTo
    {
        return $this->belongsTo(Traitement::class);
    }

    /** Les risques, du plus grave au moins grave. */
    public function risques(): HasMany
    {
        return $this->hasMany(AipdRisque::class)->orderByDesc('gravite')->orderByDesc('vraisemblance');
    }

    /** Le plan d'action, par échéance. */
    public function actions(): HasMany
    {
        return $this->hasMany(AipdAction::class)->orderBy('echeance')->orderBy('id');
    }
 
    public function auteurAvis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'avis_dpo_par');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function estTerminee(): bool
    {
        return $this->statut === 'terminee';
    }
}