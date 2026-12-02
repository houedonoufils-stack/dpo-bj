<?php

namespace App\Http\Controllers;

use App\Models\CodePresence;
use App\Models\Presence;
use App\Support\EspaceApprenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * L'apprenant saisit le code du jour donné par le formateur dans la visio.
 * Une seule présence par jour ; le code doit être celui de sa session et ne pas être expiré.
 * Les essais sont limités (throttle sur la route) pour empêcher de deviner le code.
 */
class ValiderCodePresenceController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $donnees = $request->validate(
            ['code' => ['required', 'digits:6']],
            [
                'code.required' => 'Saisissez le code à 6 chiffres.',
                'code.digits' => 'Le code contient exactement 6 chiffres.',
            ],
        );

        $inscription = EspaceApprenant::sessionEnCours($request->user());

        if (! $inscription) {
            throw ValidationException::withMessages([
                'code' => "Vous n'avez pas de session de formation en cours aujourd'hui.",
            ]);
        }

        // Déjà enregistrée aujourd'hui (par code ou par le formateur) : on ne change rien
        if ($inscription->presences()->whereDate('jour', today())->exists()) {
            return back();
        }

        $code = CodePresence::query()
            ->where('formation_session_id', $inscription->formation_session_id)
            ->whereDate('jour', today())
            ->first();

        if (! $code || ! $code->estValide() || ! hash_equals($code->code, $donnees['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Code incorrect ou expiré. Demandez le code du jour à votre formateur.',
            ]);
        }

        Presence::create([
            'inscription_id' => $inscription->getKey(),
            'jour' => today(),
            'statut' => 'present',
            'methode' => 'code',
        ]);

        return back();
    }
}