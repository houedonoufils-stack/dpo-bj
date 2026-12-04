<?php

namespace App\Http\Controllers;

use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Le lien reçu par e-mail (/invitations/CODE) : il envoie chacun au bon endroit,
 * selon qu'il est connecté ou non, et avec quel compte.
 */
class LienInvitationController extends Controller
{
    public function afficher(Request $request, TeamInvitation $invitation): Response|RedirectResponse
    {
        if ($invitation->accepted_at !== null || $invitation->expires_at?->isPast()) {
            return to_route('login')->with('status', "Cette invitation n'est plus valable. Demandez une nouvelle invitation.");
        }

        $emailInvite = strtolower($invitation->email);
        $user = $request->user();

        // Personne n'est connecté : inscription si le compte n'existe pas, sinon connexion
        if ($user === null) {
            $compteExiste = User::whereRaw('LOWER(email) = ?', [$emailInvite])->exists();

            return to_route($compteExiste ? 'login' : 'register', ['invitation' => $invitation->code]);
        }

        // Connecté avec la bonne adresse : le tableau de bord affiche l'invitation à accepter
        if (strtolower($user->email) === $emailInvite) {
            return to_route('dashboard');
        }

        // Connecté avec un autre compte (ordinateur partagé, tests…)
        return Inertia::render('invitations/autre-compte', [
            'organisation' => $invitation->team->name,
            'emailInvite' => self::masquer($invitation->email),
            'emailConnecte' => $user->email,
            'code' => $invitation->code,
        ]);
    }

    /** « Me déconnecter et continuer » : on déconnecte, puis on revient au lien d'invitation. */
    public function changerDeCompte(Request $request, TeamInvitation $invitation): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('invitations.afficher', $invitation->code);
    }

    /** « comptable@test.bj » devient « c********@test.bj ». */
    private static function masquer(string $email): string
    {
        [$nom, $domaine] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($nom, 0, 1).str_repeat('*', max(mb_strlen($nom) - 1, 1)).'@'.$domaine;
    }
}