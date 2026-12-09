<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une procédure de l'APDP envers l'organisation : contrôle, mise en demeure, injonction,
 * procédure de sanction ou sanction (cahier §3.12, entité « Procédure APDP » du §3.13).
 *
 * @property int $id
 * @property int $team_id
 * @property string $type
 * @property string $objet
 * @property string|null $reference_apdp
 * @property CarbonInterface $recue_le
 * @property int|null $delai_jours
 * @property CarbonInterface|null $echeance
 * @property CarbonInterface|null $repondue_le
 * @property string|null $reponse
 * @property string|null $issue
 * @property string $statut
 * @property CarbonInterface|null $alerte_envoyee_le
 * @property CarbonInterface|null $depassement_signale_le
 * @property int|null $cree_par
 * @property-read Team $team
 */
class ProcedureApdp extends Model
{
    protected $table = 'procedures_apdp';

    protected $fillable = [
        'team_id', 'type', 'objet', 'reference_apdp', 'recue_le',
        'delai_jours', 'echeance', 'repondue_le', 'reponse', 'issue',
        'statut', 'alerte_envoyee_le', 'depassement_signale_le', 'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'recue_le' => 'date',
            'echeance' => 'date',
            'repondue_le' => 'date',
            'alerte_envoyee_le' => 'date',
            'depassement_signale_le' => 'date',
            'delai_jours' => 'integer',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** La chronologie, de la plus ancienne à la plus récente. */
    public function evenements(): HasMany
    {
        return $this->hasMany(ProcedureApdpEvenement::class)->orderBy('survenu_le')->orderBy('id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    } 

    /** Le réglage du type (libellé, article, délais) : config/procedures_apdp.php. */
    public function reglage(): array
    {
        return config("procedures_apdp.types.{$this->type}", []);
    }

    public function libelle(): string
    {
        return $this->reglage()['label'] ?? $this->type;
    }

    public function estEnCours(): bool
    {
        return $this->statut === 'en_cours';
    }
}