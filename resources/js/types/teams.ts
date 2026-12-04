export type TeamRole = 'owner' | 'admin' | 'member';

/** Rôle de conformité dans une organisation (cahier des charges, section 2.3). */
export type RoleConformite = 'responsable' | 'dpo' | 'referent' | 'lecteur';

export type Team = {
    id: number;
    name: string;
    slug: string;
    isPersonal: boolean;
    role?: TeamRole;
    roleLabel?: string;
    isCurrent?: boolean;
    essaiJusquAu?: string | null;
    enEssai?: boolean;
    onboardingTermine?: boolean;
    peutPresenter?: boolean;
    utilisateurs?: { comptes: number; max: number } | null;
};

export type TeamMember = {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    role: TeamRole;
    role_label: string;
    role_conformite: RoleConformite | null;
    role_conformite_label: string | null;
    fonction: string | null;
    fonction_label: string | null;
    alerte: string | null;
};

export type TeamInvitation = {
    code: string;
    email: string;
    role: TeamRole;
    role_label: string;
    role_conformite_label: string | null;
    created_at: string;
};

export type RoleConformiteOption = {
    value: RoleConformite;
    label: string;
    description: string;
};

export type FonctionOption = {
    value: string;
    label: string;
};

export type TeamInvitationContext = {
    code: string;
    teamName: string;
    email: string;
};

export type DashboardInvitation = {
    code: string;
    inviterName: string;
    team: {
        name: string;
        slug: string;
    };
};

export type TeamPermissions = {
    canUpdateTeam: boolean;
    canDeleteTeam: boolean;
    canAddMember: boolean;
    canUpdateMember: boolean;
    canRemoveMember: boolean;
    canCreateInvitation: boolean;
    canCancelInvitation: boolean;
};

export type RoleOption = {
    value: TeamRole;
    label: string;
};
