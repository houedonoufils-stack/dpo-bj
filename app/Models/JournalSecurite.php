<?php

namespace App\Models;

use App\Enums\EvenementSecurite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne du journal de sécurité. Écrite par App\Support\JournalSecurite, jamais modifiée.
 * Effacée automatiquement après CONSERVATION_MOIS (php artisan model:prune, chaque nuit).
 *
 * @property EvenementSecurite $evenement
 * @property array<string, mixed>|null $details
 */
class JournalSecurite extends Model
{
    use MassPrunable;

    /** Durée de conservation proposée (question pour le boss). */
    public const CONSERVATION_MOIS = 12;

    public const UPDATED_AT = null;

    protected $table = 'journal_securite';

    protected function casts(): array
    {
        return [
            'evenement' => EvenementSecurite::class,
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** Une ligne du journal ne se modifie pas et ne s'efface pas une par une. */
    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    /** Le compte concerné (peut avoir été supprimé depuis). */
    public function compte(): BelongsTo
    {
        return $this->belongsTo(User::class, 'compte_id');
    }

    /** Qui a agi, s'il était connecté. */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<=', now()->subMonths(self::CONSERVATION_MOIS));
    }

    /** Les détails, en une ligne lisible (codes et numéros seulement). */
    public function resume(): string
    {
        $d = $this->details ?? [];
        $morceaux = [];

        foreach ($d as $cle => $valeur) {
            $texte = is_array($valeur) ? implode(', ', array_map('strval', $valeur)) : var_export($valeur, true);
            $texte = is_bool($valeur) ? ($valeur ? 'oui' : 'non') : trim($texte, "'");
            $morceaux[] = str_replace('_', ' ', (string) $cle).' : '.($texte === '' ? '—' : $texte);
        }

        return $morceaux === [] ? '—' : implode(' · ', $morceaux);
    }
}
