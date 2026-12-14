<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\User;
use App\Observers\ObservateurSecuriteCompte;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->bind(\App\Support\Fedapay\Passerelle::class, \App\Support\Fedapay\PasserelleSdk::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Journal de sécurité : chaque changement sensible d'un compte est noté (mot de passe, 2FA, accès…)
        User::observe(ObservateurSecuriteCompte::class);

                // En production, tous les liens générés par Laravel (pages, e-mails) commencent par https://
            if ($this->app->environment('production'))  {
            URL::forceScheme('https');
        }

                // E-mail de vérification de Sitael, en français et sans donnée personnelle
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('Confirmez votre adresse e-mail · Sitael')
            ->greeting('Bonjour,')
            ->line('Merci d\'avoir créé votre compte Sitael. Cliquez sur le bouton ci-dessous pour confirmer votre adresse e-mail.')
            ->action('Confirmer mon adresse', $url)
            ->line('Ce lien expire dans '.config('auth.verification.expire', 60).' minutes.')
            ->line('Si vous n\'avez pas créé de compte, ignorez simplement cet e-mail.')
            ->salutation('L\'équipe dpo.bj'));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
