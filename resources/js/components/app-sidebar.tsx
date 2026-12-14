import { Link, router, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { useEffect } from 'react';
import {
    Award,
    BookOpen,
    Building2,
    CircleCheck,
    ClipboardList,
    CreditCard,
    GraduationCap,
    LayoutGrid,
    PenLine,
    Send,
    ShieldCheck,
    ListTodo,
    FileCheck2,
    ShieldAlert,
    FileSearch,
    Gavel,
    FileText,
   
} from 'lucide-react';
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
    useSidebar,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';

/** Un lien du menu de l'organisation, envoyé par EspaceOrganisation::menu() côté Laravel. */
type LienMenu = { cle: string; titre: string; lien: string | null; bientot: boolean };

/** L'icône de chaque lien, retrouvée grâce à sa « cle ». */
const icones: Record<string, LucideIcon> = {
    organisation: Building2,
    fiche: ClipboardList,
    registre: BookOpen,
    taches: ListTodo,
    violations: ShieldAlert,
    valider: CircleCheck,
    remplir: PenLine,
    formalites: Send,
    abonnement: CreditCard,
    aipd: FileSearch,
    controles: Gavel,
    rapport: FileText,
    sensibilisation: GraduationCap,
};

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
    const { setOpenMobile } = useSidebar();

    // Sur téléphone, le menu s'ouvre par-dessus la page : on le referme à chaque changement de page
    // (Inertia change la page sans la recharger, donc le menu restait ouvert).
    useEffect(() => router.on('navigate', () => setOpenMobile(false)), [setOpenMobile]);
    const equipe = page.props.currentTeam;
    const menu = (page.props as { menuOrganisation?: LienMenu[] }).menuOrganisation ?? [];

    // Espace organisation = une équipe qui n'est PAS l'espace personnel.
    const espaceOrganisation = equipe !== null && !equipe.isPersonal;

    const dashboardUrl = equipe ? dashboard(equipe.slug).url : '/';
    const adresse = page.url.split('?')[0];
    const surTableauDeBord = adresse === dashboardUrl;

    // Quel lien du menu est « actif » (surligné) ?
    const lienExact = menu.find((l) => l.lien === page.url)?.cle;
    const estActif = (cle: string, lien: string | null) => {
        if (lien === null) return false;
        if (lienExact) return cle === lienExact;
        return cle === 'organisation'
            ? adresse === lien
            : adresse.startsWith(lien.split('?')[0]) && !lien.includes('?');
    };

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
                {espaceOrganisation ? (
                    /* Espace ORGANISATION : seulement les menus de l'organisation */
                    <SidebarGroup>
                        <SidebarGroupLabel className={titreGroupe}>CONFORMITÉ · {equipe.name.toUpperCase()}</SidebarGroupLabel>
                        <SidebarMenu>
                            <SidebarMenuItem>
                                <SidebarMenuButton asChild isActive={surTableauDeBord} tooltip="Tableau de bord">
                                    <Link href={dashboardUrl} prefetch>
                                        <LayoutGrid />
                                        <span>Tableau de bord</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>

                            {menu.map((item) => {
                                const Icone = icones[item.cle] ?? LayoutGrid;

                                if (item.bientot || item.lien === null) {
                                    return (
                                        <SidebarMenuItem key={item.cle}>
                                            <SidebarMenuButton disabled tooltip={`${item.titre} (bientôt)`}>
                                                <Icone />
                                                <span>{item.titre}</span>
                                                <Bientot />
                                            </SidebarMenuButton>
                                        </SidebarMenuItem>
                                    );
                                }

                                return (
                                    <SidebarMenuItem key={item.cle}>
                                        <SidebarMenuButton asChild isActive={estActif(item.cle, item.lien)} tooltip={item.titre}>
                                            <Link href={item.lien} prefetch>
                                                <Icone />
                                                <span>{item.titre}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}

                            <SidebarMenuItem>
                                <SidebarMenuButton disabled tooltip="Mode formation (bientôt)">
                                    <ShieldCheck />
                                    <span>Mode formation</span>
                                    <Bientot />
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroup>
                ) : (
                    /* Espace PERSONNEL : seulement les menus de la formation */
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
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}