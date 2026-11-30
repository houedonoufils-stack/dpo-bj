<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodePresence extends Model
{
    protected $table = 'codes_presence';

    protected $fillable = [
        'formation_session_id',
        'jour',
        'code',
        'expire_le',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'jour' => 'date',
            'expire_le' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(FormationSession::class, 'formation_session_id');
    }

    public function estValide(): bool
    {
        return $this->expire_le->isFuture();
    }

    /**
     * Crée (ou remplace) le code du jour pour une session : 6 chiffres,
     * valable le nombre de minutes prévu dans config/academie.php.
     */
       /**
     * Crée (ou remplace) le code du jour pour une session : 6 chiffres,
     * valable le nombre de minutes prévu dans config/academie.php.
     */
    public static function generer(FormationSession $session, User $formateur): self
    {
        // whereDate : compare la date seule, quel que soit son format d'enregistrement
        $code = static::query()
            ->where('formation_session_id', $session->getKey())
            ->whereDate('jour', today())
            ->first()
            ?? new static(['formation_session_id' => $session->getKey(), 'jour' => today()]);

        $code->fill([
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'expire_le' => now()->addMinutes(config('academie.presence.saisie_code_minutes', 15)),
            'cree_par' => $formateur->getKey(),
        ])->save();

        return $code;
    }
}