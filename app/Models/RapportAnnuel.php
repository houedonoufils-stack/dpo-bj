<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un rapport annuel à l'APDP (cahier §3.10, art. 387), pour une organisation et une année.
 *
 * @property int $id
 * @property int $team_id
 * @property int $annee
 * @property array<int, string>|null $securite
 * @property array<string, int>|null $demandes
 * @property string|null $commentaire
 * @property array<string, mixed>|null $contenu_fige
 * @property string $statut
 * @property CarbonInterface|null $finalise_le
 * @property int|null $finalise_par
 * @property CarbonInterface|null $transmis_le
 * @property int|null $cree_par
 * @property-read Team $team
 */
class RapportAnnuel extends Model
{
    protected $table = 'rapports_annuels';

    protected $fillable = [
        'team_id', 'annee', 'securite', 'demandes', 'commentaire',
        'contenu_fige', 'statut', 'finalise_le', 'finalise_par', 'transmis_le', 'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'securite' => 'array',
            'demandes' => 'array',
            'contenu_fige' => 'array',
            'finalise_le' => 'datetime',
            'transmis_le' => 'date',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function auteurFinalisation(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalise_par');
    }

    public function estFinalise(): bool
    {
        return $this->statut === 'finalise';
    }

    /** Le 1er et le dernier jour de l'année couverte : la période du rapport. */
    public function debut(): Carbon
    {
        return Carbon::create($this->annee, 1, 1)->startOfDay();
    }

    public function fin(): Carbon
    {
        return Carbon::create($this->annee, 12, 31)->endOfDay();
    }

    /** L'échéance de dépôt, pendant l'année suivante (config/rapport_annuel.php). */
    public function echeance(): Carbon
    {
        $e = config('rapport_annuel.echeance', ['mois' => 3, 'jour' => 31]);

        return Carbon::create($this->annee + 1, $e['mois'], $e['jour']);
    }
}