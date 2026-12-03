<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueTeamSlugs;
use App\Enums\TeamRole;

use App\Enums\StatutAbonnement;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_personal
 * @property Carbon|null $essai_jusqu_au
 * @property string|null $secteur                        // NOUVEAU
 * @property string|null $taille                         // NOUVEAU
 * @property string|null $statut                         // NOUVEAU
 * @property string|null $implantation                   // NOUVEAU
 * @property string|null $dpo_designe                    // NOUVEAU
 * @property array<int, string>|null $traitements_types  // NOUVEAU
 * @property Carbon|null $onboarding_termine_le          // NOUVEAU
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, TeamInvitation> $invitations
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, Abonnement> $abonnements
 */
#[Fillable([
    'name', 'slug', 'is_personal', 'essai_jusqu_au',
    'secteur', 'taille', 'statut', 'implantation', 'dpo_designe', // NOUVEAU
    'traitements_types', 'onboarding_termine_le',                 // NOUVEAU
])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use GeneratesUniqueTeamSlugs, HasFactory, SoftDeletes;

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Team $team) {
            if (empty($team->slug)) {
                $team->slug = static::generateUniqueTeamSlug($team->name);
            }
        });

        static::updating(function (Team $team) {
            if ($team->isDirty('name')) {
                $team->slug = static::generateUniqueTeamSlug($team->name, $team->id);
            }
        });
    }

    /**
     * Get the team owner.
     */
    public function owner(): ?Model
    {
        return $this->members()
            ->wherePivot('role', TeamRole::Owner->value)
            ->first();
    }

    /**
     * Get all members of this team.
     *
     * @return BelongsToMany<User, $this, Membership, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_members', 'team_id', 'user_id')
            ->using(Membership::class)
            ->withPivot(['role', 'role_conformite', 'fonction'])
            ->withTimestamps();
    }

    /**
     * Get all memberships for this team.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Get all invitations for this team.
     *
     * @return HasMany<TeamInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

        /**
     * Abonnements de l'organisation (le plus récent en premier).
     *
     * @return HasMany<Abonnement, $this>
     */
    public function abonnements(): HasMany
    {
        return $this->hasMany(Abonnement::class)->latest();
    }

    /** Abonnement payé et en cours, s'il y en a un. */
    public function abonnementActif(): ?Abonnement
    {
        return $this->abonnements()
            ->where('statut', StatutAbonnement::Actif->value)
            ->whereDate('fin_le', '>=', today())
            ->first();
    }

    /** Offre choisie mais pas encore payée, s'il y en a une. */
    public function abonnementEnAttente(): ?Abonnement
    {
        return $this->abonnements()
            ->where('statut', StatutAbonnement::EnAttente->value)
            ->first();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_personal' => 'boolean',
            'essai_jusqu_au' => 'datetime',
            'traitements_types' => 'array',         // NOUVEAU
            'onboarding_termine_le' => 'datetime',  // NOUVEAU
        ];
    }

    /** L'organisation est-elle dans sa période d'essai gratuit ? */
    public function estEnEssai(): bool
    {
        return $this->essai_jusqu_au !== null && $this->essai_jusqu_au->isFuture();
    }

    // NOUVEAU
    /** Les 5 questions de l'onboarding ont-elles été répondues ? */
    public function aReponduAuxQuestions(): bool
    {
        return $this->secteur !== null && $this->taille !== null && $this->statut !== null
            && $this->implantation !== null && $this->dpo_designe !== null;
    }

    // NOUVEAU
    /** L'onboarding est-il terminé (questions et traitements types) ? */
    public function onboardingTermine(): bool
    {
        return $this->onboarding_termine_le !== null;
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}