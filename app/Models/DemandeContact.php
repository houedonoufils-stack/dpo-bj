<?php

namespace App\Models;

use App\Enums\StatutDemande;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\CarbonInterface;

/**
 * Demande reçue par le formulaire de contact du site dpo.bj.
 * Conservée 3 ans après sa réception, puis supprimée automatiquement.
 */
class DemandeContact extends Model
{
    use Prunable;

    /** Les objets proposés dans la liste déroulante. */
    public const OBJETS = [
        'demo' => 'Demander une démo',
        'dossier' => 'Accompagnement à un dossier APDP',
        'dpo' => 'DPO externe',
        'formation' => 'Formation',
        'devis' => 'Demande de devis',
        'autre' => 'Autre',
    ];

    /** Le texte exact présenté à côté de la case de consentement. */
    public const TEXTE_CONSENTEMENT = "J'accepte de recevoir des informations commerciales de dpo.bj (nouveautés, formations, webinaires). Je peux retirer mon accord à tout moment.";

    /** Durée de conservation, en années. */
    public const CONSERVATION_ANNEES = 3;

    /** Délai de réponse promis sur le formulaire (« sous 48 h »), en jours. */
    public const DELAI_REPONSE_JOURS = 2;

    /** Remplissables par le formulaire du site. Le suivi (statut, traitee_…) ne l'est jamais. */
    protected $fillable = [
        'nom', 'organisation', 'email', 'telephone', 'objet', 'message',
        'consentement_prospection', 'consentement_texte', 'consentement_le',
    ];

    /** Une demande qui arrive est toujours « nouvelle ». */
    protected $attributes = [
        'statut' => 'nouvelle',
    ];

    protected function casts(): array
    {
        return [
            'consentement_prospection' => 'boolean',
            'consentement_le' => 'datetime',
            'statut' => StatutDemande::class,
            'traitee_le' => 'datetime',
            'prospection_retiree_le' => 'datetime',
        ];
    }

    /** L'admin qui a changé le statut en dernier. */
    public function traiteePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traitee_par');
    }

    /** Back-office : change seulement le suivi, jamais ce que la personne a écrit. */
    public function changerStatut(StatutDemande $statut, User $par): void
    {
        $this->forceFill([
            'statut' => $statut,
            'traitee_par' => $par->id,
            'traitee_le' => $statut->estClose() ? now() : null,
        ])->save();
    }

    /** La personne retire son accord à la prospection (art. 390). La preuve de l'accord reste. */
    public function retirerProspection(): void
    {
        if (! $this->consentement_prospection) {
            return;
        }

        $this->forceFill([
            'consentement_prospection' => false,
            'prospection_retiree_le' => now(),
        ])->save();
    }

    /** Date de la suppression automatique. */
       /** Date de la suppression automatique. */
    public function supprimeeLe(): CarbonInterface
    {
        return $this->created_at->addYears(self::CONSERVATION_ANNEES);
    }

    /** Les demandes à supprimer automatiquement (art. 383 : durée limitée). */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<=', now()->subYears(self::CONSERVATION_ANNEES));
    }
}