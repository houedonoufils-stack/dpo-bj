import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import { dashboard } from '@/routes';
import type { DashboardInvitation } from '@/types';

type Organisation = {
    nom: string;
    slug: string;
    acces: string | null;
    role: string | null;
    registre: { total: number; validees: number; completude: number } | null;
    actions: { titre: string; texte: string; lien: string }[];
    compte: {
        abonnement: string | null;
        essaiJusquAu: string | null;
        utilisateurs: number;
        maxUtilisateurs: number;
    } | null;
};

type Props = {
    pendingInvitations?: DashboardInvitation[];
    organisation: Organisation;
};

const quadrillage = {
    backgroundImage:
        'linear-gradient(#BAE6FD55 1px, transparent 1px), linear-gradient(90deg, #BAE6FD55 1px, transparent 1px)',
    backgroundSize: '28px 28px',
};

export default function TableauOrganisation({ pendingInvitations = [], organisation }: Props) {
    const [showInvitations, setShowInvitations] = useState(pendingInvitations.length > 0);
    const prenom = usePage().props.auth.user.name.split(' ')[0];
    const date = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const { registre, actions, compte } = organisation;

    return (
        <>
            <Head title={`Tableau de bord · ${organisation.nom}`} />

            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />

            <div className="flex w-full max-w-6xl flex-col gap-6 p-4 text-[#0C2A43] md:p-8">
                {/* En-tête : qui je suis dans cette organisation */}
                <div>
                    <div className="font-mono text-sm font-medium text-[#0284C7]">{date}</div>
                    <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Bonjour, {prenom}</h1>
                    <div className="mt-3 flex flex-wrap items-center gap-2 text-sm">
                        <span className="font-bold">{organisation.nom}</span>
                        {organisation.acces ? (
                            <span className="rounded-full bg-white px-3 py-1 font-semibold text-[#0369A1] ring-1 ring-[#BAE6FD]">
                                {organisation.acces}
                            </span>
                        ) : null}
                        {organisation.role ? (
                            <span className="rounded-full bg-[#0369A1] px-3 py-1 font-semibold text-white">{organisation.role}</span>
                        ) : null}
                    </div>
                </div>

                {/* Mes actions */}
                <section
                    className="flex flex-col gap-4 rounded-[22px] border border-[#BAE6FD] bg-[#E6F4FD] p-6"
                    style={quadrillage}
                    data-test="mes-actions"
                >
                    <h2 className="text-xl font-extrabold">Mes actions</h2>
                    {actions.length === 0 ? (
                        <p className="text-[#3B5470]">Rien à faire pour le moment. Tout est à jour.</p>
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {actions.map((action) => (
                                <Link
                                    key={action.titre}
                                    href={action.lien}
                                    className="flex flex-col gap-1 rounded-2xl border border-[#FDBA74] bg-[#FFF7ED] p-4 transition hover:shadow-md"
                                >
                                    <span className="font-bold text-[#7C2D12]">{action.titre}</span>
                                    <span className="text-sm text-[#9A3412]">{action.texte}</span>
                                    <span className="mt-1 text-sm font-bold text-[#0369A1]">Ouvrir →</span>
                                </Link>
                            ))}
                        </div>
                    )}
                </section>

                {/* Le registre en chiffres (tous les rôles de conformité) */}
                {registre ? (
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <Link href={`/${organisation.slug}/registre`} className="rounded-2xl border border-[#D6EAF8] bg-white p-5 hover:border-[#0284C7]">
                            <div className="text-sm text-[#3B5470]">Fiches du registre</div>
                            <div className="font-mono text-3xl font-semibold text-[#0369A1]">{registre.total}</div>
                        </Link>
                        <div className="rounded-2xl border border-[#D6EAF8] bg-white p-5">
                            <div className="text-sm text-[#3B5470]">Fiches validées</div>
                            <div className="font-mono text-3xl font-semibold text-[#15803D]">{registre.validees}</div>
                        </div>
                        <div className="rounded-2xl border border-[#D6EAF8] bg-white p-5">
                            <div className="text-sm text-[#3B5470]">Complétude du registre</div>
                            <div className="font-mono text-3xl font-semibold">{registre.completude} %</div>
                            <div className="mt-1.5 h-1.5 rounded-full bg-[#E0F2FE]">
                                <div className="h-1.5 rounded-full bg-[#0284C7]" style={{ width: `${registre.completude}%` }} />
                            </div>
                        </div>
                    </div>
                ) : null}

                {/* Le compte : seulement pour le titulaire et les administrateurs */}
                {compte ? (
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Link
                            href={`/organisations/${organisation.slug}/abonnement`}
                            className="rounded-2xl border border-[#D6EAF8] bg-white p-5 hover:border-[#0284C7]"
                        >
                            <div className="font-mono text-xs font-semibold text-[#0284C7]">ABONNEMENT</div>
                            <div className="mt-1 font-bold">
                                {compte.abonnement ??
                                    (compte.essaiJusquAu ? `Essai gratuit jusqu'au ${compte.essaiJusquAu}` : 'Aucune offre active : choisissez une offre')}
                            </div>
                        </Link>
                        <Link
                            href={`/organisations/${organisation.slug}`}
                            className="rounded-2xl border border-[#D6EAF8] bg-white p-5 hover:border-[#0284C7]"
                        >
                            <div className="font-mono text-xs font-semibold text-[#0284C7]">UTILISATEURS</div>
                            <div className="mt-1 font-bold">
                                {compte.utilisateurs} / {compte.maxUtilisateurs}{' '}
                                <span className="text-sm font-normal text-[#3B5470]">(le DPO n'est pas compté)</span>
                            </div>
                        </Link>
                    </div>
                ) : null}
            </div>
        </>
    );
}

TableauOrganisation.layout = (props: { organisation: { slug: string } }) => ({
    breadcrumbs: [{ title: 'Tableau de bord', href: dashboard(props.organisation.slug) }],
});