<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Support\EspaceOrganisation;
use App\Notifications\AlerteSitael;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentTeam' => fn () => $user?->currentTeam ? $user->toUserTeam($user->currentTeam) : null,
            'teams' => fn () => $user?->toUserTeams(includeCurrent: true) ?? [],
            'peutCreerOrganisation' => fn () => $user?->peutCreerOrganisation() ?? false,
            // Liens du menu « CONFORMITÉ · SITAEL » selon le rôle dans l'organisation choisie
                        'menuOrganisation' => fn () => $user ? EspaceOrganisation::menu($user, $user->currentTeam) : [],
            // Cloche 🔔 : le nombre de non lues et les 8 dernières alertes de Sitael
            'notifications' => fn () => $user ? [
                'nonLues' => $user->unreadNotifications()->where('type', AlerteSitael::class)->count(),
                'liste' => $user->notifications()
                    ->where('type', AlerteSitael::class)
                    ->limit(8)
                    ->get()
                    ->map(fn ($notification) => [
                        'id' => $notification->id,
                        'titre' => $notification->data['titre'] ?? '',
                        'texte' => $notification->data['texte'] ?? '',
                        'lue' => $notification->read_at !== null,
                        'quand' => $notification->created_at->locale('fr')->diffForHumans(),
                    ])
                    ->all(),
            ] : null,
        ];
        
    }
}
