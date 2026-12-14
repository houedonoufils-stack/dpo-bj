<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\RegisterResponse;
use App\Http\Responses\ReponseLienMotDePasse;
use App\Http\Responses\TwoFactorLoginResponse;
use App\Http\Responses\VerifyEmailResponse;
use App\Models\TeamInvitation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use App\Models\User;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Contracts\PasswordResetResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, TwoFactorLoginResponse::class);
        $this->app->singleton(VerifyEmailResponseContract::class, VerifyEmailResponse::class);

        // « Mot de passe oublié » : même message que l'adresse ait un compte ou non (sécurité)
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, ReponseLienMotDePasse::class);

        // Après la déconnexion de Sitael, on revient sur le site public (page Blade, hors Inertia).
        // Inertia::location() force un vrai rechargement, au lieu d'afficher le site dans une fenêtre.
        $this->app->instance(LogoutResponse::class, new class implements LogoutResponse
        {
            public function toResponse($request)
            {
                return Inertia::location(route('home'));
            }
        });

        // Après avoir choisi son mot de passe : l'équipe dpo.bj (admin, formateurs) va vers le back-office,
        // les autres vers la connexion de Sitael.
        $this->app->bind(PasswordResetResponse::class, fn () => new class implements PasswordResetResponse
        {
            public function toResponse($request)
            {
                $role = User::where('email', $request->input('email'))->value('role_plateforme');

                return Inertia::location(in_array($role, User::ROLES_BACK_OFFICE, true)
                    ? url('/admin/login')
                    : route('login'));
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
        public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureConnexion();
    }



        /**
     * Une adresse = un seul compte. Les comptes du back-office (admin, formateurs)
     * se connectent sur /admin, jamais sur Sitael.
     */
    private function configureConnexion(): void
    {
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where(Fortify::username(), $request->input(Fortify::username()))->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null; // message habituel « identifiants incorrects »
            }

            if (in_array($user->role_plateforme, User::ROLES_BACK_OFFICE, true)) {
                throw ValidationException::withMessages([
                    Fortify::username() => 'Ce compte est un compte du back-office dpo.bj. Connectez-vous sur la page du back-office.',
                ]);
            }

            // « Se souvenir de moi » est retiré (décision du 14/12/2026) : jamais de cookie de reconnexion
            $request->merge(['remember' => false]);

            if ($user->estDesactive()) {
                throw ValidationException::withMessages([
                    Fortify::username() => 'Ce compte est désactivé. Contactez dpo.bj pour en savoir plus.',
                ]);
            }

            return $user;
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
            'teamInvitation' => $this->teamInvitation($request),
            // Adresse qu'on vient d'inscrire (invité renvoyé sur la connexion) : pour la pré-remplir
            'emailInscrit' => $request->session()->get('email_inscrit'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn (Request $request) => Inertia::render('auth/register', [
            'teamInvitation' => $this->teamInvitation($request),
            'offre' => $this->offreChoisie($request),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return [
                // 5 essais par minute pour une même adresse depuis une même IP
                Limit::perMinute(5)->by($throttleKey),
                // 20 essais par minute depuis une même IP, toutes adresses confondues
                // (un robot qui essaie le même mot de passe sur beaucoup d'adresses)
                Limit::perMinute(20)->by('ip|'.$request->ip()),
                // 50 essais par heure sur une même adresse, toutes IP confondues
                // (un robot qui change d'IP pour deviner le mot de passe d'un seul compte)
                Limit::perHour(50)->by('compte|'.Str::lower((string) $request->input(Fortify::username()))),
            ];
        });

    }

    /**
     * Get the pending team invitation context for auth pages.
     *
     * @return array{code: string, teamName: string, email: string}|null
     */
    private function teamInvitation(Request $request): ?array
    {
        $invitationCode = $request->query('invitation');

        if (! is_string($invitationCode)) {
            return null;
        }

        $invitation = TeamInvitation::query()
            ->with('team')
            ->where('code', $invitationCode)
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->first();

        if (! $invitation) {
            return null;
        }

        return [
            'code' => $invitation->code,
            'teamName' => $invitation->team->name,
            // Pour pré-remplir l'adresse : le compte doit être créé avec l'adresse invitée
            'email' => $invitation->email,
        ];
    }

    /**
     * L'offre choisie sur la page Tarifs (/register?offre=basic), pour l'afficher sur l'inscription.
     *
     * @return array{slug: string, nom: string, prix: string}|null
     */
    private function offreChoisie(Request $request): ?array
    {
        $slug = $request->query('offre');

        if (! is_string($slug)) {
            return null;
        }

        $offre = collect(config('tarifs.offres'))->firstWhere('slug', $slug);

        if (! $offre) {
            return null;
        }

        // Prix annuel : 12 mois moins les mois offerts (12 payés 10)
        $mois = 12 - (int) config('tarifs.remise_annuelle_mois');

        return [
            'slug' => $offre['slug'],
            'nom' => $offre['nom'],
            'prix' => number_format($offre['prix_mensuel'] * $mois, 0, ',', ' '),
        ];
    }
}
