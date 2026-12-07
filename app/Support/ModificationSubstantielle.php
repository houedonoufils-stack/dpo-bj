<?php

namespace App\Support;

use App\Models\EngagementConformite;
use App\Models\Tache;
use App\Models\Traitement;
use App\Models\TraitementVersion;
use App\Models\User;
use App\Notifications\AlerteSitael;

/**
 * Cahier §3.1 : « toute modification substantielle crée une tâche et prépare
 * le formulaire d'engagement de conformité ».
 */
class ModificationSubstantielle
{
    /**
     * PROPOSITION (à valider par le boss) : les champs dont le changement est « substantiel ».
     * Les autres (nom, service, volume, mesures de sécurité, service des droits) ne le sont pas.
     */
    public const CHAMPS_SUBSTANTIELS = [
        'finalite',
        'base_legale',
        'personnes_concernees',
        'categories_donnees',
        'donnees_sensibles',
        'destinataires',
        'sous_traitants',
        'duree_conservation',
        'transfert_hors_benin',
        'transfert_details',
    ];

    /** PROPOSITION : délai pour déposer l'engagement, en jours après la signature. */
    public const ECHEANCE_JOURS = 30;

    /** Les changements substantiels parmi une liste de changements. */
    public static function substantiels(array $changements): array
    {
        return array_values(array_filter(
            $changements,
            fn (array $c) => in_array($c['champ'], self::CHAMPS_SUBSTANTIELS, true),
        ));
    }

    /**
     * Appelé à la signature d'une nouvelle version (v2, v3…).
     * Retourne l'engagement préparé, ou null si la modification n'est pas substantielle.
     */
    public static function apresSignature(Traitement $fiche, User $signataire): ?EngagementConformite
    {
        $version = $fiche->version ?? 1;

        $precedente = $fiche->versions()->where('version', '<', $version)->first();

        if ($precedente === null) {
            return null; // Première version : rien à comparer.
        }

        $changements = TraitementVersion::differences($precedente->contenu, TraitementVersion::contenuDe($fiche));

        $engagement = null;

        if (self::substantiels($changements) !== []) {
            $engagement = $fiche->engagements()->updateOrCreate(
                ['version_apres' => $version],
                [
                    'team_id' => $fiche->team_id,
                    'type' => $fiche->type_modification ?? 'modification',
                    'motif' => $fiche->motif_modification,
                    'version_avant' => $precedente->version,
                    'changements' => array_map(fn (array $c) => [
                        ...$c,
                        'substantiel' => in_array($c['champ'], self::CHAMPS_SUBSTANTIELS, true),
                    ], $changements),
                    'statut' => 'brouillon',
                ],
            );

            $responsable = self::quiDepose($fiche) ?? $signataire;

            $tache = Tache::firstOrCreate(
                ['engagement_id' => $engagement->id],
                [
                    'team_id' => $fiche->team_id,
                    'traitement_id' => $fiche->id,
                    'type' => 'engagement_conformite',
                    'titre' => "Déposer l'engagement de conformité : {$fiche->nom}",
                    'description' => "Version {$precedente->version} → {$version}. Vérifier le brouillon puis le déposer à l'APDP.",
                    'assigne_a' => $responsable->id,
                    'cree_par' => $signataire->id,
                    'echeance' => now()->addDays(self::ECHEANCE_JOURS)->toDateString(),
                    'statut' => 'a_faire',
                ],
            );

            if ($tache->wasRecentlyCreated && ! $responsable->is($signataire)) {
                $responsable->notify(new AlerteSitael(
                    'Engagement de conformité à déposer',
                    "La fiche « {$fiche->nom} » de {$fiche->team->name} a été modifiée de façon substantielle.",
                    "/{$fiche->team->slug}/taches",
                ));
            }
        }

        // La modification est traitée : on vide le type et le motif pour la prochaine fois.
        $fiche->forceFill(['type_modification' => null, 'motif_modification' => null])->saveQuietly();

        return $engagement;
    }

    /** Qui dépose : le DPO de l'organisation, sinon un responsable. */
    private static function quiDepose(Traitement $fiche): ?User
    {
        foreach (['dpo', 'responsable'] as $role) {
            $membre = $fiche->team->members()->wherePivot('role_conformite', $role)->orderBy('users.id')->first();

            if ($membre) {
                return $membre;
            }
        }

        return null;
    }
}