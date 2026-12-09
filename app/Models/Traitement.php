<?php

namespace App\Models;

use App\Enums\BaseLegale;
use App\Enums\EtapeFiche;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une fiche du registre des traitements (art. 409 et 435).
 *
 * @property int $id
 * @property int $team_id
 * @property string $nom
 * @property string|null $type_slug
 * @property string|null $service
 * @property string|null $finalite
 * @property BaseLegale|null $base_legale
 * @property string|null $personnes_concernees
 * @property string|null $volume
 * @property string|null $categories_donnees
 * @property bool $donnees_sensibles
 * @property string|null $destinataires
 * @property string|null $sous_traitants
 * @property string|null $duree_conservation
 * @property string|null $mesures_securite
 * @property bool $transfert_hors_benin
 * @property string|null $transfert_details
 * @property string|null $service_droits
 * @property string|null $formalite
 * @property EtapeFiche $etape
 * @property int|null $confie_a
 * @property int|null $cree_par
 * @property int|null $valide_par
 * @property Carbon|null $valide_le
 * @property int $version
 * @property-read Team $team
 * @property-read User|null $referent
 */
#[Fillable([
    'team_id', 'nom', 'type_slug', 'service',
    'finalite', 'base_legale',
    'personnes_concernees', 'volume', 'categories_donnees', 'donnees_sensibles',
    'destinataires', 'sous_traitants', 'duree_conservation', 'mesures_securite',
    'transfert_hors_benin', 'transfert_details', 'service_droits',
    'formalite', 'etape', 'confie_a', 'cree_par', 'valide_par', 'valide_le', 'version',
])]
class Traitement extends Model
{
    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Le référent à qui la fiche est confiée. */
    /** @return BelongsTo<User, $this> */
    public function referent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confie_a');
    }

        /** Le responsable qui a signé la version en cours. */
    public function validePar(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }
        /** Le journal de la fiche, du plus récent au plus ancien. */
    public function evenements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TraitementEvenement::class)->latest()->latest('id');
    }

        /** Les versions signées de la fiche, de la plus récente à la plus ancienne. */
    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TraitementVersion::class)->orderByDesc('version');
    }

        /** Les engagements de conformité de la fiche, du plus récent au plus ancien. */
    public function engagements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EngagementConformite::class)->orderByDesc('version_apres');
    }

    /** Les tâches liées à la fiche. */
    public function taches(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Tache::class);
    }

        /** Les dossiers de formalité APDP qui couvrent cette fiche. */
    public function formalites(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Formalite::class)->withPivot('version')->latest('formalites.created_at');
    }


        /** Les violations qui ont touché ce traitement. */
    public function violations(): BelongsToMany
    {
        return $this->belongsToMany(Violation::class, 'traitement_violation');
    }
    
        /** Les analyses d'impact de cette fiche, la plus récente en premier. */
    public function aipds(): HasMany
    {
        return $this->hasMany(Aipd::class)->latest();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'base_legale' => BaseLegale::class,
            'etape' => EtapeFiche::class,
            'donnees_sensibles' => 'boolean',
            'transfert_hors_benin' => 'boolean',
            'valide_le' => 'datetime',
            'version' => 'integer',
        ];
    }
}