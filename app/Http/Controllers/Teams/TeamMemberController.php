<?php

namespace App\Http\Controllers\Teams;

use App\Enums\FonctionMembre;
use App\Enums\RoleConformite;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\UpdateTeamMemberRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TeamMemberController extends Controller
{
    /**
     * Met à jour l'accès, le rôle de conformité ou la fonction d'un membre.
     */
    public function update(UpdateTeamMemberRequest $request, Team $team, User $user): RedirectResponse
    {
        Gate::authorize('updateMember', $team);

        $membership = $team->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $changements = [];

        if ($request->has('role')) {
            // L'accès du titulaire du compte ne se change pas ici
            abort_if($membership->role === TeamRole::Owner, 403, __('The team owner cannot be removed.'));
            $changements['role'] = TeamRole::from($request->validated('role'));
        }

                if ($request->has('role_conformite')) {
            $nouveauRole = RoleConformite::tryFrom((string) $request->validated('role_conformite'));

            // Un DPO n'est pas compté dans la limite d'utilisateurs. Le passer à un autre rôle
            // l'y fait entrer : il faut donc qu'il reste une place dans l'offre.
            if ($membership->role_conformite === RoleConformite::Dpo
                && $nouveauRole !== RoleConformite::Dpo
                && ! $team->peutAjouterUtilisateur()) {
                Inertia::flash('toast', ['type' => 'error', 'message' => $team->messageLimiteUtilisateurs()]);

                return to_route('teams.edit', ['team' => $team->slug]);
            }

            $changements['role_conformite'] = $nouveauRole;
        }

        if ($request->has('fonction')) {
            $changements['fonction'] = FonctionMembre::tryFrom((string) $request->validated('fonction'));
        }

        $membership->update($changements);

        $alerte = FonctionMembre::alerte($membership->role_conformite, $membership->fonction);

        Inertia::flash('toast', $alerte
            ? ['type' => 'warning', 'message' => $alerte]
            : ['type' => 'success', 'message' => __('Member role updated.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Remove the specified team member.
     */
    public function destroy(Team $team, User $user): RedirectResponse
    {
        Gate::authorize('removeMember', $team);

        abort_if($team->owner()?->is($user), 403, __('The team owner cannot be removed.'));

        $team->memberships()
            ->where('user_id', $user->id)
            ->delete();

        if ($user->isCurrentTeam($team)) {
            $user->switchTeam($user->personalTeam());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }
}
