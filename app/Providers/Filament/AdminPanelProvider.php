<?php

namespace App\Providers\Filament;

use App\Filament\AvatarInitiales;
use App\Http\Middleware\DeconnecterApresInactivite;
use Illuminate\Support\Facades\Auth;
use App\Filament\Pages\Dashboard;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // La porte du back-office : séparée de celle de Sitael
            ->login()
            // « Mon compte » du back-office : nom, e-mail, mot de passe, double authentification
            ->profile(isSimple: false)
            // Double authentification par application (Google Authenticator, etc.), avec codes de secours
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])
            ->brandName('dpo.bj · Back-office')
            ->brandLogo(asset('images/logo-dpo.png'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('images/logo-dpo.png'))
            // Pastille de profil dessinée sur place : le nom n'est jamais envoyé à un site extérieur
            ->defaultAvatarProvider(AvatarInitiales::class)
            ->colors([
                'primary' => Color::Sky,
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->collapsibleNavigationGroups(false)
            // Style « technique bleu clair » du site, sans compilation
            ->darkMode(false)
            ->font('Plus Jakarta Sans', url: asset('css/polices-admin.css'), provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<link rel="stylesheet" href="'.asset('css/admin.css').'?v='.filemtime(public_path('css/admin.css')).'">')
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn (): string => view('filament.sidebar-utilisateur')->render())
            // Après 10 minutes sans clic ni frappe, la page part d'elle-même vers la connexion
            ->renderHook('panels::body.end', fn (): string => Auth::check() ? view('partials.deconnexion-inactivite', [
                'minutes' => DeconnecterApresInactivite::MINUTES_BACK_OFFICE,
                'adresse' => url('/admin/login'),
                'connecte' => true,
            ])->render() : '')
            // La cloche des notifications, en haut à droite
            ->databaseNotifications()
            // Le menu du rond en haut à droite : « Mon compte » ouvre la page du back-office, pas Sitael
            ->userMenuItems([
                'profile' => fn (Action $action) => $action->label('Mon compte'),
            ])
            ->navigationGroups(['Clients Sitael', 'Académie', 'Support', 'Paramètres'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                // Déconnexion après 10 minutes sans activité (les pages passent par ici)
                DeconnecterApresInactivite::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}