<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Support\EspaceApprenant;
use App\Support\TableauOrganisation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Le tableau de bord : celui de la formation dans l'espace personnel,
     * celui de l'organisation dans une organisation.
     */
    public function __invoke(Request $request, Team $current_team): Response
    {
        $user = $request->user();
        $email = strtolower($user->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn ($invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        // Une organisation : son propre tableau de bord, selon le rôle
        if (! $current_team->is_personal) {
            return Inertia::render('organisation/tableau-de-bord', [
                'pendingInvitations' => $pendingInvitations,
                'organisation' => TableauOrganisation::pour($user, $current_team),
            ]);
        }

        // L'espace personnel : le tableau de bord de la formation (inchangé)
        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'apprenant' => EspaceApprenant::pour($user),
        ]);
    }
}