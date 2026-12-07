<?php

namespace App\Http\Controllers;

use App\Enums\PermissionConformite;
use App\Models\Team;
use App\Models\Traitement;
use App\Support\CircuitValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Reçoit les clics sur les boutons du circuit de validation d'une fiche.
 */
class CircuitController extends Controller
{
    /** Le message affiché après chaque action. */
    private const MESSAGES = [
        'envoyer' => 'Fiche envoyée. La personne suivante a été prévenue.',
        'verifier' => 'Fiche vérifiée. Le responsable a été prévenu pour la validation.',
        'valider' => 'Fiche validée et signée.',
        'renvoyer' => 'Fiche renvoyée avec votre commentaire.',
        'rouvrir' => 'Fiche rouverte : vous travaillez maintenant sur une nouvelle version.',
    ];

    public function __invoke(Request $request, Team $current_team, Traitement $traitement): RedirectResponse
    {
        abort_if($current_team->is_personal, 404);
        abort_unless($traitement->team_id === $current_team->id, 404);
        abort_unless($request->user()->aPermissionConformite($current_team, PermissionConformite::Consulter), 403);

        $donnees = $request->validate([
            'action' => ['required', 'string', Rule::in(array_keys(CircuitValidation::BOUTONS))],
            'commentaire' => ['nullable', 'string', 'max:2000'],
            'type_modification' => ['nullable', 'string', Rule::in(array_keys(\App\Models\EngagementConformite::TYPES))],
        ]);

            CircuitValidation::executer(
            $request->user(),
            $traitement,
            $donnees['action'],
            $donnees['commentaire'] ?? null,
            $donnees['type_modification'] ?? null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => self::MESSAGES[$donnees['action']]]);

        return to_route('registre.fiche', ['current_team' => $current_team->slug, 'traitement' => $traitement->id]);
    }
}