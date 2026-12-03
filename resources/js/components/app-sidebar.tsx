import { Link, usePage } from '@inertiajs/react';
import { Award, Building2, CreditCard, GraduationCap, LayoutGrid, ShieldCheck } from 'lucide-react';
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
import { edit as pageOrganisation } from '@/routes/teams';

/** Étiquette « bientôt » pour les entrées pas encore disponibles. */
function Bientot() {
    return (
        <span className="ml-auto rounded bg-white/70 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#3B5470] group-data-[collapsible=icon]:hidden">
            bientôt
        </span>
    );
}

export function AppSidebar() {
    const page = usePage();
    const equipe = page.props.currentTeam;
    const dashboardUrl = equipe ? dashboard(equipe.slug) : '/';
    const surTableauDeBord = page.url.includes('/dashboard');

    // « Mon organisation » : seulement si l'équipe choisie est une organisation (pas l'espace personnel)
    const organisation = equipe && !equipe.isPersonal ? equipe : null;
    const surAbonnement = page.url.includes('/abonnement');
    const surMonOrganisation =
        (page.url.startsWith('/organisations/') && !surAbonnement) || page.url.includes('/demarrage');

    // L'abonnement est l'affaire du titulaire et des administrateurs du compte (cahier, section 2.3)
    const gereLeCompte = organisation !== null && (organisation.role === 'owner' || organisation.role === 'admin');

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

                {/* Partie 2 : l'outil de conformité de l'organisation choisie */}
                <SidebarGroup>
                    <SidebarGroupLabel className={titreGroupe}>CONFORMITÉ · SITAEL</SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            {organisation ? (
                                <SidebarMenuButton asChild isActive={surMonOrganisation} tooltip="Mon organisation">
                                    <Link href={pageOrganisation(organisation.slug)} prefetch data-test="menu-mon-organisation">
                                        <Building2 />
                                        <span>Mon organisation</span>
                                    </Link>
                                </SidebarMenuButton>
                            ) : (
                                <SidebarMenuButton disabled tooltip="Choisissez ou créez une organisation">
                                    <Building2 />
                                    <span>Mon organisation</span>
                                </SidebarMenuButton>
                            )}
                        </SidebarMenuItem>
                        {gereLeCompte && organisation ? (
                            <SidebarMenuItem>
                                <SidebarMenuButton asChild isActive={surAbonnement} tooltip="Abonnement">
                                    <Link
                                        href={`/organisations/${organisation.slug}/abonnement`}
                                        prefetch
                                        data-test="menu-abonnement"
                                    >
                                        <CreditCard />
                                        <span>Abonnement</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        ) : null}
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