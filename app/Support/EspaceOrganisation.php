<?php

namespace App\Support;

use App\Enums\PermissionConformite;
use App\Enums\RoleConformite;
use App\Enums\TeamPermission;
use App\Models\Team;
use App\Models\User;

/**
 * Liens du menu « CONFORMITÉ · SITAEL » : chacun ne voit que les actions de son rôle
 * (accès au compte et rôle de conformité, cahier des charges, section 2.3).
 *
 * Chaque lien : cle (pour l'icône), titre, lien (null si pas encore construit) et bientot.
 */
class EspaceOrganisation
{
    /**
     * @return list<array{cle: string, titre: string, lien: ?string, bientot: bool}>
     */
    public static function menu(User $user, ?Team $team): array
    {
        if ($team === null || $team->is_personal) {
            return [];
        }

        // Pas encore acceptée par l'équipe dpo.bj, ou sans offre payée : pas de menu de travail
        // (décision du boss, 22/12). Celui qui gère le compte garde le lien vers l'abonnement.
        if (! $team->accesOuvert()) {
            return $team->estAcceptee() && $user->hasTeamPermission($team, TeamPermission::UpdateTeam)
                ? [self::lien('abonnement', 'Abonnement', "/organisations/{$team->slug}/abonnement")]
                : [];
        }

        $peut = fn (PermissionConformite $permission) => $user->aPermissionConformite($team, $permission);
        $role = $user->roleConformite($team);
        $registre = "/{$team->slug}/registre";

        $liens = [
            self::lien('organisation', 'Mon organisation', "/organisations/{$team->slug}"),
        ];

        if ($peut(PermissionConformite::PresenterOrganisation)) {
            $liens[] = self::lien('fiche', "Fiche de l'organisation", "/{$team->slug}/demarrage");
        }

              // Le registre et les tâches : tous les rôles de conformité (cahier §3.1 et §3.12)
        if ($peut(PermissionConformite::Consulter)) {
            $liens[] = self::lien('registre', 'Registre', $registre);
            $liens[] = self::lien('taches', 'Tâches', "/{$team->slug}/taches");

            // Les violations (cahier §3.9) : seulement si l'offre les comprend (Pro, page Tarifs).
            // Tout membre peut déclarer, pour signaler vite depuis le terrain.
            if (Violations::moduleActif($team)) {
                $liens[] = self::lien('violations', 'Violations', "/{$team->slug}/violations");
            }
                        // L'audit et l'analyse d'impact (cahier §3.8) : seulement si l'offre les comprend (Pro)
            if (AnalysesImpact::moduleActif($team)) {
                $liens[] = self::lien('aipd', "Analyses d'impact", "/{$team->slug}/analyses-impact");
            }

                        // Le rapport annuel à l'APDP (cahier §3.10) : offres Avancé et Pro
            if (RapportsAnnuels::moduleActif($team)) {
                $liens[] = self::lien('rapport', 'Rapport annuel', "/{$team->slug}/rapports-annuels");
            }

                        // Les contrôles et injonctions de l'APDP (cahier §3.12) : offres Avancé et Pro
            if (ProceduresApdp::moduleActif($team)) {
                $liens[] = self::lien('controles', 'Contrôles APDP', "/{$team->slug}/controles-apdp");
            }


                        // La formation à la protection des données (cahier §3.12) : offres Avancé et Pro
            if (Sensibilisations::moduleActif($team)) {
                $liens[] = self::lien('sensibilisation', 'Formation protection données', "/{$team->slug}/formation-protection-donnees");
            }
        }

        // Le responsable du traitement : le registre filtré sur les fiches à valider
        if ($peut(PermissionConformite::ValiderDossiers)) {
            $liens[] = self::lien('valider', 'Fiches à valider', "{$registre}?filtre=a_valider");
        }

        // Le référent : le registre filtré sur les fiches qui lui sont confiées
        if ($role === RoleConformite::Referent) {
            $liens[] = self::lien('remplir', 'Mes fiches à remplir', "{$registre}?filtre=mes_fiches");
        }

        // Les formalités APDP (cahier §3.2) : le DPO et le responsable, qui gèrent les dossiers
        if (Formalites::peutGerer($user, $team)) {
            $liens[] = self::lien('formalites', 'Formalités APDP', "/{$team->slug}/formalites");
        }

        if ($user->hasTeamPermission($team, TeamPermission::UpdateTeam)) {
            $liens[] = self::lien('abonnement', 'Abonnement', "/organisations/{$team->slug}/abonnement");
        }

        return $liens;
    }

    /** @return array{cle: string, titre: string, lien: ?string, bientot: bool} */
    private static function lien(string $cle, string $titre, ?string $lien): array
    {
        return ['cle' => $cle, 'titre' => $titre, 'lien' => $lien, 'bientot' => $lien === null];
    }
}