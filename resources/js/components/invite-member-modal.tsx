import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as storeInvitation } from '@/routes/teams/invitations';
import type { RoleConformite, RoleConformiteOption, RoleOption, Team } from '@/types';

type Props = {
    team: Team;
    availableRoles: RoleOption[];
    rolesConformite: RoleConformiteOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export default function InviteMemberModal({ team, availableRoles, rolesConformite, open, onOpenChange }: Props) {
    const [inviteRole, setInviteRole] = useState<RoleOption['value']>('member');
    const [roleConformite, setRoleConformite] = useState<RoleConformite>('lecteur');
    const estOrganisation = !team.isPersonal;

    const handleOpenChange = (nextOpen: boolean) => {
        onOpenChange(nextOpen);

        if (!nextOpen) {
            setInviteRole('member');
            setRoleConformite('lecteur');
        }
    };

    const description = rolesConformite.find((r) => r.value === roleConformite)?.description;

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent>
                <Form
                    key={String(open)}
                    {...storeInvitation.form(team.slug)}
                    className="space-y-6"
                    onSuccess={() => onOpenChange(false)}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>Inviter un membre</DialogTitle>
                                <DialogDescription>
                                    La personne reçoit un e-mail pour rejoindre {team.name}.
                                </DialogDescription>
                            </DialogHeader>

                            <div className="grid gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Adresse e-mail</Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        data-test="invite-email"
                                        placeholder="collegue@organisation.bj"
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="role">Accès au compte</Label>
                                    <Select
                                        name="role"
                                        data-test="invite-role"
                                        value={inviteRole}
                                        onValueChange={(value) => setInviteRole(value as RoleOption['value'])}
                                    >
                                        <SelectTrigger id="role" className="w-full">
                                            <SelectValue placeholder="Choisir un accès" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {availableRoles.map((role) => (
                                                <SelectItem key={role.value} value={role.value}>
                                                    {role.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.role} />
                                </div>

                                {estOrganisation ? (
                                    <div className="grid gap-2">
                                        <Label htmlFor="role_conformite">Rôle de conformité</Label>
                                        <Select
                                            name="role_conformite"
                                            data-test="invite-role-conformite"
                                            value={roleConformite}
                                            onValueChange={(value) => setRoleConformite(value as RoleConformite)}
                                        >
                                            <SelectTrigger id="role_conformite" className="w-full">
                                                <SelectValue placeholder="Choisir un rôle" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {rolesConformite.map((role) => (
                                                    <SelectItem key={role.value} value={role.value}>
                                                        {role.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {description ? <p className="text-sm text-muted-foreground">{description}</p> : null}
                                        <InputError message={errors.role_conformite} />
                                    </div>
                                ) : null}
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary">Annuler</Button>
                                </DialogClose>

                                <Button type="submit" data-test="invite-submit" disabled={processing}>
                                    Envoyer l'invitation
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
