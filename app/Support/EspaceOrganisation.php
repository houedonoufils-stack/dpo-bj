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

        $peut = fn (PermissionConformite $permission) => $user->aPermissionConformite($team, $permission);
        $role = $user->roleConformite($team);

        $liens = [
            self::lien('organisation', 'Mon organisation', "/organisations/{$team->slug}"),
        ];

        if ($peut(PermissionConformite::PresenterOrganisation)) {
            $liens[] = self::lien('fiche', "Fiche de l'organisation", "/{$team->slug}/demarrage");
        }

        if ($peut(PermissionConformite::Consulter)) {
            $liens[] = self::lien('registre', 'Registre des traitements', null);
        }

        if ($peut(PermissionConformite::ValiderDossiers)) {
            $liens[] = self::lien('valider', 'Fiches à valider', null);
        }

        if ($role === RoleConformite::Referent) {
            $liens[] = self::lien('remplir', 'Mes fiches à remplir', null);
        }

        if ($peut(PermissionConformite::GererConformite)) {
            $liens[] = self::lien('formalites', 'Formalités APDP', null);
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