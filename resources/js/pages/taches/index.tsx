import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { dashboard } from '@/routes';

type Tache = {
    id: number;
    type: string;
    titre: string;
    description: string | null;
    responsable: string;
    echeance: string | null;
    enRetard: boolean;
    terminee: boolean;
    termineeLe: string | null;
    lienFiche: string | null;
    peutTerminer: boolean;
};

type Props = {
    team: { name: string; slug: string };
    taches: Tache[];
    vue: 'miennes' | 'toutes';
    voitTout: boolean;
};

/** Le bouton « Terminer » (avec la date de dépôt pour un engagement). */
function Terminer({ slug, tache }: { slug: string; tache: Tache }) {
    const [ouvert, setOuvert] = useState(false);
    const form = useForm({ depose_le: new Date().toISOString().slice(0, 10) });
    const engagement = tache.type === 'engagement_conformite';

    const valider = () =>
        form.patch(`/${slug}/taches/${tache.id}/terminer`, { preserveScroll: true, onSuccess: () => setOuvert(false) });

    if (!engagement) {
        return (
            <button type="button" onClick={valider} disabled={form.processing} className="rounded-xl bg-[#0369A1] px-3 py-1.5 text-sm font-bold text-white">
                Terminer
            </button>
        );
    }

    return ouvert ? (
        <div className="flex flex-wrap items-end gap-2">
            <label className="flex flex-col gap-1 text-xs font-semibold">
                Déposé à l'APDP le
                <input
                    type="date"
                    value={form.data.depose_le}
                    onChange={(e) => form.setData('depose_le', e.target.value)}
                    className="rounded-lg border border-[#BAE6FD] px-2 py-1 text-sm"
                />
            </label>
            <button type="button" onClick={valider} disabled={form.processing} className="rounded-xl bg-[#15803D] px-3 py-1.5 text-sm font-bold text-white">
                Confirmer le dépôt
            </button>
            {form.errors.depose_le ? <p className="w-full text-xs font-semibold text-[#B91C1C]">{form.errors.depose_le}</p> : null}
        </div>
    ) : (
        <button type="button" onClick={() => setOuvert(true)} className="rounded-xl bg-[#0369A1] px-3 py-1.5 text-sm font-bold text-white">
            Marquer comme déposé
        </button>
    );
}

export default function TachesIndex({ team, taches, vue, voitTout }: Props) {
    const aFaire = taches.filter((t) => !t.terminee);
    const terminees = taches.filter((t) => t.terminee);

    return (
        <>
            <Head title="Tâches" />

            <div className="flex w-full max-w-4xl flex-col gap-5 p-4 text-[#0C2A43] md:p-8">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-extrabold tracking-tight">Tâches</h1>
                        <p className="mt-1 text-sm text-[#3B5470]">{team.name}</p>
                    </div>
                    {voitTout ? (
                        <div className="flex rounded-xl border border-[#BAE6FD] bg-white p-1 text-sm font-semibold">
                            <Link href={`/${team.slug}/taches`} className={`rounded-lg px-3 py-1 ${vue === 'miennes' ? 'bg-[#0369A1] text-white' : ''}`}>
                                Mes tâches
                            </Link>
                            <Link href={`/${team.slug}/taches?vue=toutes`} className={`rounded-lg px-3 py-1 ${vue === 'toutes' ? 'bg-[#0369A1] text-white' : ''}`}>
                                Toutes
                            </Link>
                        </div>
                    ) : null}
                </div>

                {aFaire.length === 0 ? (
                    <p className="rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] p-4 text-sm text-[#0C4A6E]">Aucune tâche à faire. Tout est à jour.</p>
                ) : (
                    <ul className="flex flex-col gap-3" data-test="taches-a-faire">
                        {aFaire.map((t) => (
                            <li
                                key={t.id}
                                className={`flex flex-col gap-2 rounded-2xl border bg-white p-4 ${t.enRetard ? 'border-[#FCA5A5]' : 'border-[#D6EAF8]'}`}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div className="font-bold">{t.titre}</div>
                                        {t.description ? <div className="text-sm text-[#3B5470]">{t.description}</div> : null}
                                    </div>
                                    {t.echeance ? (
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 font-mono text-xs font-semibold ${
                                                t.enRetard ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#E0F2FE] text-[#0369A1]'
                                            }`}
                                        >
                                            {t.enRetard ? 'En retard · ' : 'Avant le '}
                                            {t.echeance}
                                        </span>
                                    ) : null}
                                </div>
                                <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <span className="text-[#3B5470]">
                                        Affectée à <strong>{t.responsable}</strong>
                                        {t.lienFiche ? (
                                            <>
                                                {' · '}
                                                <Link href={t.lienFiche} className="font-semibold text-[#0369A1] underline">
                                                    voir la fiche
                                                </Link>
                                            </>
                                        ) : null}
                                    </span>
                                    {t.peutTerminer ? <Terminer slug={team.slug} tache={t} /> : null}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                {terminees.length > 0 ? (
                    <details className="rounded-2xl border border-[#E2E8F0] bg-white p-4">
                        <summary className="cursor-pointer font-bold">Terminées ({terminees.length})</summary>
                        <ul className="mt-3 flex flex-col gap-2 text-sm text-[#475569]">
                            {terminees.map((t) => (
                                <li key={t.id}>
                                    ✓ {t.titre} <span className="font-mono text-xs">· {t.termineeLe}</span>
                                </li>
                            ))}
                        </ul>
                    </details>
                ) : null}
            </div>
        </>
    );
}

TachesIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.team.slug) },
        { title: 'Tâches', href: `/${props.team.slug}/taches` },
    ],
});