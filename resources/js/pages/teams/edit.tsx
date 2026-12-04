import { Form, Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, ChevronDown, Mail, UserPlus, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import CancelInvitationModal from '@/components/cancel-invitation-modal';
import DeleteTeamModal from '@/components/delete-team-modal';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import InviteMemberModal from '@/components/invite-member-modal';
import RemoveMemberModal from '@/components/remove-member-modal';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useInitials } from '@/hooks/use-initials';
import { edit, index, update } from '@/routes/teams';
import { update as updateMember } from '@/routes/teams/members';
import type {
    FonctionOption,
    RoleConformiteOption,
    RoleOption,
    Team,
    TeamInvitation,
    TeamMember,
    TeamPermissions,
} from '@/types';

type Props = {
    team: Team;
    members: TeamMember[];
    invitations: TeamInvitation[];
    permissions: TeamPermissions;
    availableRoles: RoleOption[];
    rolesConformite: RoleConformiteOption[];
    fonctions: FonctionOption[];
};

/** Petit menu déroulant réutilisé pour l'accès, le rôle de conformité et la fonction. */
function Choix({
    libelle,
    options,
    onChoisir,
    dataTest,
}: {
    libelle: string;
    options: { value: string; label: string }[];
    onChoisir: (value: string) => void;
    dataTest: string;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" size="sm" data-test={dataTest}>
                    {libelle}
                    <ChevronDown className="ml-2 h-4 w-4 opacity-50" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent>
                {options.map((option) => (
                    <DropdownMenuItem
                        key={option.value}
                        data-test={`${dataTest}-option`}
                        onSelect={() => onChoisir(option.value)}
                    >
                        {option.label}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

export default function TeamEdit({
    team,
    members,
    invitations,
    permissions,
    availableRoles,
    rolesConformite,
    fonctions,
}: Props) {
    const getInitials = useInitials();
    const estOrganisation = !team.isPersonal;

    const [inviteDialogOpen, setInviteDialogOpen] = useState(false);
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
    const [removeMemberDialogOpen, setRemoveMemberDialogOpen] = useState(false);
    const [memberToRemove, setMemberToRemove] = useState<TeamMember | null>(null);
    const [cancelInvitationDialogOpen, setCancelInvitationDialogOpen] = useState(false);
    const [invitationToCancel, setInvitationToCancel] = useState<TeamInvitation | null>(null);

    const pageTitle = useMemo(() => team.name, [team.name]);

    const modifierMembre = (member: TeamMember, data: Record<string, string>) => {
        router.visit(updateMember([team.slug, member.id]), {
            data,
            preserveScroll: true,
        });
    };

    const confirmRemoveMember = (member: TeamMember) => {
        setMemberToRemove(member);
        setRemoveMemberDialogOpen(true);
    };

    const confirmCancelInvitation = (invitation: TeamInvitation) => {
        setInvitationToCancel(invitation);
        setCancelInvitationDialogOpen(true);
    };

    return (
        <>
            <Head title={pageTitle} />

            <div className="flex w-full max-w-4xl flex-col space-y-10 p-4 text-[#0C2A43] md:p-8">
                {/* En-tête de la page, dans le style du tableau de bord */}
                <div>
                    <div className="font-mono text-sm font-medium text-[#0284C7]">
                        {estOrganisation ? 'Mon organisation' : 'Mon espace personnel'}
                    </div>
                    <h1 className="mt-1 text-3xl font-extrabold tracking-tight">{pageTitle}</h1>
                </div>
                                {estOrganisation && team.enEssai && team.essaiJusquAu ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#BAE6FD] bg-[#F0F9FF] p-4 text-sm text-[#0C4A6E]">
                        <div>
                            <span className="font-mono text-xs font-semibold text-[#0369A1]">ESSAI GRATUIT</span>
                            <p className="mt-1">
                                Votre organisation est en essai jusqu'au <b>{team.essaiJusquAu}</b>. Vous pourrez ensuite
                                choisir une offre.
                            </p>
                        </div>
                        {permissions.canUpdateTeam ? (
                            <Button asChild size="sm" data-test="choisir-offre-lien">
                                <Link href={`/organisations/${team.slug}/abonnement`}>Choisir une offre</Link>
                            </Button>
                        ) : null}
                    </div>
                ) : null}

                {estOrganisation && team.peutPresenter && team.onboardingTermine === false ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-sm text-[#78350F]">
                        <p>
                            Présentez votre organisation en 5 questions : Sitael en déduit vos formalités APDP.
                        </p>
                        <Button asChild size="sm" data-test="onboarding-lien">
                            <Link href={`/${team.slug}/demarrage`}>Présenter l'organisation</Link>
                        </Button>
                    </div>
                ) : null}

                <div className="space-y-6">
                    {permissions.canUpdateTeam ? (
                        <>
                           

                            <Form {...update.form(team.slug)} className="space-y-6">
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="name">Nom</Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                data-test="team-name-input"
                                                defaultValue={team.name}
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>

                                        <div className="flex items-center gap-4">
                                            <Button type="submit" data-test="team-save-button" disabled={processing}>
                                                Enregistrer
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </>
                    ) : (
                        <Heading variant="small" title={team.name} />
                    )}
                </div>

                <div className="space-y-6">
                    <div className="flex items-center justify-between gap-4">
                        <Heading
                            variant="small"
                            title="Membres"
                            description={
                                estOrganisation
                                    ? "Chaque membre a un accès au compte et un rôle de conformité. Un même membre ne peut pas être à la fois responsable du traitement et DPO."
                                    : ''
                            }
                        />

                        {permissions.canCreateInvitation ? (
                            <Button data-test="invite-member-button" onClick={() => setInviteDialogOpen(true)}>
                                <UserPlus /> Inviter
                            </Button>
                        ) : null}
                    </div>
                    
                    {team.utilisateurs ? (
                        <div
                            data-test="compteur-utilisateurs"
                            className={
                                'flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-sm ' +
                                (team.utilisateurs.comptes >= team.utilisateurs.max
                                    ? 'border-[#FDBA74] bg-[#FFF7ED] text-[#7C2D12]'
                                    : 'border-[#BAE6FD] bg-[#F0F9FF] text-[#0C4A6E]')
                            }
                        >
                            <span>
                                Utilisateurs :{' '}
                                <b className="font-mono">
                                    {team.utilisateurs.comptes} / {team.utilisateurs.max}
                                </b>{' '}
                                <span className="text-xs opacity-80">(le DPO n'est pas compté)</span>
                            </span>
                            {team.utilisateurs.comptes >= team.utilisateurs.max && permissions.canUpdateTeam ? (
                                <Link
                                    href={`/organisations/${team.slug}/abonnement`}
                                    className="text-xs font-bold underline"
                                >
                                    Ajouter des utilisateurs : changer d'offre
                                </Link>
                            ) : null}
                        </div>
                    ) : null}

                    <div className="space-y-3">
                        {members.map((member) => (
                            <div key={member.id} data-test="member-row" className="rounded-xl border bg-card p-4">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div className="flex items-center gap-4">
                                        <Avatar className="h-10 w-10">
                                            {member.avatar ? <AvatarImage src={member.avatar} alt={member.name} /> : null}
                                            <AvatarFallback>{getInitials(member.name)}</AvatarFallback>
                                        </Avatar>
                                        <div>
                                            <div className="font-medium">{member.name}</div>
                                            <div className="text-sm text-muted-foreground">{member.email}</div>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {/* Accès au compte */}
                                        {member.role !== 'owner' && permissions.canUpdateMember ? (
                                            <Choix
                                                libelle={member.role_label}
                                                options={availableRoles}
                                                dataTest="member-role-trigger"
                                                onChoisir={(value) => modifierMembre(member, { role: value })}
                                            />
                                        ) : (
                                            <Badge variant="secondary">{member.role_label}</Badge>
                                        )}

                                        {/* Rôle de conformité et fonction (organisations seulement) */}
                                        {estOrganisation ? (
                                            permissions.canUpdateMember ? (
                                                <>
                                                    <Choix
                                                        libelle={member.role_conformite_label ?? 'Rôle de conformité'}
                                                        options={rolesConformite}
                                                        dataTest="member-conformite-trigger"
                                                        onChoisir={(value) => modifierMembre(member, { role_conformite: value })}
                                                    />
                                                    <Choix
                                                        libelle={member.fonction_label ?? 'Fonction'}
                                                        options={fonctions}
                                                        dataTest="member-fonction-trigger"
                                                        onChoisir={(value) => modifierMembre(member, { fonction: value })}
                                                    />
                                                </>
                                            ) : (
                                                <>
                                                    {member.role_conformite_label ? (
                                                        <Badge variant="outline">{member.role_conformite_label}</Badge>
                                                    ) : null}
                                                    {member.fonction_label ? (
                                                        <Badge variant="outline">{member.fonction_label}</Badge>
                                                    ) : null}
                                                </>
                                            )
                                        ) : null}

                                        {member.role !== 'owner' && permissions.canRemoveMember ? (
                                            <TooltipProvider>
                                                <Tooltip>
                                                    <TooltipTrigger asChild>
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            data-test="member-remove-button"
                                                            aria-label={`Retirer ${member.name}`}
                                                            onClick={() => confirmRemoveMember(member)}
                                                        >
                                                            <X className="h-4 w-4" />
                                                        </Button>
                                                    </TooltipTrigger>
                                                    <TooltipContent>
                                                        <p>Retirer ce membre</p>
                                                    </TooltipContent>
                                                </Tooltip>
                                            </TooltipProvider>
                                        ) : null}
                                    </div>
                                </div>

                                {member.alerte ? (
                                    <div className="mt-3 flex items-start gap-2 rounded-lg border border-[#FED7AA] bg-[#FFF7ED] p-3 text-sm text-[#9A3412]">
                                        <AlertTriangle className="mt-0.5 h-4 w-4 flex-none" />
                                        <span>{member.alerte}</span>
                                    </div>
                                ) : null}
                            </div>
                        ))}
                    </div>
                </div>

                {invitations.length > 0 ? (
                    <div className="space-y-6">
                        <Heading
                            variant="small"
                            title="Invitations en attente"
                            description="Invitations envoyées et pas encore acceptées"
                        />

                        <div className="space-y-3">
                            {invitations.map((invitation) => (
                                <div
                                    key={invitation.code}
                                    data-test="invitation-row"
                                    className="flex items-center justify-between rounded-xl border bg-card p-4"
                                >
                                    <div className="flex items-center gap-4">
                                        <div className="flex h-10 w-10 items-center justify-center rounded-full bg-muted">
                                            <Mail className="h-5 w-5 text-muted-foreground" />
                                        </div>
                                        <div>
                                            <div className="font-medium">{invitation.email}</div>
                                            <div className="text-sm text-muted-foreground">
                                                {invitation.role_label}
                                                {invitation.role_conformite_label ? ` · ${invitation.role_conformite_label}` : ''}
                                            </div>
                                        </div>
                                    </div>

                                    {permissions.canCancelInvitation ? (
                                        <TooltipProvider>
                                            <Tooltip>
                                                <TooltipTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        data-test="invitation-cancel-button"
                                                        aria-label={`Annuler l'invitation de ${invitation.email}`}
                                                        onClick={() => confirmCancelInvitation(invitation)}
                                                    >
                                                        <X className="h-4 w-4" />
                                                    </Button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    <p>Annuler l'invitation</p>
                                                </TooltipContent>
                                            </Tooltip>
                                        </TooltipProvider>
                                    ) : null}
                                </div>
                            ))}
                        </div>
                    </div>
                ) : null}

                {permissions.canDeleteTeam && estOrganisation ? (
                    <div className="space-y-6">
                        <Heading
                            variant="small"
                            title="Supprimer l'organisation"
                            description="Suppression définitive de l'organisation et de ses données"
                        />
                        <div className="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4">
                            <div className="relative space-y-0.5 text-red-600">
                                <p className="font-medium">Attention</p>
                                <p className="text-sm">Cette action est irréversible.</p>
                            </div>
                            <Button
                                variant="destructive"
                                data-test="delete-team-button"
                                onClick={() => setDeleteDialogOpen(true)}
                            >
                                Supprimer l'organisation
                            </Button>
                        </div>
                    </div>
                ) : null}
            </div>

            {permissions.canCreateInvitation ? (
                <InviteMemberModal
                    team={team}
                    availableRoles={availableRoles}
                    rolesConformite={rolesConformite}
                    open={inviteDialogOpen}
                    onOpenChange={setInviteDialogOpen}
                />
            ) : null}

            <RemoveMemberModal
                team={team}
                member={memberToRemove}
                open={removeMemberDialogOpen}
                onOpenChange={setRemoveMemberDialogOpen}
            />

            <CancelInvitationModal
                team={team}
                invitation={invitationToCancel}
                open={cancelInvitationDialogOpen}
                onOpenChange={setCancelInvitationDialogOpen}
            />

            {permissions.canDeleteTeam && estOrganisation ? (
                <DeleteTeamModal team={team} open={deleteDialogOpen} onOpenChange={setDeleteDialogOpen} />
            ) : null}
        </>
    );
}

TeamEdit.layout = (props: { team: { name: string; slug: string } }) => ({
    breadcrumbs: [
        {
            title: 'Organisations',
            href: index(),
        },
        {
            title: props.team.name,
            href: edit(props.team.slug),
        },
    ],
});
