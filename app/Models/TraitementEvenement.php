<?php

namespace App\Models;

use App\Enums\EtapeFiche;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne du journal d'une fiche du registre :
 * qui a fait quoi, quand, et avec quel commentaire.
 */
class TraitementEvenement extends Model
{
    /** Les actions possibles et leur texte en français. */
    public const ACTIONS = [
        'envoyee' => 'Envoyée pour vérification',
        'verifiee' => 'Vérifiée par le DPO',
        'validee' => 'Validée et signée',
        'renvoyee' => 'Renvoyée avec commentaire',
        'reouverte' => 'Rouverte pour modification (nouvelle version)',
    ];

    protected $fillable = [
        'user_id',
        'action',
        'etape_avant',
        'etape_apres',
        'commentaire',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'etape_avant' => EtapeFiche::class,
            'etape_apres' => EtapeFiche::class,
            'version' => 'integer',
        ];
    }

    public function traitement(): BelongsTo
    {
        return $this->belongsTo(Traitement::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Le texte affiché dans l'historique. */
    public function libelle(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

        public function referent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confie_a');
    }

    /** Le journal de la fiche, du plus récent au plus ancien. */
    public function evenements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TraitementEvenement::class)->latest()->latest('id');
    }
}