<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un dossier de formalité déposé (ou à déposer) auprès de l'APDP (cahier §3.2).
 *
 * @property string $regime
 * @property string $categorie
 * @property string $statut
 * @property \Illuminate\Support\Carbon|null $depose_le
 * @property \Illuminate\Support\Carbon|null $accuse_le
 * @property \Illuminate\Support\Carbon|null $proroge_le
 * @property \Illuminate\Support\Carbon|null $decision_le
 */
class Formalite extends Model
{
    protected $fillable = [
        'team_id', 'objet', 'regime', 'categorie', 'statut',
        'mode_depot', 'depose_le', 'accuse_le', 'reference_apdp', 'proroge_le',
        'decision', 'decision_le', 'numero_decision', 'cree_par',
        'alerte_envoyee_le',
        'depassement_signale_le',
    ];

    protected function casts(): array
    {
        return [
            'depose_le' => 'date',
            'accuse_le' => 'date',
            'proroge_le' => 'date',
            'decision_le' => 'date',
            'alerte_envoyee_le' => 'date',
            'depassement_signale_le' => 'date',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Les fiches du registre couvertes par ce dossier, avec la version au moment du dossier. */
    public function traitements(): BelongsToMany
    {
        return $this->belongsToMany(Traitement::class)->withPivot('version')->orderBy('nom');
    }

    /** Le suivi du dossier, de l'étape la plus ancienne à la plus récente. */
    public function evenements(): HasMany
    {
        return $this->hasMany(FormaliteEvenement::class)->orderBy('date_etape')->orderBy('id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }
}