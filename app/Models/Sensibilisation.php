<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * Une personne sensibilisée à la protection des données (cahier §3.12 « Formation »).
 *
 * @property int $id
 * @property int $team_id
 * @property string $personne
 * @property string|null $service
 * @property string $theme
 * @property string $mode
 * @property CarbonInterface $le
 * @property string|null $duree_heures
 * @property string|null $preuve
 * @property int|null $cree_par
 */
#[Fillable([
    'personne',
    'service',
    'theme',
    'mode',
    'le',
    'duree_heures',
    'preuve',
])]
class Sensibilisation extends Model
{
    protected function casts(): array
    {
        return [
            'le' => 'date',
            'duree_heures' => 'decimal:1',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<User, $this> */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /** Le libellé du thème, tel qu'il s'affiche au client. */
    public function libelleTheme(): string
    {
        return config('formation.themes.'.$this->theme, $this->theme);
    }

    /** Le libellé du mode (présentiel, en ligne, Académie). */
    public function libelleMode(): string
    {
        return config('formation.modes.'.$this->mode, $this->mode);
    }

    /**
     * La sensibilisation compte-t-elle encore dans le pourcentage ?
     * Elle compte pendant « validite_mois » (config/formation.php), ou toujours si null.
     */
    public function estValide(?CarbonInterface $aujourdhui = null): bool
    {
        $mois = config('formation.validite_mois');

        if ($mois === null) {
            return true;
        }

        $aujourdhui ??= Date::today();

        return $this->le->copy()->addMonths((int) $mois)->greaterThanOrEqualTo($aujourdhui);
    }
}