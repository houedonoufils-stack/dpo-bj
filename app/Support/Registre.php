<?php

namespace App\Support;

use App\Enums\EtapeFiche;
use App\Enums\PermissionConformite;
use App\Enums\RoleConformite;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;

/**
 * Règles du registre des traitements (cahier des charges, sections 2.3, 3.1 et 6.1).
 */
class Registre
{
    /** Les champs de l'art. 409 qui comptent pour la complétude d'une fiche. */
    public const CHAMPS_409 = [
        'finalite' => 'Finalité',
        'base_legale' => 'Base légale',
        'personnes_concernees' => 'Personnes concernées',
        'categories_donnees' => 'Catégories de données',
        'destinataires' => 'Destinataires',
        'duree_conservation' => 'Durée de conservation',
        'mesures_securite' => 'Mesures de sécurité',
        'service_droits' => 'Service où s\'exercent les droits',
    ];

    /**
     * Crée une fiche pour chaque traitement coché à l'onboarding qui n'en a pas encore,
     * préremplie avec config/registre.php. Renvoie le nombre de fiches créées.
     */
    public static function creerDepuisOnboarding(Team $team, ?User $auteur = null): int
    {
        $proposes = collect(Onboarding::traitementsProposes($team->secteur))->keyBy('slug');
        $existants = $team->traitements()->pluck('type_slug')->filter()->all();
        $creees = 0;

        foreach ($team->traitements_types ?? [] as $slug) {
            if (in_array($slug, $existants, true) || ! $proposes->has($slug)) {
                continue;
            }

            $type = $proposes->get($slug);

            $team->traitements()->create([
                ...config("registre.{$slug}", []),
                'nom' => $type['nom'],
                'type_slug' => $slug,
                'formalite' => $type['formalite'],
                'etape' => EtapeFiche::Brouillon,
                'cree_par' => $auteur?->id,
            ]);

            $creees++;
        }

        return $creees;
    }

    /** Pourcentage des champs de l'art. 409 remplis (0 à 100). */
    public static function completude(Traitement $fiche): int
    {
        $remplis = collect(array_keys(self::CHAMPS_409))
            ->filter(fn (string $champ) => filled($fiche->getAttribute($champ)))
            ->count();

        return (int) round($remplis / count(self::CHAMPS_409) * 100);
    }

    /**
     * Contrôles de cohérence (section 3.1) : ce qui manque ou demande attention.
     *
     * @return list<array{niveau: 'ok'|'attention', texte: string}>
     */
    public static function controles(Traitement $fiche): array
    {
        $manquants = collect(self::CHAMPS_409)
            ->filter(fn (string $label, string $champ) => blank($fiche->getAttribute($champ)))
            ->values();

        $controles = [];

        $controles[] = $manquants->isEmpty()
            ? ['niveau' => 'ok', 'texte' => 'Champs de l\'art. 409 : complets']
            : ['niveau' => 'attention', 'texte' => 'À compléter : '.$manquants->implode(', ').'.'];

        if ($fiche->donnees_sensibles) {
            $controles[] = ['niveau' => 'attention', 'texte' => 'Données sensibles : autorisation de l\'APDP requise (art. 407) et AIPD probable (art. 428).'];
        }

        if ($fiche->transfert_hors_benin && blank($fiche->transfert_details)) {
            $controles[] = ['niveau' => 'attention', 'texte' => 'Transfert hors du Bénin : précisez le pays et le destinataire (art. 391).'];
        }

        return $controles;
    }

    /** Peut-il créer des fiches dans ce registre ? Le DPO et le responsable du traitement. */
    public static function peutCreer(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    /**
     * Peut-il modifier cette fiche ?
     * Le DPO et le responsable : toujours. Le référent : seulement la fiche qui lui est
     * confiée, tant qu'elle est chez lui (brouillon ou renvoyée). Le lecteur : jamais.
     */
    public static function peutModifier(User $user, Traitement $fiche): bool
    {
        $team = $fiche->team;

        if (self::peutCreer($user, $team)) {
            return true;
        }

        return $user->roleConformite($team) === RoleConformite::Referent
            && $fiche->confie_a === $user->id
            && $fiche->etape->chezLeReferent();
    }
}