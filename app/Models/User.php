<?php

namespace App\Models;

use App\Concerns\HasTeams;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;

use Illuminate\Support\Facades\Auth;

use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Enums\AccesAdmin;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $role_plateforme
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $current_team_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team|null $currentTeam
 * @property-read Collection<int, Team> $ownedTeams
 * @property-read Collection<int, Membership> $teamMemberships
 * @property-read Collection<int, Team> $teams
 */
#[Fillable(['name', 'email', 'password', 'current_team_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasTeams, Notifiable, TwoFactorAuthenticatable;
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;

    /** Rôles de l'équipe dpo.bj autorisés dans le back-office. */
    public const ROLES_BACK_OFFICE = ['admin', 'formateur'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'derniere_connexion_le' => 'datetime',
            'desactive_le' => 'datetime',
            'admin_principal' => 'boolean',
            'acces_admin' => 'array',
        ];
    }

    /** Seule l'équipe dpo.bj, avec un e-mail vérifié, entre dans le back-office (/admin). */
        /** Seule l'équipe dpo.bj, avec un e-mail vérifié et un compte actif, entre dans le back-office. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->estDuBackOffice()
            && $this->hasVerifiedEmail()
            && ! $this->estDesactive();
    }

    /** L'utilisateur est-il administrateur de dpo.bj ? */
    public function estAdmin(): bool
    {
        return $this->role_plateforme === 'admin';
    }

        /** L'administrateur principal : un seul, il a tous les accès, toujours. */
    public function estAdminPrincipal(): bool
    {
        return $this->estAdmin() && (bool) $this->admin_principal;
    }

    /**
     * Les accès de ce compte au back-office.
     *
     * @return list<AccesAdmin>
     */
    public function accesAdmin(): array
    {
        if (! $this->estAdmin() || $this->estDesactive()) {
            return [];
        }

        if ($this->estAdminPrincipal()) {
            return AccesAdmin::cases();
        }

        return collect($this->acces_admin ?? [])
            ->map(fn ($valeur) => AccesAdmin::tryFrom((string) $valeur))
            ->filter()
            ->values()
            ->all();
    }

    public function aAcces(AccesAdmin $acces): bool
    {
        return in_array($acces, $this->accesAdmin(), true);
    }

    /** La personne connectée a-t-elle cet accès au back-office ? */
    public static function connecteA(AccesAdmin $acces): bool
    {
        $utilisateur = Auth::user();

        return $utilisateur instanceof self && $utilisateur->aAcces($acces);
    }
 
    /** La personne connectée est-elle l'administrateur principal ? */
    public static function connecteEstAdminPrincipal(): bool
    {
        $utilisateur = Auth::user();

        return $utilisateur instanceof self && $utilisateur->estAdminPrincipal();
    }

        /** La personne actuellement connectée est-elle admin du back-office ? */
    public static function connecteEstAdmin(): bool
    {
        $utilisateur = Auth::user();

        return $utilisateur instanceof self && $utilisateur->estAdmin();
    }

        /** La personne actuellement connectée est-elle formateur ? */
    public static function connecteEstFormateur(): bool
    {
        $utilisateur = Auth::user();

        return $utilisateur instanceof self && $utilisateur->role_plateforme === 'formateur';
    }

        /** Sessions animées par ce formateur. */
    public function sessionsAnimees(): HasMany
    {
        return $this->hasMany(FormationSession::class, 'formateur_id');
    }

        /** Compte de l'équipe dpo.bj (admin ou formateur) : back-office seulement, jamais Sitael. */
    public function estDuBackOffice(): bool
    {
        return in_array($this->role_plateforme, self::ROLES_BACK_OFFICE, true);
    }

    /** « Client », « Formateur » ou « Administrateur », pour l'affichage. */
    public function typeCompte(): string
    {
        return match ($this->role_plateforme) {
            'admin' => 'Administrateur',
            'formateur' => 'Formateur',
            default => 'Client',
        };
    }

    public function estDesactive(): bool
    {
        return $this->desactive_le !== null;
    }

    /** L'admin qui a désactivé ce compte. */
    public function desactivePar(): BelongsTo
    {
        return $this->belongsTo(self::class, 'desactive_par');
    }

    /**
     * Désactive le compte : plus de connexion possible, sessions ouvertes fermées.
     * Rien n'est effacé. Champs remplis par le code uniquement (jamais par un formulaire).
     */
    public function desactiver(User $par, string $motif): void
    {
        $this->forceFill([
            'desactive_le' => now(),
            'desactive_motif' => $motif,
            'desactive_par' => $par->id,
            'remember_token' => Str::random(60), // « Se souvenir de moi » ne marche plus
        ])->save();

        // Ferme les sessions déjà ouvertes (les sessions sont en base de données)
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)->delete();
        }
    }

    public function reactiver(): void
    {
        $this->forceFill([
            'desactive_le' => null,
            'desactive_motif' => null,
            'desactive_par' => null,
        ])->save();
    }

    /**
     * Pourquoi ce compte ne peut pas être supprimé. null = il peut l'être.
     * On ne supprime jamais un compte qui porte des données d'un client ou des reçus.
     */
    public function raisonNonSupprimable(): ?string
    {
        if ($this->estDuBackOffice()) {
            return "Un compte de l'équipe dpo.bj ne se supprime pas : désactivez-le.";
        }

        if ($this->teams()->where('teams.is_personal', false)->exists()) {
            return "Ce compte fait partie d'une organisation : le supprimer effacerait des données du client. Désactivez-le.";
        }

        if (Paiement::query()->where('initie_par', $this->id)->exists()) {
            return 'Ce compte a lancé un paiement : les reçus doivent être conservés. Désactivez-le.';
        }

        return null;
    }
        /**
     * Crée le jeton secret d'un lien « choisir son mot de passe »
     * (même mécanisme que « mot de passe oublié »).
     */
    public function creerJetonMotDePasse(): string
    {
        /** @var PasswordBroker $broker */
        $broker = Password::broker();

        return $broker->createToken($this);
    }
}