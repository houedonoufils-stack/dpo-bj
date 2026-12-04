<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ce qui se passe juste après l'inscription.
 */
class RegisterResponse implements RegisterResponseContract
{
    use RedirectsToCurrentTeam;

    public function toResponse($request): Response
    {
        $user = $request->user();

        // Invité : compte créé depuis l'invitation, adresse confirmée par le code reçu (CreateNewUser).
        // On le déconnecte et on l'envoie sur la connexion, pour qu'il entre lui-même dans l'organisation.
        if ($request->filled('invitation') && $user?->hasVerifiedEmail()) {
            $organisation = $user->currentTeam?->name;
            $email = $user->email;

            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', "Votre compte est créé. Connectez-vous pour entrer dans « {$organisation} ».")
                ->with('email_inscrit', $email);
        }

        // Les autres (nouveau client, apprenant) : comme avant, vers le tableau de bord de leur espace
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 201)
            : redirect()->intended($this->redirectPathForCurrentTeam($request, Fortify::redirects('register')));
    }
}
