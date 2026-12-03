import { Head, Link, usePage } from '@inertiajs/react';
import { Eye, LogOut, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import CreateTeamModal from '@/components/create-team-modal';

import LeaveTeamModal from '@/components/leave-team-modal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { edit, index } from '@/routes/teams';
import type { Team } from '@/types';

type Props = {
    teams: Team[];
};

export default function TeamsIndex({ teams }: Props) {
    const peutCreer = usePage().props.peutCreerOrganisation;
    const [leaveTeamDialogOpen, setLeaveTeamDialogOpen] = useState(false);
    const [teamLeaving, setTeamLeaving] = useState<Team | null>(null);

    const openLeaveTeamDialog = (team: Team) => {
        setTeamLeaving(team);
        setLeaveTeamDialogOpen(true);
    };

    return (
        <>
            <Head title="Organisations" />

            <div className="flex w-full max-w-4xl flex-col space-y-6 p-4 text-[#0C2A43] md:p-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    {/* En-tête de la page, dans le style du tableau de bord */}
                    <div>
                        <div className="font-mono text-sm font-medium text-[#0284C7]">Toutes mes organisations</div>
                        <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Organisations</h1>
                        <p className="mt-2 text-[#3B5470]">Vos organisations, et votre espace personnel d'apprenant.</p>
                    </div>

                    {peutCreer ? (
                        <CreateTeamModal>
                            <Button data-test="teams-new-team-button">
                                <Plus /> Nouvelle organisation
                            </Button>
                        </CreateTeamModal>
                    ) : null}
                </div>

                <div className="space-y-3">
                    {teams.map((team) => {
                        const canLeaveTeam = !team.isPersonal && team.role !== 'owner';

                        return (
                            <div
                                key={team.id}
                                data-test="team-row"
                                className="flex items-center justify-between gap-4 rounded-xl border bg-card p-4"
                            >
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-medium">{team.name}</span>
                                        {team.isPersonal ? <Badge variant="secondary">Espace personnel</Badge> : null}
                                    </div>
                                    <span className="text-sm text-muted-foreground">{team.roleLabel}</span>
                                </div>

                                <TooltipProvider>
                                    <div className="flex items-center gap-2">
                                        {canLeaveTeam ? (
                                            <Tooltip>
                                                <TooltipTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        data-test="team-leave-button"
                                                        aria-label={`Quitter ${team.name}`}
                                                        onClick={() => openLeaveTeamDialog(team)}
                                                    >
                                                        <LogOut className="h-4 w-4" />
                                                    </Button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    <p>Quitter l'organisation</p>
                                                </TooltipContent>
                                            </Tooltip>
                                        ) : null}

                                        {team.role === 'member' ? (
                                            <Tooltip>
                                                <TooltipTrigger asChild>
                                                    <Button variant="ghost" size="sm" data-test="team-view-button" asChild>
                                                        <Link href={edit(team.slug)} aria-label={`Voir ${team.name}`}>
                                                            <Eye className="h-4 w-4" />
                                                        </Link>
                                                    </Button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    <p>Voir</p>
                                                </TooltipContent>
                                            </Tooltip>
                                        ) : (
                                            <Tooltip>
                                                <TooltipTrigger asChild>
                                                    <Button variant="ghost" size="sm" data-test="team-edit-button" asChild>
                                                        <Link href={edit(team.slug)} aria-label={`Gérer ${team.name}`}>
                                                            <Pencil className="h-4 w-4" />
                                                        </Link>
                                                    </Button>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    <p>Gérer</p>
                                                </TooltipContent>
                                            </Tooltip>
                                        )}
                                    </div>
                                </TooltipProvider>
                            </div>
                        );
                    })}

                    {teams.length === 0 ? (
                        <p className="py-8 text-center text-muted-foreground">
                            Vous ne faites partie d'aucune organisation pour le moment.
                        </p>
                    ) : null}
                </div>
            </div>

            <LeaveTeamModal team={teamLeaving} open={leaveTeamDialogOpen} onOpenChange={setLeaveTeamDialogOpen} />
        </>
    );
}

TeamsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Organisations',
            href: index(),
        },
    ],
};