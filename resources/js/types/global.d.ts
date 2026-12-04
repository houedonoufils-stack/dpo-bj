import type { Auth } from '@/types/auth';
import type { Team } from '@/types/teams';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            teams: Team[];
            peutCreerOrganisation: boolean;
            menuOrganisation: {
                cle: string;
                titre: string;
                lien: string | null;
                bientot: boolean;
            }[];

                notifications: {
                nonLues: number;
                liste: {
                    id: string;
                    titre: string;
                    texte: string;
                    lue: boolean;
                    quand: string;
                }[];
            } | null;
            [key: string]: unknown;
        };
    }
}
