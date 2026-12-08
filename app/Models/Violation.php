<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une violation de données du registre des violations (cahier §3.9).
 *
 * @property int $id
 * @property int $team_id
 * @property string $titre
 * @property string|null $description
 * @property CarbonInterface|null $survenue_le
 * @property CarbonInterface $decouverte_le
 * @property string|null $nature
 * @property string|null $niveau_risque
 * @property string|null $categories_donnees
 * @property bool $donnees_sensibles
 * @property string|null $categories_personnes
 * @property int|null $nb_personnes
 * @property string|null $consequences
 * @property string|null $mesures_correctives
 * @property string|null $retour_experience
 * @property CarbonInterface|null $notifiee_apdp_le
 * @property string|null $reference_apdp
 * @property CarbonInterface|null $notifiee_personnes_le
 * @property string|null $dispense_personnes
 * @property string|null $justification_dispense
 * @property string $statut
 * @property CarbonInterface|null $cloturee_le
 * @property int|null $declaree_par
 * @property-read Team $team
 */
class Violation extends Model
{
    protected $fillable = [
        'team_id', 'titre', 'description', 'survenue_le', 'decouverte_le',
        'nature', 'niveau_risque', 'categories_donnees', 'donnees_sensibles',
        'categories_personnes', 'nb_personnes', 'consequences',
        'mesures_correctives', 'retour_experience',
        'notifiee_apdp_le', 'reference_apdp', 'notifiee_personnes_le',
        'dispense_personnes', 'justification_dispense',
        'statut', 'cloturee_le', 'declaree_par',
    ];

    protected function casts(): array
    {
        return [
            'survenue_le' => 'datetime',
            'decouverte_le' => 'datetime',
            'notifiee_apdp_le' => 'datetime',
            'notifiee_personnes_le' => 'datetime',
            'cloturee_le' => 'datetime',
            'donnees_sensibles' => 'boolean',
            'nb_personnes' => 'integer',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Les fiches du registre touchées par la violation. */
    public function traitements(): BelongsToMany
    {
        return $this->belongsToMany(Traitement::class, 'traitement_violation')->orderBy('nom');
    }

    /** La chronologie horodatée, de la plus ancienne à la plus récente. */
    public function evenements(): HasMany
    {
        return $this->hasMany(ViolationEvenement::class)->orderBy('survenu_le')->orderBy('id');
    }

    public function declarant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declaree_par');
    }

    public function estOuverte(): bool
    {
        return $this->statut === 'ouverte';
    }
}