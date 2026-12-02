import { Link, usePage } from '@inertiajs/react';
import { Award, Building2, GraduationCap, LayoutGrid, Lock, ShieldCheck } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';

/** Étiquette « bientôt » ou cadenas pour les entrées pas encore disponibles. */
function Bientot() {
    return (
        <span className="ml-auto rounded bg-white/70 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#3B5470] group-data-[collapsible=icon]:hidden">
            bientôt
        </span>
    );
}

export function AppSidebar() {
    const page = usePage();
    const dashboardUrl = page.props.currentTeam ? dashboard(page.props.currentTeam.slug) : '/';
    const surTableauDeBord = page.url.includes('/dashboard');

    const titreGroupe = 'font-mono text-[11px] font-semibold tracking-wider text-[#0369A1]';

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboardUrl} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <TeamSwitcher />
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {/* Partie 1 : la formation de l'apprenant */}
                <SidebarGroup>
                    <SidebarGroupLabel className={titreGroupe}>MA FORMATION</SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton asChild isActive={surTableauDeBord} tooltip="Tableau de bord">
                                <Link href={dashboardUrl} prefetch>
                                    <LayoutGrid />
                                    <span>Tableau de bord</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton disabled tooltip="Mes formations (bientôt)">
                                <GraduationCap />
                                <span>Mes formations</span>
                                <Bientot />
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton disabled tooltip="Mes attestations (bientôt)">
                                <Award />
                                <span>Mes attestations</span>
                                <Bientot />
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>

                {/* Partie 2 : l'outil de conformité, verrouillé tant que l'organisation n'est pas abonnée */}
                <SidebarGroup>
                    <SidebarGroupLabel className={titreGroupe}>CONFORMITÉ · SITAEL</SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton disabled tooltip="Mon organisation (verrouillé)">
                                <Building2 />
                                <span>Mon organisation</span>
                                <Lock className="ml-auto text-[#B45309] group-data-[collapsible=icon]:hidden" aria-label="verrouillé" />
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton disabled tooltip="Mode formation (bientôt)">
                                <ShieldCheck />
                                <span>Mode formation</span>
                                <Bientot />
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}