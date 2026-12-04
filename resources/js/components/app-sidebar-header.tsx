import { Menu } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger, useSidebar } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import { ClocheNotifications } from '@/components/cloche-notifications';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { isMobile, setOpenMobile } = useSidebar();

    return (
        <header className="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/50 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
            <div className="flex min-w-0 items-center gap-3">
                {isMobile ? (
                    // Téléphone : un vrai bouton « Menu », bien visible
                    <button
                        type="button"
                        onClick={() => setOpenMobile(true)}
                        data-test="bouton-menu-mobile"
                        aria-label="Ouvrir le menu"
                        className="flex shrink-0 items-center gap-2 rounded-full border border-[#BAE6FD] bg-white px-3.5 py-2 text-sm font-bold text-[#0369A1] shadow-sm active:bg-[#E0F2FE]"
                    >
                        <Menu className="h-5 w-5" />
                        Menu
                    </button>
                ) : (
                    // Ordinateur : la petite icône pour réduire ou agrandir le menu
                    <SidebarTrigger className="-ml-1" />
                )}
                                <div className="min-w-0 truncate">
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
            </div>

            {/* À droite : la cloche des notifications */}
            <div className="ml-auto shrink-0">
                <ClocheNotifications />
            </div>
        </header>
    );
}