import { Form, Head, Link } from '@inertiajs/react';
import { AlertTriangle, Mail, Pencil, Trash2, UserPlus } from 'lucide-react';
import { useState } from 'react';
import CancelInvitationModal from '@/components/cancel-invitation-modal';
import DeleteTeamModal from '@/components/delete-team-modal';
import EditMemberModal from '@/components/edit-member-modal';
import InputError from '@/components/input-error';
import InviteMemberModal from '@/components/invite-member-modal';
import RemoveMemberModal from '@/components/remove-member-modal';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/hooks/use-initials';
import { edit, index, update } from '@/routes/teams';
import type {
    FonctionOption,
    RoleConformiteOption,
    RoleOption,
    Team,
    TeamInvitation,
    TeamMember,
    TeamPermissions,
} from '@/types';

type Abonnement = {
    actif: { nom: string; finLe: string } | null;
    enAttente: { nom: string; prixTtc: string } | null;
} | null;

type Props = {
    team: Team;
    members: TeamMember[];
    invitations: TeamInvitation[];
    permissions: TeamPermissions;
    availableRoles: RoleOption[];
    rolesConformite: RoleConformiteOption[];
    fonctions: FonctionOption[];
    abonnement: Abonnement;
};

const carte = 'rounded-[18px] border border-[#BAE6FD] bg-white p-5 md:p-6';
const enTete = 'bg-[#F0F9FF] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-[#3B5470]';
const cellule = 'border-t border-[#E0F2FE] px-4 py-3 align-middle';

export default function TeamEdit({
    team,
    members,
    invitations,
    permissions,
    availableRoles,
    rolesConformite,
    fonctions,
    abonnement,
}: Props) {
    const getInitials = useInitials();
    const estOrganisation = !team.isPersonal;

    const [inviteDialogOpen, setInviteDialogOpen] = useState(false);
    const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
    const [memberToEdit, setMemberToEdit] = useState<TeamMember | null>(null);
    const [editDialogOpen, setEditDialogOpen] = useState(false);
    const [memberToRemove, setMemberToRemove] = useState<TeamMember | null>(null);
    const [removeMemberDialogOpen, setRemoveMemberDialogOpen] = useState(false);
    const [invitationToCancel, setInvitationToCancel] = useState<TeamInvitation | null>(null);
    const [cancelInvitationDialogOpen, setCancelInvitationDialogOpen] = useState(false);

    const peutModifier = permissions.canUpdateMember;
    const peutRetirer = permissions.canRemoveMember;
    const pourcentage = team.utilisateurs
        ? Math.min(100, Math.round((team.utilisateurs.comptes / Math.max(1, team.utilisateurs.max)) * 100))
        : 0;
    const limiteAtteinte = team.utilisateurs ? team.utilisateurs.comptes >= team.utilisateurs.max : false;

    // Le badge de l'en-tête
    const badge = abonnement?.actif
        ? { texte: `Offre ${abonnement.actif.nom} · jusqu'au ${abonnement.actif.finLe}`, classe: 'bg-[#DCFCE7] text-[#166534]' }
        : abonnement?.enAttente
          ? { texte: `Offre ${abonnement.enAttente.nom} à payer`, classe: 'bg-[#FEF3C7] text-[#92400E]' }
          : team.enEssai && team.essaiJusquAu
            ? { texte: `Essai gratuit · jusqu'au ${team.essaiJusquAu}`, classe: 'bg-[#E0F2FE] text-[#075985]' }
            : null;

    return (
        <>
            <Head title={team.name} />

            <div className="flex w-full max-w-5xl flex-col gap-6 p-4 text-[#0C2A43] md:p-8">
                {/* En-tête */}
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <div className="font-mono text-sm font-medium text-[#0284C7]">
                            {estOrganisation ? 'Mon organisation' : 'Mon espace personnel'}
                        </div>
                        <h1 className="mt-1 text-3xl font-extrabold tracking-tight">{team.name}</h1>
                    </div>
                    {estOrganisation && badge ? (
                        <span className={`rounded-full px-4 py-2 text-sm font-bold ${badge.classe}`} data-test="badge-abonnement">
                            {badge.texte}
                        </span>
                    ) : null}
                </div>

                {estOrganisation && team.peutPresenter && team.onboardingTermine === false ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-sm text-[#78350F]">
                        <p>Présentez votre organisation en 5 questions : Sitael en déduit vos formalités APDP.</p>
                        <Button asChild size="sm" data-test="onboarding-lien">
                            <Link href={`/${team.slug}/demarrage`}>Présenter l'organisation</Link>
                        </Button>
                    </div>
                ) : null}

                {/* Abonnement + Informations */}
                <div className="grid gap-5 md:grid-cols-2">
                    {estOrganisation && abonnement ? (
                        <section className={`${carte} flex flex-col gap-3`} data-test="carte-abonnement">
                            {abonnement.actif ? (
                                <>
                                    <span className="font-mono text-xs font-bold text-[#166534]">ABONNEMENT ACTIF</span>
                                    <div className="text-xl font-extrabold">Offre {abonnement.actif.nom}</div>
                                    <p className="text-sm text-[#3B5470]">
                                        Valable jusqu'au <b className="text-[#0C2A43]">{abonnement.actif.finLe}</b>.
                                    </p>
                                </>
                            ) : abonnement.enAttente ? (
                                <>
                                    <span className="font-mono text-xs font-bold text-[#92400E]">OFFRE À PAYER</span>
                                    <div className="text-xl font-extrabold">Offre {abonnement.enAttente.nom}</div>
                                    <p className="text-sm text-[#3B5470]">
                                        Il reste à payer <b className="text-[#0C2A43]">{abonnement.enAttente.prixTtc}</b>.
                                    </p>
                                </>
                            ) : team.enEssai && team.essaiJusquAu ? (
                                <>
                                    <span className="font-mono text-xs font-bold text-[#0369A1]">ESSAI GRATUIT</span>
                                    <p className="text-sm text-[#3B5470]">
                                        Votre organisation est en essai jusqu'au <b className="text-[#0C2A43]">{team.essaiJusquAu}</b>.
                                        Vous pourrez ensuite choisir une offre.
                                    </p>
                                </>
                            ) : (
                                <>
                                    <span className="font-mono text-xs font-bold text-[#991B1B]">AUCUNE OFFRE ACTIVE</span>
                                    <p className="text-sm text-[#3B5470]">Choisissez et payez une offre pour travailler dans Sitael.</p>
                                </>
                            )}

                            {permissions.canUpdateTeam ? (
                                <div className="mt-1 flex flex-wrap gap-2">
                                    <Button asChild size="sm" data-test="choisir-offre-lien">
                                        <Link href={`/organisations/${team.slug}/abonnement`}>
                                            {abonnement.actif ? "Gérer l'abonnement" : abonnement.enAttente ? 'Payer maintenant' : 'Choisir une offre'}
                                        </Link>
                                    </Button>
                                    {abonnement.actif ? (
                                        <Button asChild size="sm" variant="outline">
                                            <Link href={`/organisations/${team.slug}/abonnement`}>Historique des paiements</Link>
                                        </Button>
                                    ) : null}
                                </div>
                            ) : null}
                        </section>
                    ) : null}

                    <section className={`${carte} flex flex-col gap-3`}>
                        <div className="text-lg font-extrabold">Informations</div>
                        {permissions.canUpdateTeam ? (
                            <Form {...update.form(team.slug)} className="flex flex-col gap-3">
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="name">Nom de l'organisation</Label>
                                            <Input id="name" name="name" data-test="team-name-input" defaultValue={team.name} required />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div>
                                            <Button type="submit" data-test="team-save-button" disabled={processing}>
                                                Enregistrer
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <p className="text-sm text-[#3B5470]">{team.name}</p>
                        )}
                    </section>
                </div>

                {/* Membres */}
                <section className={`${carte} flex flex-col gap-4`}>
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div className="text-lg font-extrabold">Membres</div>
                            {estOrganisation ? (
                                <p className="mt-1 max-w-xl text-sm text-[#3B5470]">
                                    Chaque membre a un accès au compte et un seul rôle de conformité. Un même membre ne peut pas
                                    être à la fois responsable du traitement et DPO.
                                </p>
                            ) : null}
                        </div>
                        {permissions.canCreateInvitation ? (
                            <Button data-test="invite-member-button" onClick={() => setInviteDialogOpen(true)}>
                                <UserPlus /> Inviter un membre
                            </Button>
                        ) : null}
                    </div>

                    {team.utilisateurs ? (
                        <div
                            data-test="compteur-utilisateurs"
                            className={
                                'flex flex-wrap items-center gap-3 rounded-xl px-4 py-3 text-sm ' +
                                (limiteAtteinte ? 'bg-[#FFF7ED] text-[#7C2D12]' : 'bg-[#F0F9FF] text-[#0C4A6E]')
                            }
                        >
                            <span>
                                <b className="font-mono">
                                    {team.utilisateurs.comptes} / {team.utilisateurs.max}
                                </b>{' '}
                                utilisateurs <span className="text-xs opacity-80">(invitations comprises, le DPO n'est pas compté)</span>
                            </span>
                            <div className="h-2 min-w-[160px] flex-1 overflow-hidden rounded-full bg-[#E0F2FE]">
                                <div
                                    className={'h-2 ' + (limiteAtteinte ? 'bg-[#EA580C]' : 'bg-[#0369A1]')}
                                    style={{ width: `${pourcentage}%` }}
                                />
                            </div>
                            {limiteAtteinte && permissions.canUpdateTeam ? (
                                <Link href={`/organisations/${team.slug}/abonnement`} className="text-xs font-bold underline">
                                    Ajouter des utilisateurs : changer d'offre
                                </Link>
                            ) : null}
                        </div>
                    ) : null}

                    <div className="overflow-x-auto rounded-2xl border border-[#E0F2FE]">
                        <table className="w-full text-sm">
                            <thead>
                                <tr>
                                    <th scope="col" className={enTete}>Membre</th>
                                    <th scope="col" className={enTete}>Accès au compte</th>
                                    {estOrganisation ? (
                                        <>
                                            <th scope="col" className={enTete}>Rôle de conformité</th>
                                            <th scope="col" className={enTete}>Fonction</th>
                                        </>
                                    ) : null}
                                    {peutModifier || peutRetirer ? (
                                        <th scope="col" className={`${enTete} text-right`}>Actions</th>
                                    ) : null}
                                </tr>
                            </thead>
                            <tbody>
                                {members.map((member) => {
                                    const estTitulaire = member.role === 'owner';

                                    return (
                                        <tr key={member.id} data-test="member-row">
                                            <th scope="row" className={`${cellule} text-left font-normal`}>
                                                <div className="flex items-center gap-3">
                                                    <Avatar className="h-9 w-9">
                                                        {member.avatar ? <AvatarImage src={member.avatar} alt={member.name} /> : null}
                                                        <AvatarFallback>{getInitials(member.name)}</AvatarFallback>
                                                    </Avatar>
                                                    <div className="min-w-0">
                                                        <div className="font-semibold">{member.name}</div>
                                                        <div className="truncate text-xs text-[#3B5470]">{member.email}</div>
                                                        {member.alerte ? (
                                                            <div className="mt-1 flex items-start gap-1 text-xs text-[#9A3412]" title={member.alerte}>
                                                                <AlertTriangle className="mt-0.5 h-3.5 w-3.5 flex-none" />
                                                                <span>Cumul à risque</span>
                                                            </div>
                                                        ) : null}
                                                    </div>
                                                </div>
                                            </th>
                                            <td className={cellule}>
                                                {estTitulaire ? (
                                                    <span className="rounded-full bg-[#EDE9FE] px-2.5 py-1 text-xs font-bold text-[#5B21B6]">Titulaire</span>
                                                ) : (
                                                    member.role_label
                                                )}
                                            </td>
                                            {estOrganisation ? (
                                                <>
                                                    <td className={cellule}>
                                                        {member.role_conformite_label ?? <span className="text-[#3B5470]">—</span>}
                                                    </td>
                                                    <td className={cellule}>
                                                        {member.fonction_label ?? <span className="text-[#3B5470]">—</span>}
                                                    </td>
                                                </>
                                            ) : null}
                                            {peutModifier || peutRetirer ? (
                                                <td className={`${cellule} text-right`}>
                                                    <div className="inline-flex gap-2">
                                                        {peutModifier ? (
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                data-test="member-edit-button"
                                                                aria-label={`Modifier ${member.name}`}
                                                                onClick={() => {
                                                                    setMemberToEdit(member);
                                                                    setEditDialogOpen(true);
                                                                }}
                                                            >
                                                                <Pencil className="h-4 w-4" /> Modifier
                                                            </Button>
                                                        ) : null}
                                                        {peutRetirer && !estTitulaire ? (
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                className="border-[#FECACA] text-[#B91C1C] hover:bg-[#FEF2F2]"
                                                                data-test="member-remove-button"
                                                                aria-label={`Retirer ${member.name}`}
                                                                onClick={() => {
                                                                    setMemberToRemove(member);
                                                                    setRemoveMemberDialogOpen(true);
                                                                }}
                                                            >
                                                                <Trash2 className="h-4 w-4" /> Retirer
                                                            </Button>
                                                        ) : null}
                                                    </div>
                                                </td>
                                            ) : null}
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </section>

                {/* Invitations en attente */}
                {invitations.length > 0 ? (
                    <section className={`${carte} flex flex-col gap-4`}>
                        <div className="text-lg font-extrabold">Invitations en attente</div>
                        <div className="overflow-x-auto rounded-2xl border border-[#E0F2FE]">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr>
                                        <th scope="col" className={enTete}>Adresse e-mail</th>
                                        <th scope="col" className={enTete}>Accès et rôle prévus</th>
                                        <th scope="col" className={enTete}>Envoyée le</th>
                                        {permissions.canCancelInvitation ? (
                                            <th scope="col" className={`${enTete} text-right`}>Action</th>
                                        ) : null}
                                    </tr>
                                </thead>
                                <tbody>
                                    {invitations.map((invitation) => (
                                        <tr key={invitation.code} data-test="invitation-row">
                                            <th scope="row" className={`${cellule} text-left font-semibold`}>
                                                <span className="inline-flex items-center gap-2">
                                                    <Mail className="h-4 w-4 text-[#3B5470]" /> {invitation.email}
                                                </span>
                                            </th>
                                            <td className={cellule}>
                                                {invitation.role_label}
                                                {invitation.role_conformite_label ? ` · ${invitation.role_conformite_label}` : ''}
                                            </td>
                                            <td className={cellule}>{new Date(invitation.created_at).toLocaleDateString('fr-FR')}</td>
                                            {permissions.canCancelInvitation ? (
                                                <td className={`${cellule} text-right`}>
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        data-test="invitation-cancel-button"
                                                        aria-label={`Annuler l'invitation de ${invitation.email}`}
                                                        onClick={() => {
                                                            setInvitationToCancel(invitation);
                                                            setCancelInvitationDialogOpen(true);
                                                        }}
                                                    >
                                                        Annuler
                                                    </Button>
                                                </td>
                                            ) : null}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ) : null}

                {/* Zone sensible */}
                {permissions.canDeleteTeam && estOrganisation ? (
                    <section className="flex flex-wrap items-center justify-between gap-4 rounded-[18px] border border-[#FECACA] bg-[#FEF2F2] p-5 md:p-6">
                        <div>
                            <div className="font-extrabold text-[#991B1B]">Zone sensible</div>
                            <p className="mt-1 max-w-xl text-sm text-[#7F1D1D]">
                                Supprimer l'organisation efface son registre, ses dossiers et ses membres. Cette action est définitive.
                            </p>
                        </div>
                        <Button variant="destructive" data-test="delete-team-button" onClick={() => setDeleteDialogOpen(true)}>
                            Supprimer l'organisation
                        </Button>
                    </section>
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

            {peutModifier ? (
                <EditMemberModal
                    team={team}
                    member={memberToEdit}
                    open={editDialogOpen}
                    onOpenChange={setEditDialogOpen}
                    availableRoles={availableRoles}
                    rolesConformite={rolesConformite}
                    fonctions={fonctions}
                    estOrganisation={estOrganisation}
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
        { title: 'Organisations', href: index() },
        { title: props.team.name, href: edit(props.team.slug) },
    ],
});