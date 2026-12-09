import { router } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { update as updateMember } from '@/routes/teams/members';
import type { FonctionOption, RoleConformiteOption, RoleOption, Team, TeamMember } from '@/types';

type Commun = {
    team: Team;
    availableRoles: RoleOption[];
    rolesConformite: RoleConformiteOption[];
    fonctions: FonctionOption[];
    estOrganisation: boolean;
};

type Props = Commun & {
    member: TeamMember | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

// Les fonctions à risque pour un DPO (même liste que FonctionMembre::estARisquePourUnDpo)
const FONCTIONS_A_RISQUE = ['direction_generale', 'informatique', 'ressources_humaines'];

const classeSelect =
    'h-11 w-full rounded-xl border border-[#BAE6FD] bg-white px-3 text-[15px] text-[#0C2A43] focus:outline-none focus:ring-2 focus:ring-[#0369A1]';

export default function EditMemberModal({ member, open, onOpenChange, ...commun }: Props) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                {member ? <Formulaire key={member.id} member={member} onFermer={() => onOpenChange(false)} {...commun} /> : null}
            </DialogContent>
        </Dialog>
    );
}

/** Le formulaire (composant séparé : il repart des valeurs du membre à chaque ouverture). */
function Formulaire({
    team,
    member,
    availableRoles,
    rolesConformite,
    fonctions,
    estOrganisation,
    onFermer,
}: Commun & { member: TeamMember; onFermer: () => void }) {
    const estTitulaire = member.role === 'owner';
    const [role, setRole] = useState<string>(member.role);
    const [roleConformite, setRoleConformite] = useState<string>(member.role_conformite ?? '');
    const [fonction, setFonction] = useState<string>(member.fonction ?? '');
    const [erreur, setErreur] = useState<string | null>(null);
    const [envoi, setEnvoi] = useState(false);

    const cumulARisque = roleConformite === 'dpo' && FONCTIONS_A_RISQUE.includes(fonction);

    function enregistrer() {
        // On n'envoie que ce qui a changé
        const data: Record<string, string> = {};

        if (!estTitulaire && role !== member.role) data.role = role;
        if (estOrganisation && roleConformite && roleConformite !== (member.role_conformite ?? '')) {
            data.role_conformite = roleConformite;
        }
        if (estOrganisation && fonction && fonction !== (member.fonction ?? '')) data.fonction = fonction;

        if (Object.keys(data).length === 0) {
            onFermer();
            return;
        }

        router.visit(updateMember([team.slug, member.id]), {
            data,
            preserveScroll: true,
            onStart: () => setEnvoi(true),
            onFinish: () => setEnvoi(false),
            onSuccess: () => onFermer(),
            onError: (errors) => setErreur(Object.values(errors)[0] ?? "La modification n'a pas pu être enregistrée."),
        });
    }

    return (
        <>
            <DialogHeader>
                <DialogTitle>Modifier {member.name}</DialogTitle>
                <DialogDescription>{member.email}</DialogDescription>
            </DialogHeader>

            <div className="flex flex-col gap-4 py-2">
                {!estTitulaire ? (
                    <div className="grid gap-1.5">
                        <Label htmlFor="acces">Accès au compte</Label>
                        <select id="acces" className={classeSelect} value={role} onChange={(e) => setRole(e.target.value)} data-test="member-edit-role">
                            {availableRoles.map((o) => (
                                <option key={o.value} value={o.value}>
                                    {o.label}
                                </option>
                            ))}
                        </select>
                    </div>
                ) : (
                    <p className="rounded-xl bg-[#F0F9FF] px-3 py-2 text-sm text-[#0C4A6E]">
                        Titulaire du compte : son accès ne peut pas être changé.
                    </p>
                )}

                {estOrganisation ? (
                    <>
                        <div className="grid gap-1.5">
                            <Label htmlFor="role-conformite">Rôle de conformité</Label>
                            <select
                                id="role-conformite"
                                className={classeSelect}
                                value={roleConformite}
                                onChange={(e) => setRoleConformite(e.target.value)}
                                data-test="member-edit-conformite"
                            >
                                <option value="" disabled>
                                    Choisir…
                                </option>
                                {rolesConformite.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="fonction">Fonction</Label>
                            <select
                                id="fonction"
                                className={classeSelect}
                                value={fonction}
                                onChange={(e) => setFonction(e.target.value)}
                                data-test="member-edit-fonction"
                            >
                                <option value="" disabled>
                                    Choisir…
                                </option>
                                {fonctions.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        {cumulARisque ? (
                            <div className="flex items-start gap-2 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-3 text-sm text-[#78350F]">
                                <AlertTriangle className="mt-0.5 h-4 w-4 flex-none" />
                                <span>Cumul à risque : un DPO dans cette fonction peut se trouver en conflit d'intérêts (art. 431).</span>
                            </div>
                        ) : null}
                    </>
                ) : null}

                {erreur ? (
                    <div className="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 text-sm text-[#991B1B]" data-test="member-edit-erreur">
                        {erreur}
                    </div>
                ) : null}
            </div>

            <DialogFooter className="gap-2">
                <Button variant="outline" onClick={onFermer}>
                    Annuler
                </Button>
                <Button onClick={enregistrer} disabled={envoi} data-test="member-edit-save">
                    {envoi ? 'Enregistrement…' : 'Enregistrer'}
                </Button>
            </DialogFooter>
        </>
    );
}