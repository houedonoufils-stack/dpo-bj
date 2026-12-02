import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import { dashboard } from '@/routes';
import type { DashboardInvitation } from '@/types';

type SessionEnCours = {
    code: string;
    titre: string | null;
    duree: string | null;
    dates: string;
    horaires: string;
    formateur: string | null;
    jour: number;
    totalJours: number;
    pourcentage: number;
    lienVisio: string | null;
    presenceDuJour: boolean;
    codeDisponible: boolean;
};

type Formation = {
    id: number;
    code: string;
    titre: string | null;
    duree: string | null;
    etat: 'a_venir' | 'en_cours' | 'terminee';
    libelle: string;
    pourcentage: number;
};

type Apprenant = {
    prenom: string;
    date: string;
    sessionEnCours: SessionEnCours | null;
    prochaineSession: { code: string; titre: string | null; dates: string } | null;
    stats: {
        formations: number;
        enCours: number;
        terminees: number;
        joursPresent: number;
        joursPointes: number;
        tauxPresence: number | null;
    };
    formations: Formation[];
};

type Props = {
    pendingInvitations?: DashboardInvitation[];
    apprenant: Apprenant;
};

const quadrillage = {
    backgroundImage:
        'linear-gradient(rgba(3,105,161,.07) 1px, transparent 1px), linear-gradient(90deg, rgba(3,105,161,.07) 1px, transparent 1px)',
    backgroundSize: '40px 40px',
};

function Pastille({ children }: { children: React.ReactNode }) {
    return (
        <span className="rounded-md border border-[#BAE6FD] bg-white px-2.5 py-1 font-mono text-xs font-semibold text-[#0369A1]">
            {children}
        </span>
    );
}

function Chiffre({ libelle, valeur, note }: { libelle: string; valeur: string; note: string }) {
    return (
        <div className="rounded-2xl border border-[#D6EAF8] bg-white p-5">
            <div className="text-sm text-[#3B5470]">{libelle}</div>
            <div className="mt-1 font-mono text-3xl font-semibold text-[#0369A1]">{valeur}</div>
            <div className="font-mono text-xs font-medium text-[#3B5470]">{note}</div>
        </div>
    );
}

/** Saisie du code de présence donné par le formateur dans la visio. */
function SaisieCode({ session }: { session: SessionEnCours }) {
    const { data, setData, post, processing, errors, reset } = useForm({ code: '' });

    function envoyer(e: FormEvent) {
        e.preventDefault();
        post('/presence', { preserveScroll: true, onSuccess: () => reset() });
    }

    if (session.presenceDuJour) {
        return (
            <div className="flex min-w-0 flex-1 basis-72 flex-col items-start gap-3 rounded-[18px] border border-[#BBF7D0] bg-white p-6 shadow-[0_18px_40px_rgba(3,105,161,0.12)]">
                <span className="rounded-full bg-[#DCFCE7] px-3 py-1 font-mono text-xs font-semibold text-[#166534]">● présence enregistrée</span>
                <p className="font-bold">Votre présence du jour est validée.</p>
                <p className="text-sm text-[#3B5470]">À demain pour le jour {Math.min(session.jour + 1, session.totalJours)}.</p>
            </div>
        );
    }

    return (
        <form
            onSubmit={envoyer}
            className="flex min-w-0 flex-1 basis-72 flex-col gap-3 rounded-[18px] border border-[#BAE6FD] bg-white p-6 shadow-[0_18px_40px_rgba(3,105,161,0.12)]"
        >
            <div className="font-bold">Ma présence du jour</div>
            <label htmlFor="code" className="text-sm text-[#3B5470]">
                {session.codeDisponible
                    ? 'Saisissez le code à 6 chiffres donné par le formateur dans la visio.'
                    : "Le formateur n'a pas encore donné le code du jour. Il l'écrira dans la discussion de la visio."}
            </label>
            <input
                id="code"
                inputMode="numeric"
                autoComplete="one-time-code"
                maxLength={6}
                value={data.code}
                onChange={(e) => setData('code', e.target.value.replace(/\D/g, ''))}
                placeholder="_ _ _ _ _ _"
                className="min-w-0 rounded-xl border border-[#BAE6FD] bg-[#F4F9FE] px-2 py-3 text-center font-mono text-3xl font-semibold tracking-[0.3em] text-[#0284C7] outline-none focus:border-[#0284C7] focus:ring-4 focus:ring-[#BAE6FD]"
            />
            {errors.code && <p className="text-sm font-medium text-[#B91C1C]">{errors.code}</p>}
            <button
                type="submit"
                disabled={processing || data.code.length !== 6}
                className="mt-auto min-h-12 rounded-full bg-[#0369A1] px-5 py-3 font-bold text-white hover:bg-[#075985] disabled:opacity-50"
            >
                Valider ma présence
            </button>
        </form>
    );
}

export default function Dashboard({ pendingInvitations = [], apprenant }: Props) {
    const [showInvitations, setShowInvitations] = useState(pendingInvitations.length > 0);
    const session = apprenant.sessionEnCours;
    const stats = apprenant.stats;

    return (
        <>
            <Head title="Tableau de bord" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />

            <div className="flex flex-1 flex-col gap-6 p-4 text-[#0C2A43] md:p-8">
                {/* En-tête */}
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <div className="font-mono text-sm font-medium text-[#0284C7]">{apprenant.date}</div>
                        <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Bonjour, {apprenant.prenom}</h1>
                    </div>
                    {session && (
                        <span className="rounded-full bg-[#DCFCE7] px-3 py-1.5 font-mono text-xs font-semibold text-[#166534]">
                            ● cours aujourd'hui
                        </span>
                    )}
                </div>

                {/* Ma session en cours */}
                {session ? (
                    <section className="flex flex-wrap gap-7 rounded-[22px] border border-[#BAE6FD] bg-[#E6F4FD] p-7" style={quadrillage}>
                        <div className="flex min-w-0 flex-[1_1_420px] flex-col gap-3.5">
                            <div className="flex flex-wrap gap-2">
                                <Pastille>{session.code}</Pastille>
                                <Pastille>{session.horaires}</Pastille>
                            </div>
                            <div className="font-mono text-sm font-medium text-[#0284C7]">Ma session en cours</div>
                            <h2 className="text-2xl leading-tight font-extrabold">{session.titre}</h2>
                            <div className="text-[#3B5470]">
                                {session.formateur ? `Formateur : ${session.formateur} · ` : ''}
                                {session.dates}
                            </div>
                            <div>
                                <div className="mb-1.5 flex justify-between font-mono text-sm font-medium text-[#3B5470]">
                                    <span>jour {session.jour} sur {session.totalJours}</span>
                                    <span>{session.pourcentage} %</span>
                                </div>
                                <div className="h-2 overflow-hidden rounded-full bg-white">
                                    <div className="h-2 rounded-full bg-[#0284C7]" style={{ width: `${session.pourcentage}%` }} />
                                </div>
                            </div>
                            {session.lienVisio && (
                                <div className="mt-auto flex flex-wrap gap-2.5">
                                    <a
                                        href={session.lienVisio}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-2 rounded-full bg-[#0369A1] px-5 py-3 font-bold text-white hover:bg-[#075985]"
                                    >
                                        Rejoindre la visio
                                    </a>
                                </div>
                            )}
                        </div>
                        <SaisieCode session={session} />
                    </section>
                ) : (
                    <section className="rounded-[22px] border border-[#BAE6FD] bg-[#E6F4FD] p-7" style={quadrillage}>
                        {apprenant.prochaineSession ? (
                            <>
                                <div className="font-mono text-sm font-medium text-[#0284C7]">Ma prochaine session</div>
                                <h2 className="mt-1 text-2xl font-extrabold">{apprenant.prochaineSession.titre}</h2>
                                <p className="mt-1 text-[#3B5470]">{apprenant.prochaineSession.dates}</p>
                            </>
                        ) : (
                            <>
                                <h2 className="text-xl font-extrabold">Aucune formation en cours</h2>
                                <p className="mt-1 text-[#3B5470]">
                                    Vos formations apparaîtront ici dès que vous serez inscrit, avec la même adresse e-mail que ce compte.
                                </p>
                            </>
                        )}
                    </section>
                )}

                {/* Chiffres */}
                <section aria-label="Mes chiffres" className="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
                    <Chiffre
                        libelle="Mes formations"
                        valeur={String(stats.formations)}
                        note={`${stats.enCours} en cours · ${stats.terminees} terminée(s)`}
                    />
                    <Chiffre
                        libelle="Ma présence"
                        valeur={stats.tauxPresence === null ? '—' : `${stats.tauxPresence} %`}
                        note={stats.joursPointes > 0 ? `${stats.joursPresent} jour(s) sur ${stats.joursPointes}` : 'aucun pointage'}
                    />
                    <Chiffre libelle="Quiz réussis" valeur="—" note="bientôt disponible" />
                    <Chiffre libelle="Attestations" valeur="—" note="bientôt disponible" />
                </section>

                <div className="flex flex-wrap items-start gap-6">
                    {/* Mes formations */}
                    <section className="min-w-0 flex-[2_1_520px] overflow-hidden rounded-[18px] border border-[#D6EAF8] bg-white">
                        <div className="border-b border-[#D6EAF8] px-6 py-4">
                            <h2 className="text-lg font-extrabold">Mes formations</h2>
                        </div>
                        {apprenant.formations.length === 0 ? (
                            <p className="px-6 py-5 text-[#3B5470]">Aucune formation pour le moment.</p>
                        ) : (
                            <ul>
                                {apprenant.formations.map((f) => (
                                    <li key={f.id} className="border-t border-[#EAF3FB] px-6 py-4 first:border-t-0">
                                        <div className="font-bold">{f.titre}</div>
                                        <div className={`mt-1 font-mono text-xs font-medium ${f.etat === 'terminee' ? 'text-[#166534]' : 'text-[#3B5470]'}`}>
                                            {f.code}
                                            {f.duree ? ` · ${f.duree}` : ''} · {f.libelle}
                                        </div>
                                        {f.etat === 'en_cours' && (
                                            <div className="mt-2.5 h-1.5 rounded-full bg-[#E0F2FE]">
                                                <div className="h-1.5 rounded-full bg-[#0284C7]" style={{ width: `${f.pourcentage}%` }} />
                                            </div>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    {/* À venir */}
                    <div className="flex min-w-0 flex-[1_1_300px] flex-col gap-6">
                        <section className="flex flex-col gap-2.5 rounded-[18px] bg-[#0C2A43] p-6 text-white">
                            <span className="self-start rounded-md bg-[#E0F2FE] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#0369A1]">
                                BIENTÔT
                            </span>
                            <h2 className="text-lg font-extrabold">Mode formation</h2>
                            <p className="text-sm text-[#BAE6FD]">
                                Vous pourrez pratiquer Sitael sur une organisation fictive, sans risque pour de vraies données.
                            </p>
                        </section>
                        <section className="rounded-[18px] border border-[#D6EAF8] bg-white p-6">
                            <h2 className="text-lg font-extrabold">Ressources, quiz et attestations</h2>
                            <p className="mt-1 text-sm text-[#3B5470]">
                                Les manuels, les vidéos, les quiz et le téléchargement de vos attestations arrivent bientôt dans cet espace.
                            </p>
                        </section>
                    </div>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Tableau de bord',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});