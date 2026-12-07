<?php

namespace App\Support;

use App\Enums\PermissionConformite;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\TraitementVersion;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Le contenu de l'export du registre des activités de traitement
 * (cahier §3.1, art. 435 : « tenu à la disposition de l'APDP, avec export PDF et tableur »).
 */
class ExportRegistre
{
    /** Les colonnes de l'export, dans l'ordre : d'abord l'identification, puis l'art. 409, puis le suivi. */
    public const COLONNES = [
        'nom' => 'Traitement',
        'service' => 'Service',
        'finalite' => 'Finalité',
        'base_legale' => 'Base légale',
        'personnes_concernees' => 'Personnes concernées',
        'volume' => 'Nombre approximatif',
        'categories_donnees' => 'Catégories de données',
        'donnees_sensibles' => 'Données sensibles',
        'destinataires' => 'Destinataires',
        'sous_traitants' => 'Sous-traitants',
        'duree_conservation' => 'Durée de conservation',
        'mesures_securite' => 'Mesures de sécurité',
        'transfert_hors_benin' => 'Transfert hors du Bénin',
        'transfert_details' => 'Pays et destinataire du transfert',
        'service_droits' => "Service où s'exercent les droits",
        'formalite' => 'Formalité APDP',
        'etape' => 'Étape',
        'version' => 'Version',
        'validee' => 'Validée par / le',
    ];

    /**
     * PROPOSITION (à valider par le boss) : seuls le responsable et le DPO exportent,
     * car un export fait sortir le registre de Sitael.
     */
    public static function peutExporter(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    /** Les informations d'en-tête : organisation, date, nombre de fiches. */
    public static function entete(Team $team, Collection $lignes): array
    {
        return [
            'organisation' => $team->name,
            'date' => now()->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i'),
            'total' => $lignes->count(),
            'validees' => $lignes->where('estValidee', true)->count(),
        ];
    }

    /**
     * Une ligne lisible par fiche, triée par nom.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function lignes(Team $team): Collection
    {
        return Traitement::where('team_id', $team->id)
            ->with('validePar:id,name')
            ->orderBy('nom')
            ->get()
            ->map(function (Traitement $fiche) {
                $ligne = [];

                foreach (self::COLONNES as $champ => $libelle) {
                    $ligne[$champ] = match ($champ) {
                        'formalite' => self::formalite($fiche->formalite),
                        'etape' => $fiche->etape->label(),
                        'version' => 'v'.($fiche->version ?? 1),
                        'validee' => $fiche->valide_le
                            ? ($fiche->validePar?->name ?? 'Compte supprimé').' · '.$fiche->valide_le->timezone('Africa/Porto-Novo')->format('d/m/Y')
                            : 'Non validée',
                        default => TraitementVersion::afficher($champ, $fiche->getAttributes()[$champ] ?? null),
                    };
                }

                $ligne['estValidee'] = $fiche->valide_le !== null;

                return $ligne;
            });
    }

    /** Le nom du fichier téléchargé, sans accent ni espace. */
    public static function nomFichier(Team $team, string $extension): string
    {
        return 'registre-'.$team->slug.'-'.now()->format('Y-m-d').'.'.$extension;
    }

    private static function formalite(?string $formalite): string
    {
        return match ($formalite) {
            'autorisation' => 'Autorisation préalable (art. 407)',
            'declaration' => 'Déclaration préalable (art. 405)',
            null, '' => '—',
            default => $formalite,
        };
    }
}