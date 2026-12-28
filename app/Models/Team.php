<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueTeamSlugs;
use App\Enums\TeamRole;

use App\Enums\StatutAbonnement;
use App\Enums\StatutValidation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use App\Enums\RoleConformite;
use App\Support\Tarifs;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_personal
 * @property Carbon|null $essai_jusqu_au               // ancien essai gratuit, n'est plus rempli
 * @property StatutValidation $validation               // vérification par l'équipe dpo.bj
 * @property Carbon|null $validee_le
 * @property int|null $validee_par
 * @property string|null $motif_refus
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
 * @property-read Collection<int, Traitement> $traitements
 * @property-read Collection<int, Formalite> $formalites
 * @property string|null $procedure_accueil_controle
 */
#[Fillable([
    'name', 'slug', 'is_personal', 'essai_jusqu_au',
    'secteur', 'taille', 'statut', 'implantation', 'dpo_designe', // NOUVEAU
    'traitements_types', 'onboarding_termine_le',  
    'procedure_accueil_controle',               // NOUVEAU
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
        return $this->hasMany(Abonnement::class)->orderByDesc('fin_le')->orderByDesc('id');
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

        /** @return HasMany<Paiement, $this> */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

        /**
     * Les fiches du registre des traitements de l'organisation.
     *
     * @return HasMany<Traitement, $this>
     */
    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class)->orderBy('nom');
    }

    /** Nombre d'utilisateurs permis : celui de l'offre payée, sinon le titulaire seul (sans abonnement). */
    public function maxUtilisateurs(): int
    {
        $actif = $this->abonnementActif();

        if ($actif) {
            return (int) (Tarifs::offre($actif->offre)['max_utilisateurs'] ?? 0);
        }

        return (int) config('sitael.essai_max_utilisateurs', 3);
    }

    /**
     * Utilisateurs comptés : les membres (titulaire compris) et les invitations en attente,
     * sans le DPO (décision du 04/12/2026).
     */
    public function utilisateursComptes(): int
    {
        $pasDpo = fn ($query) => $query
            ->whereNull('role_conformite')
            ->orWhere('role_conformite', '!=', RoleConformite::Dpo->value);

        $membres = $this->memberships()->where($pasDpo)->count();

        $invitations = $this->invitations()
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->where($pasDpo)
            ->count();

        return $membres + $invitations;
    }

    /** Reste-t-il une place pour un utilisateur de plus (hors DPO) ? */
    public function peutAjouterUtilisateur(): bool
    {
        return $this->utilisateursComptes() < $this->maxUtilisateurs();
    }

        /** Message affiché quand la limite d'utilisateurs est atteinte. */
    public function messageLimiteUtilisateurs(): string
    {
        $max = $this->maxUtilisateurs();
        $actif = $this->abonnementActif();

        return $actif
            ? "Votre offre {$actif->nomOffre()} permet {$max} utilisateur(s), sans compter le DPO. Passez à une offre supérieure pour en ajouter."
            : "Sans abonnement, {$max} utilisateur(s) au plus, sans compter le DPO. Choisissez une offre pour en ajouter.";
    }

        // ---------- Les limites de l'offre (page Tarifs) ----------

    /**
     * Les dossiers APDP de l'organisation.
     *
     * @return HasMany<Formalite, $this>
     */
    public function formalites(): HasMany
    {
        return $this->hasMany(Formalite::class);
    }

        /**
     * Le registre des violations de l'organisation (cahier §3.9).
     *
     * @return HasMany<Violation, $this>
     */
    public function violations(): HasMany
    {
        return $this->hasMany(Violation::class);
    }

        /** @return HasMany<Sensibilisation, $this> */
    public function sensibilisations(): HasMany
    {
        return $this->hasMany(Sensibilisation::class);
    }
        /**
     * Les analyses d'impact de l'organisation (cahier §3.8).
     *
     * @return HasMany<Aipd, $this>
     */
    public function aipds(): HasMany
    {
        return $this->hasMany(Aipd::class);
    }

        /**
     * Les procédures de l'APDP envers l'organisation (cahier §3.12).
     *
     * @return HasMany<ProcedureApdp, $this>
     */
    public function proceduresApdp(): HasMany
    {
        return $this->hasMany(ProcedureApdp::class);
    }

        /**
     * Les rapports annuels à l'APDP (cahier §3.10).
     *
     * @return HasMany<RapportAnnuel, $this>
     */
    public function rapportsAnnuels(): HasMany
    {
        return $this->hasMany(RapportAnnuel::class)->orderByDesc('annee');
    }

    /** Nombre de formulaires APDP par an : celui de l'offre payée (null = sans limite), sinon celui fixé sans abonnement. */
    public function maxFormulaires(): ?int
    {
        $actif = $this->abonnementActif();

        if ($actif) {
            $offre = Tarifs::offre($actif->offre) ?? [];

            // null = « Tous types de formulaires » (Pro) : sans limite
            if (array_key_exists('formulaires', $offre) && $offre['formulaires'] === null) {
                return null;
            }

            return (int) ($offre['formulaires'] ?? 0);
        }

        return (int) config('sitael.essai_formulaires', 1);
    }

    /**
     * Formulaires APDP utilisés sur la période en cours : l'année d'abonnement, ou l'essai.
     * Un dossier refusé par l'APDP ne compte pas (proposition).
     */
    public function formulairesUtilises(): int
    {
        $actif = $this->abonnementActif();

        return $this->formalites()
            ->where('statut', '!=', 'refuse')
            ->when($actif, fn ($query) => $query->where('created_at', '>=', $actif->fin_le->copy()->subYear()))
            ->count();
    }

    /** Reste-t-il un formulaire APDP dans l'offre ? */
    public function peutCreerFormulaire(): bool
    {
        $max = $this->maxFormulaires();

        return $max === null || $this->formulairesUtilises() < $max;
    }

    /** Message affiché quand tous les formulaires APDP de l'offre sont utilisés. */
    public function messageLimiteFormulaires(): string
    {
        $max = $this->maxFormulaires();
        $actif = $this->abonnementActif();

        return $actif
            ? "Votre offre {$actif->nomOffre()} comprend {$max} formulaire(s) APDP par an. Passez à une offre supérieure pour en déposer d'autres."
            : "Sans abonnement, {$max} formulaire APDP. Choisissez une offre pour en déposer d'autres.";
    }

    /**
     * Le module fait-il partie de l'offre ? (injonctions, rapport_annuel, formation,
     * registre, violations, audit_analyse_impact : voir config/tarifs.php)
     */
    public function aModule(string $module): bool
    {
        $actif = $this->abonnementActif();

        $modules = $actif
            ? (Tarifs::offre($actif->offre)['modules'] ?? [])
            : config('sitael.essai_modules', []);

        return in_array($module, $modules, true);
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
            'validation' => StatutValidation::class,
            'validee_le' => 'datetime',
            'traitements_types' => 'array',         // NOUVEAU
            'onboarding_termine_le' => 'datetime',  // NOUVEAU
        ];
    }

    /**
     * L'organisation est-elle dans sa période d'essai gratuit ?
     * L'essai a été supprimé (décision du boss, 22/12) : seules les anciennes organisations en ont un.
     */
    public function estEnEssai(): bool
    {
        return $this->essai_jusqu_au !== null && $this->essai_jusqu_au->isFuture();
    }

    // ---------- La vérification par l'équipe dpo.bj (décision du boss, 22/12) ----------

    /** L'organisation a-t-elle été acceptée par un administrateur dpo.bj ? (un espace personnel l'est toujours) */
    public function estAcceptee(): bool
    {
        return $this->is_personal || $this->validation === StatutValidation::Acceptee;
    }

    public function estRefusee(): bool
    {
        return ! $this->is_personal && $this->validation === StatutValidation::Refusee;
    }

    /**
     * Peut-on travailler dans Sitael ? Il faut une organisation acceptée ET une offre payée.
     * (« sitael.abonnement_obligatoire » n'est coupé que pour les tests automatiques, voir phpunit.xml.)
     */
    public function accesOuvert(): bool
    {
        if ($this->is_personal) {
            return true;
        }

        if (! $this->estAcceptee()) {
            return false;
        }

        return ! config('sitael.abonnement_obligatoire', true) || $this->abonnementActif() !== null;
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