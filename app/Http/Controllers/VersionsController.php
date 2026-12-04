<?php

namespace App\Http\Controllers;

use App\Enums\PermissionConformite;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\TraitementVersion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * L'historique des versions signées d'une fiche du registre (cahier §3.1).
 */
class VersionsController extends Controller
{
    public function __invoke(Request $request, Team $current_team, Traitement $traitement): Response
    {
        abort_if($current_team->is_personal, 404);
        abort_unless($traitement->team_id === $current_team->id, 404);
        abort_unless($request->user()->aPermissionConformite($current_team, PermissionConformite::Consulter), 403);

        // De la plus ancienne à la plus récente, pour comparer chacune à la précédente.
        $versions = $traitement->versions()->with('signataire:id,name')->get()->sortBy('version')->values();

        $liste = [];
        $precedente = null;

        foreach ($versions as $v) {
            $liste[] = [
                'version' => $v->version,
                'signataire' => $v->signataire?->name ?? 'Compte supprimé',
                'date' => $v->valide_le->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i'),
                'changements' => $precedente ? TraitementVersion::differences($precedente->contenu, $v->contenu) : [],
            ];
            $precedente = $v;
        }

        // Ce qui a changé depuis la dernière signature (si la fiche est en cours de modification).
        $derniere = $versions->last();
        $enCours = $derniere && $traitement->version > $derniere->version
            ? TraitementVersion::differences($derniere->contenu, TraitementVersion::contenuDe($traitement))
            : null;

        // Le contenu complet d'une version, si on a cliqué sur « Lire ».
        $choisie = $versions->firstWhere('version', (int) $request->query('v'));

        return Inertia::render('registre/versions', [
            'team' => ['name' => $current_team->name, 'slug' => $current_team->slug],
            'fiche' => ['id' => $traitement->id, 'nom' => $traitement->nom, 'version' => $traitement->version ?? 1],
            'versions' => array_reverse($liste),
            'enCours' => $enCours,
            'lecture' => $choisie ? [
                'version' => $choisie->version,
                'champs' => collect(TraitementVersion::CHAMPS)->map(fn ($libelle, $champ) => [
                    'libelle' => $libelle,
                    'valeur' => TraitementVersion::afficher($champ, $choisie->contenu[$champ] ?? null),
                ])->values(),
            ] : null,
        ]);
    }
}