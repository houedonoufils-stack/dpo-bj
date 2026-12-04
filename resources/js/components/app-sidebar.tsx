import { Link, usePage } from '@inertiajs/react';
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
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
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

/** Étiquette « bientôt » pour les entrées pas encore disponibles. */
function Bientot() {
    return (
        <span className="ml-auto rounded bg-white/70 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#3B5470] group-data-[collapsible=icon]:hidden">
            bientôt
        </span>
    );
}

/** Icône de chaque lien du menu, d'après sa « cle » (app/Support/EspaceOrganisation.php). */
const icones: Record<string, LucideIcon> = {
    organisation: Building2,
    fiche: ClipboardList,
    registre: BookOpen,
    valider: CircleCheck,
    remplir: PenLine,
    formalites: Send,
    abonnement: CreditCard,
};

export function AppSidebar() {
    const page = usePage();
    const equipe = page.props.currentTeam;
    const dashboardUrl = equipe ? dashboard(equipe.slug) : '/';
    const surTableauDeBord = page.url.includes('/dashboard');

    // Liens de l'organisation choisie, selon le rôle (vide pour l'espace personnel)
    const liens = page.props.menuOrganisation ?? [];
    const adresse = page.url.split('?')[0];

    // « Mon organisation » : adresse exacte ; les autres : la page et ses sous-pages
        // Un lien qui correspond exactement à l'adresse (filtre compris) gagne.
    // Sinon : « Mon organisation » à l'adresse exacte, les autres pour la page et ses sous-pages.
    const lienExact = liens.find((l) => l.lien === page.url)?.cle;
    const estActif = (cle: string, lien: string | null) => {
        if (lien === null) {
            return false;
        }

        if (lienExact) {
            return cle === lienExact;
        }

        return cle === 'organisation' ? adresse === lien : adresse.startsWith(lien.split('?')[0]) && !lien.includes('?');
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

                {/* Partie 2 : les actions dans l'organisation choisie, selon le rôle */}
                <SidebarGroup>
                    <SidebarGroupLabel className={titreGroupe}>CONFORMITÉ · SITAEL</SidebarGroupLabel>
                    <SidebarMenu>
                        {liens.length === 0 ? (
                            <SidebarMenuItem>
                                <SidebarMenuButton disabled tooltip="Choisissez une organisation">
                                    <Building2 />
                                    <span>Mon organisation</span>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        ) : (
                            liens.map((lien) => {
                                const Icone = icones[lien.cle] ?? Building2;

                                return (
                                    <SidebarMenuItem key={lien.cle}>
                                        {lien.lien ? (
                                            <SidebarMenuButton
                                                asChild
                                                isActive={estActif(lien.cle, lien.lien)}
                                                tooltip={lien.titre}
                                            >
                                                <Link href={lien.lien} prefetch data-test={`menu-${lien.cle}`}>
                                                    <Icone />
                                                    <span>{lien.titre}</span>
                                                </Link>
                                            </SidebarMenuButton>
                                        ) : (
                                            <SidebarMenuButton disabled tooltip={`${lien.titre} (bientôt)`}>
                                                <Icone />
                                                <span>{lien.titre}</span>
                                                <Bientot />
                                            </SidebarMenuButton>
                                        )}
                                    </SidebarMenuItem>
                                );
                            })
                        )}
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