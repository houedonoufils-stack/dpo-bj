<?php

namespace App\Enums;

/**
 * Rôle de conformité d'un membre dans une organisation (cahier des charges, section 2.3).
 *
 * Un membre a UN seul rôle de conformité par organisation : la même personne ne peut donc
 * jamais être à la fois responsable du traitement et DPO du même organisme (art. 431).
 * L'administration du compte (abonnement, utilisateurs) est donnée à part, par TeamRole.
 */
enum RoleConformite: string
{
    case Responsable = 'responsable';
    case Dpo = 'dpo';
    case Referent = 'referent';
    case Lecteur = 'lecteur';

    public function label(): string
    {
        return match ($this) {
            self::Responsable => 'Responsable du traitement',
            self::Dpo => 'DPO',
            self::Referent => 'Référent métier',
            self::Lecteur => 'Lecteur / auditeur',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Responsable => 'Valide les fiches et signe les dossiers APDP',
            self::Dpo => 'Accès complet : registre, demandes, AIPD, violations, rapport annuel',
            self::Referent => 'Renseigne les fiches et tâches qui lui sont attribuées',
            self::Lecteur => 'Consultation seule',
        };
    }

    /**
     * @return array<PermissionConformite>
     */
        public function permissions(): array
    {
        return match ($this) {
            self::Responsable => [
                PermissionConformite::Consulter,
                PermissionConformite::RenseignerFiches,
                PermissionConformite::ValiderDossiers,
                PermissionConformite::PresenterOrganisation,
            ],
            self::Dpo => [
                PermissionConformite::Consulter,
                PermissionConformite::RenseignerFiches,
                PermissionConformite::GererConformite,
                PermissionConformite::PresenterOrganisation,
            ],
            self::Referent => [
                PermissionConformite::Consulter,
                PermissionConformite::RenseignerFiches,
            ],
            self::Lecteur => [
                PermissionConformite::Consulter,
            ],
        };
    }

    public function aPermission(PermissionConformite $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /**
     * Liste pour les formulaires.
     *
     * @return array<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $role) => [
            'value' => $role->value,
            'label' => $role->label(),
            'description' => $role->description(),
        ], self::cases());
    }
}
