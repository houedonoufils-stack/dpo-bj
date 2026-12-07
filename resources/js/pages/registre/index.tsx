import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { dashboard } from '@/routes';

import { FileSpreadsheet, FileText } from 'lucide-react';

type Fiche = {
    id: number;
    nom: string;
    service: string | null;
    referent: string | null;
    formalite: string | null;
    etape: string;
    etapeLabel: string;
    completude: number;
};

type Props = {
    team: { name: string; slug: string };
    filtre: string;
    peutCreer: boolean;
    compteurs: {
        total: number;
        validees: number;
        aValider: number;
        aVerifier: number;
        chezReferent: number;
        mesFiches: number;
        completude: number;
    };
    dispense: 'possible' | 'sauf_sensibles' | null;
    fiches: Fiche[];
    peutExporter: boolean;
};

/** Couleur de l'étape, comme dans la maquette. */
const couleursEtape: Record<string, string> = {
    brouillon: 'bg-[#F1F5F9] text-[#334155]',
    a_verifier: 'bg-[#E0F2FE] text-[#0369A1]',
    a_valider: 'bg-[#FEF3C7] text-[#92400E]',
    validee: 'bg-[#DCFCE7] text-[#166534]',
    renvoyee: 'bg-[#FFE4E6] text-[#9F1239]',
};

function Formalite({ formalite }: { formalite: string | null }) {
    if (formalite === 'autorisation') {
        return (
            <span className="rounded-md border border-[#FED7AA] bg-[#FFF7ED] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#B45309]">
                AUTORISATION
            </span>
        );
    }

    if (formalite === 'declaration') {
        return (
            <span className="rounded-md bg-[#E0F2FE] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#0369A1]">
                DÉCLARATION
            </span>
        );
    }

    return <span className="text-[#64748B]">—</span>;
}

export default function RegistreIndex({ team, filtre, peutCreer, compteurs, dispense, fiches,peutExporter }: Props) {
    const base = `/${team.slug}/registre`;
    const [creation, setCreation] = useState(false);
    const form = useForm({ nom: '' });

    function creer(event: FormEvent) {
        event.preventDefault();
        form.post(base);
    }

    const onglets = [
        { cle: 'toutes', titre: 'Toutes', nombre: compteurs.total },
        { cle: 'a_valider', titre: 'À valider', nombre: compteurs.aValider },
        { cle: 'a_verifier', titre: 'À vérifier par le DPO', nombre: compteurs.aVerifier },
        { cle: 'chez_referent', titre: 'Chez un référent', nombre: compteurs.chezReferent },
        { cle: 'mes_fiches', titre: 'Mes fiches à remplir', nombre: compteurs.mesFiches },
    ];

    return (
        <>
            <Head title="Registre des traitements" />

            <div className="flex w-full max-w-6xl flex-col gap-5 p-4 text-[#0C2A43] md:p-8">
                {/* En-tête */}
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <div className="font-mono text-sm font-medium text-[#0284C7]">Registre · art. 435 · {team.name}</div>
                        <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Registre des traitements</h1>
                        <p className="mt-2 max-w-2xl text-[#3B5470]">
                            Une fiche par traitement, sur le modèle du formulaire unique de l'APDP (art. 409).
                        </p>
                    </div>
                    {peutCreer ? (
                        <button
                            type="button"
                            onClick={() => setCreation(!creation)}
                            data-test="nouvelle-fiche"
                            className="rounded-full bg-[#0369A1] px-5 py-2.5 font-bold text-white hover:bg-[#075985]"
                        >
                            + Nouvelle fiche
                        </button>

                        
                    ) 
                    
                    : null}


                    {peutExporter ? (
                        <div className="flex flex-wrap gap-2" data-test="export-registre">
                            <a
                                href={`/${team.slug}/registre/export/pdf`}
                                className="inline-flex items-center gap-2 rounded-full border border-[#BAE6FD] bg-white px-4 py-2 text-sm font-bold text-[#0369A1] hover:bg-[#F0F9FF]"
                            >
                                <FileText className="h-4 w-4" />
                                Exporter en PDF
                            </a>
                            <a
                                href={`/${team.slug}/registre/export/excel`}
                                className="inline-flex items-center gap-2 rounded-full border border-[#BAE6FD] bg-white px-4 py-2 text-sm font-bold text-[#0369A1] hover:bg-[#F0F9FF]"
                            >
                                <FileSpreadsheet className="h-4 w-4" />
                                Exporter en Excel
                            </a>
                        </div>
                    ) : null}
                </div>

                {/* Nouvelle fiche : juste un nom, le reste se remplit dans la fiche */}
                {creation ? (
                    <form onSubmit={creer} className="flex flex-wrap items-start gap-3 rounded-2xl border border-[#BAE6FD] bg-white p-4">
                        <div className="min-w-0 flex-[1_1_320px]">
                            <input
                                value={form.data.nom}
                                onChange={(event) => form.setData('nom', event.target.value)}
                                placeholder="Nom du traitement, par exemple « Gestion des stagiaires »"
                                aria-label="Nom du traitement"
                                className="h-11 w-full rounded-xl border border-[#BAE6FD] bg-[#F8FBFE] px-3"
                                autoFocus
                            />
                            <InputError message={form.errors.nom} />
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="h-11 rounded-full bg-[#0369A1] px-5 font-bold text-white disabled:opacity-60"
                        >
                            Créer la fiche
                        </button>
                    </form>


                ) : null}

                {/* Chiffres */}
                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div className="rounded-2xl border border-[#D6EAF8] bg-white p-4">
                        <div className="text-sm text-[#3B5470]">Traitements</div>
                        <div className="font-mono text-3xl font-semibold text-[#0369A1]">{compteurs.total}</div>
                    </div>
                    <div className="rounded-2xl border border-[#D6EAF8] bg-white p-4">
                        <div className="text-sm text-[#3B5470]">Validées</div>
                        <div className="font-mono text-3xl font-semibold text-[#15803D]">{compteurs.validees}</div>
                    </div>
                    <div className="rounded-2xl border border-[#D6EAF8] bg-white p-4">
                        <div className="text-sm text-[#3B5470]">En cours</div>
                        <div className="font-mono text-3xl font-semibold text-[#C2410C]">
                            {compteurs.total - compteurs.validees}
                        </div>
                    </div>
                    <div className="rounded-2xl border border-[#D6EAF8] bg-white p-4">
                        <div className="text-sm text-[#3B5470]">Complétude du registre</div>
                        <div className="font-mono text-3xl font-semibold">{compteurs.completude} %</div>
                        <div className="mt-1.5 h-1.5 rounded-full bg-[#E0F2FE]">
                            <div className="h-1.5 rounded-full bg-[#0284C7]" style={{ width: `${compteurs.completude}%` }} />
                        </div>
                    </div>
                </div>

                {/* Dispense des petites structures (art. 435) */}
                {dispense ? (
                    <div className="rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-4 py-3 text-sm text-[#7C2D12]">
                        Moins de 50 personnes : vous pourriez être dispensé du registre (art. 435)
                        {dispense === 'sauf_sensibles' ? (
                            <>
                                , <b>sauf</b> pour vos traitements de données sensibles
                            </>
                        ) : null}
                        . Sitael recommande de le tenir dans tous les cas.
                    </div>
                ) : null}

                {/* Onglets et tableau */}
                <div className="overflow-hidden rounded-[22px] border border-[#D6EAF8] bg-white">
                    <nav className="flex flex-wrap gap-1.5 border-b border-[#D6EAF8] px-4 py-3" aria-label="Filtres du registre">
                        {onglets.map((onglet) => (
                            <Link
                                key={onglet.cle}
                                href={onglet.cle === 'toutes' ? base : `${base}?filtre=${onglet.cle}`}
                                preserveScroll
                                className={
                                    'rounded-full px-3.5 py-1.5 text-sm font-semibold ' +
                                    (filtre === onglet.cle
                                        ? 'bg-[#0369A1] text-white'
                                        : 'border border-[#BAE6FD] text-[#0369A1] hover:bg-[#F0F9FF]')
                                }
                            >
                                {onglet.titre} · {onglet.nombre}
                            </Link>
                        ))}
                    </nav>

                    {fiches.length === 0 ? (
                        <p className="px-5 py-10 text-center text-[#3B5470]">
                            Aucune fiche ici pour le moment.
                            {compteurs.total === 0 ? ' Présentez votre organisation : Sitael créera vos premières fiches.' : ''}
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[760px] border-collapse text-sm">
                                <thead>
                                    <tr className="text-left font-mono text-xs font-semibold text-[#3B5470]">
                                        <th className="px-4 py-3">TRAITEMENT</th>
                                        <th className="px-2 py-3">SERVICE</th>
                                        <th className="px-2 py-3">CONFIÉ À</th>
                                        <th className="px-2 py-3">FORMALITÉ</th>
                                        <th className="px-2 py-3">ÉTAPE</th>
                                        <th className="px-4 py-3">COMPLÉTUDE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {fiches.map((fiche) => (
                                        <tr key={fiche.id} className="border-t border-[#EAF3FB]">
                                            <td className="px-4 py-3">
                                                <Link href={`${base}/${fiche.id}`} className="font-semibold text-[#0369A1] hover:underline">
                                                    {fiche.nom}
                                                </Link>
                                            </td>
                                            <td className="px-2 py-3">{fiche.service ?? '—'}</td>
                                            <td className="px-2 py-3">{fiche.referent ?? '—'}</td>
                                            <td className="px-2 py-3">
                                                <Formalite formalite={fiche.formalite} />
                                            </td>
                                            <td className="px-2 py-3">
                                                <span className={`rounded-full px-2.5 py-1 font-semibold ${couleursEtape[fiche.etape] ?? ''}`}>
                                                    {fiche.etapeLabel}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 font-mono">{fiche.completude} %</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                <p className="text-xs text-[#3B5470]">
                    Circuit d'une fiche : le référent remplit, le DPO vérifie, le responsable du traitement valide. Les
                    formalités indiquées sont indicatives, à confirmer par un juriste.
                </p>
            </div>
        </>
    );
}

RegistreIndex.layout = (props: { team: { name: string; slug: string } }) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.team.slug) },
        { title: 'Registre', href: `/${props.team.slug}/registre` },
    ],
});