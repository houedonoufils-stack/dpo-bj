import { router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

/** La cloche 🔔 de Sitael : nombre de non lues et dernières alertes. */
export function ClocheNotifications() {
    const notifications = usePage().props.notifications;

    if (!notifications) {
        return null;
    }

    const { nonLues, liste } = notifications;

    function ouvrir(id: string) {
        router.post(`/notifications/${id}/ouvrir`);
    }

    function toutLu() {
        router.post('/notifications/tout-lu', {}, { preserveScroll: true });
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    data-test="cloche-notifications"
                    aria-label={nonLues > 0 ? `Notifications : ${nonLues} non lue(s)` : 'Notifications'}
                    className="relative flex h-10 w-10 items-center justify-center rounded-full border border-[#BAE6FD] bg-white text-[#0369A1] hover:bg-[#F0F9FF]"
                >
                    <Bell className="h-5 w-5" />
                    {nonLues > 0 ? (
                        <span
                            data-test="cloche-compteur"
                            className="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#DC2626] px-1 font-mono text-[11px] font-bold text-white"
                        >
                            {nonLues > 9 ? '9+' : nonLues}
                        </span>
                    ) : null}
                </button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" className="w-80 rounded-xl p-0">
                <div className="flex items-center justify-between px-4 py-3">
                    <DropdownMenuLabel className="p-0 text-sm font-bold text-[#0C2A43]">Notifications</DropdownMenuLabel>
                    {nonLues > 0 ? (
                        <button
                            type="button"
                            onClick={toutLu}
                            className="text-xs font-semibold text-[#0369A1] hover:underline"
                        >
                            Tout marquer comme lu
                        </button>
                    ) : null}
                </div>
                <DropdownMenuSeparator className="m-0" />

                {liste.length === 0 ? (
                    <p className="px-4 py-6 text-center text-sm text-[#3B5470]">Aucune notification pour le moment.</p>
                ) : (
                    <div className="max-h-96 overflow-y-auto">
                        {liste.map((notification) => (
                            <DropdownMenuItem
                                key={notification.id}
                                onSelect={() => ouvrir(notification.id)}
                                className={
                                    'flex cursor-pointer items-start gap-3 rounded-none px-4 py-3 ' +
                                    (notification.lue ? '' : 'bg-[#F0F9FF]')
                                }
                            >
                                <span
                                    className={
                                        'mt-1.5 h-2 w-2 shrink-0 rounded-full ' +
                                        (notification.lue ? 'bg-transparent' : 'bg-[#0284C7]')
                                    }
                                />
                                <span className="flex min-w-0 flex-col gap-0.5">
                                    <span className={'text-sm ' + (notification.lue ? 'font-medium' : 'font-bold')}>
                                        {notification.titre}
                                    </span>
                                    <span className="text-xs leading-snug text-[#3B5470]">{notification.texte}</span>
                                    <span className="font-mono text-[10px] text-[#64748B]">{notification.quand}</span>
                                </span>
                            </DropdownMenuItem>
                        ))}
                    </div>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}