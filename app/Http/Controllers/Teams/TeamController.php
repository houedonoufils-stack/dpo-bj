<?php

namespace App\Http\Controllers\Teams;

use App\Actions\Teams\CreateTeam;
use App\Enums\FonctionMembre;
use App\Enums\PermissionConformite;
use App\Enums\RoleConformite;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\DeleteTeamRequest;
use App\Http\Requests\Teams\SaveTeamRequest;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use App\Support\Tarifs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    /**
     * Display a listing of the user's teams.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('teams/index', [
            'teams' => $user->toUserTeams(includeCurrent: true),
        ]);
    }

    /**
     * Store a newly created team.
     */
    public function store(SaveTeamRequest $request, CreateTeam $createTeam): RedirectResponse
    {
        Gate::authorize('create', Team::class);

        $team = $createTeam->handle($request->user(), $request->validated('name'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Organisation créée. Notre équipe va la vérifier.']);

        // Nouvelle organisation : elle attend la vérification de l'équipe dpo.bj (décision du boss, 22/12).
        // Après l'accord et le paiement, le tableau de bord mène à l'onboarding (les 5 questions).
        return to_route('organisation.attente', ['current_team' => $team->slug]);
    }

    /**
     * Show the team edit page.
     */
    public function edit(Request $request, Team $team): Response
    {
        Gate::authorize('view', $team);

        $user = $request->user();

        // La situation réelle de l'abonnement (et non la seule date de l'essai)
        $actif = $team->is_personal ? null : $team->abonnementActif();
        $enAttente = $team->is_personal ? null : $team->abonnementEnAttente();

        return Inertia::render('teams/edit', [
            'team' => [
                'id' => $team->id,
                'name' => $team->name,
                'slug' => $team->slug,
                'isPersonal' => $team->is_personal,
                // Ancien essai gratuit (supprimé le 22/12) : seulement pour les organisations qui en avaient un
                'essaiJusquAu' => $team->essai_jusqu_au?->format('d/m/Y'),
                'enEssai' => $team->estEnEssai() && $actif === null,
                'onboardingTermine' => $team->onboardingTermine(),
                'peutPresenter' => $user->aPermissionConformite($team, PermissionConformite::PresenterOrganisation),
                // Limite d'utilisateurs de l'offre ou de l'essai (le DPO n'est pas compté)
                'utilisateurs' => $team->is_personal ? null : [
                    'comptes' => $team->utilisateursComptes(),
                    'max' => $team->maxUtilisateurs(),
                ],
            ],
            'members' => $team->members()->get()->map(function (User $member) {
                /** @var Membership $membership */
                $membership = $member->getRelation('pivot');

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'avatar' => $member->avatar ?? null,
                    'role' => $membership->role->value,
                    'role_label' => $membership->role->label(),
                    'role_conformite' => $membership->role_conformite?->value,
                    'role_conformite_label' => $membership->role_conformite?->label(),
                    'fonction' => $membership->fonction?->value,
                    'fonction_label' => $membership->fonction?->label(),
                    'alerte' => FonctionMembre::alerte($membership->role_conformite, $membership->fonction),
                ];
            }),
            'invitations' => $team->invitations()
                ->whereNull('accepted_at')
                ->get()
                ->map(fn ($invitation) => [
                    'code' => $invitation->code,
                    'email' => $invitation->email,
                    'role' => $invitation->role->value,
                    'role_label' => $invitation->role->label(),
                    'role_conformite_label' => $invitation->role_conformite?->label(),
                    'created_at' => $invitation->created_at->toISOString(),
                ]),
            'permissions' => $user->toTeamPermissions($team),
            'availableRoles' => TeamRole::assignable(),
            'rolesConformite' => RoleConformite::options(),
            'fonctions' => FonctionMembre::options(),
            'abonnement' => $team->is_personal ? null : [
                'actif' => $actif ? [
                    'nom' => $actif->nomOffre(),
                    'finLe' => $actif->fin_le->format('d/m/Y'),
                ] : null,
                'enAttente' => $enAttente ? [
                    'nom' => $enAttente->nomOffre(),
                    'prixTtc' => Tarifs::format($enAttente->prix_ttc),
                ] : null,
            ],
        ]);
    }

    /**
     * Update the specified team.
     */
    public function update(SaveTeamRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('update', $team);

        $team = DB::transaction(function () use ($request, $team) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            $team->update(['name' => $request->validated('name')]);

            return $team;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team updated.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Switch the user's current team.
     */
    public function switch(Request $request, Team $team): RedirectResponse
    {
        abort_unless($request->user()->belongsToTeam($team), 403);

        $request->user()->switchTeam($team);

        return back();
    }

    /**
     * Leave the specified team.
     */
    public function leave(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('leave', $team);

        $user = $request->user();

        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        $team->memberships()
            ->where('user_id', $user->id)
            ->delete();

        if ($fallbackTeam) {
            $user->switchTeam($fallbackTeam);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You left the team ":name"', ['name' => $team->name])]);

        return to_route('teams.index');
    }

    /**
     * Delete the specified team.
     */
    public function destroy(DeleteTeamRequest $request, Team $team): RedirectResponse
    {
        $user = $request->user();
        $fallbackTeam = $user->isCurrentTeam($team)
            ? $user->fallbackTeam($team)
            : null;

        DB::transaction(function () use ($user, $team) {
            User::where('current_team_id', $team->id)
                ->where('id', '!=', $user->id)
                ->each(fn (User $affectedUser) => $affectedUser->switchTeam($affectedUser->personalTeam()));

            $team->invitations()->delete();
            $team->memberships()->delete();
            $team->delete();
        });

        if ($fallbackTeam) {
            $user->switchTeam($fallbackTeam);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team deleted.')]);

        return to_route('teams.index');
    }
}