<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Http\Responses\FailedPasswordResetLinkRequestResponse as ReponseEchecFortify;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse as ReponseSuccesFortify;

/**
 * « Mot de passe oublié » : la même réponse, que l'adresse ait un compte ou non.
 *
 * Sans cela, un pirate saurait quelles adresses ont un compte sur Sitael
 * (message vert = compte existant, message rouge = pas de compte).
 * « Adresse inconnue » et « lien déjà envoyé il y a moins d'une minute » donnent donc
 * le même message vert que l'envoi réussi.
 */
class ReponseLienMotDePasse implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        if (in_array($this->status, [Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return (new ReponseSuccesFortify(Password::RESET_LINK_SENT))->toResponse($request);
        }

        return (new ReponseEchecFortify($this->status))->toResponse($request);
    }
}
