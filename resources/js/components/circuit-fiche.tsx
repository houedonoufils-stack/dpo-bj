import { useForm } from '@inertiajs/react';
import { useState } from 'react';

export type Circuit = {
    actions: { cle: string; titre: string }[];
    champsManquants: string[];
    aUnDpo: boolean;
    typesModification: { value: string; label: string }[];
    historique: {
        id: number;
        libelle: string;
        auteur: string;
        date: string;
        commentaire: string | null;
        version: number;
    }[];
};

type Props = {
    slug: string;
    ficheId: number;
    etape: string;
    version: number;
    circuit: Circuit;
    frise?: boolean;
};

/** Les étapes dans l'ordre, pour la frise en haut du bloc. */
const ETAPES = [
    { cle: 'brouillon', titre: 'Brouillon' },
    { cle: 'a_verifier', titre: 'À vérifier' },
    { cle: 'a_valider', titre: 'À valider' },
    { cle: 'validee', titre: 'Validée' },
];

type Panneau = 'renvoyer' | 'valider' | 'rouvrir' | null;

export default function CircuitFiche({ slug, ficheId, etape, version, circuit, frise = true }: Props) {
    const form = useForm({ action: '', commentaire: '', type_modification: '' });
    const [panneau, setPanneau] = useState<Panneau>(null);

    const position = ETAPES.findIndex((e) => e.cle === (etape === 'renvoyee' ? 'brouillon' : etape));

    const envoyer = (action: string) => {
        form.transform((donnees) => ({ ...donnees, action }));
        form.post(`/${slug}/registre/${ficheId}/circuit`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setPanneau(null);
            },
        });
    };

    const clic = (cle: string) => {
        if (cle === 'renvoyer' || cle === 'valider' || cle === 'rouvrir') {
            form.clearErrors();
            setPanneau(panneau === cle ? null : cle);
        } else {
            envoyer(cle);
        }
    };

    const titreBouton = (cle: string, titre: string) =>
        cle === 'envoyer' && !circuit.aUnDpo ? 'Envoyer au responsable' : titre;

    return (
        <section className="flex flex-col gap-5 rounded-2xl border border-[#D6EAF8] bg-white p-5 text-[#0C2A43]" data-test="circuit">
            <div className="flex items-center justify-between gap-2">
                <h2 className="text-lg font-extrabold">Circuit de validation</h2>
                <span className="rounded-full bg-[#E0F2FE] px-2.5 py-0.5 font-mono text-xs font-semibold text-[#0369A1]">
                    version {version}
                </span>
            </div>

            {frise ? (
                <ol className="grid grid-cols-4 gap-1 text-center text-xs font-semibold">
                    {ETAPES.map((e, i) => (
                        <li key={e.cle} className="flex flex-col items-center gap-1">
                            <span
                                className={`h-1.5 w-full rounded-full ${i <= position ? (etape === 'validee' ? 'bg-[#15803D]' : 'bg-[#0284C7]') : 'bg-[#E0F2FE]'}`}
                            />
                            <span className={i === position ? 'text-[#0369A1]' : 'text-[#7A8CA3]'}>{e.titre}</span>
                        </li>
                    ))}
                </ol>
            ) : null}

            {etape === 'renvoyee' ? (
                <p className="rounded-xl bg-[#FFF7ED] p-3 text-sm text-[#9A3412]">
                    Cette fiche vous a été renvoyée. Lisez le commentaire dans l'historique, corrigez, puis renvoyez-la.
                </p>
            ) : null}

            {circuit.actions.length > 0 ? (
                <div className="flex flex-col gap-3">
                    <div className="flex flex-wrap gap-2">
                        {circuit.actions.map((a) => {
                            const bloque = a.cle === 'envoyer' && circuit.champsManquants.length > 0;
                            const secondaire = a.cle === 'renvoyer' || a.cle === 'rouvrir';

                            return (
                                <button
                                    key={a.cle}
                                    type="button"
                                    disabled={form.processing || bloque}
                                    onClick={() => clic(a.cle)}
                                    className={`rounded-xl px-4 py-2 text-sm font-bold transition disabled:cursor-not-allowed disabled:opacity-50 ${
                                        secondaire
                                            ? 'border border-[#FDBA74] bg-white text-[#9A3412] hover:bg-[#FFF7ED]'
                                            : 'bg-[#0369A1] text-white hover:bg-[#0284C7]'
                                    }`}
                                >
                                    {titreBouton(a.cle, a.titre)}
                                </button>
                            );
                        })}
                    </div>

                    {circuit.actions.some((a) => a.cle === 'envoyer') && circuit.champsManquants.length > 0 ? (
                        <p className="text-sm text-[#9A3412]">Avant d'envoyer, complétez : {circuit.champsManquants.join(', ')}.</p>
                    ) : null}

                    {/* Panneau : renvoyer avec commentaire */}
                    {panneau === 'renvoyer' ? (
                        <div className="flex flex-col gap-2 rounded-xl border border-[#FDBA74] bg-[#FFF7ED] p-3">
                            <label htmlFor="commentaire" className="text-sm font-bold text-[#7C2D12]">
                                Ce qui doit être corrigé
                            </label>
                            <textarea
                                id="commentaire"
                                rows={3}
                                value={form.data.commentaire}
                                onChange={(e) => form.setData('commentaire', e.target.value)}
                                className="rounded-lg border border-[#FDBA74] bg-white p-2 text-sm"
                                placeholder="Ex. : préciser la durée de conservation des bulletins de paie."
                            />
                            <p className="text-xs text-[#9A3412]">
                                N'écrivez pas de données personnelles (noms de patients, de salariés…) dans le commentaire.
                            </p>
                            <div>
                                <button
                                    type="button"
                                    disabled={form.processing}
                                    onClick={() => envoyer('renvoyer')}
                                    className="rounded-xl bg-[#C2410C] px-4 py-2 text-sm font-bold text-white disabled:opacity-50"
                                >
                                    Renvoyer la fiche
                                </button>
                            </div>
                        </div>
                    ) : null}

                    {/* Panneau : confirmer la signature */}
                    {panneau === 'valider' ? (
                        <div className="flex flex-col gap-2 rounded-xl border border-[#86EFAC] bg-[#F0FDF4] p-3">
                            <p className="text-sm text-[#14532D]">
                                En validant, vous <strong>signez la version {version}</strong> de cette fiche en tant que responsable du
                                traitement. Votre nom et la date seront inscrits dans l'historique.
                            </p>
                            <div>
                                <button
                                    type="button"
                                    disabled={form.processing}
                                    onClick={() => envoyer('valider')}
                                    className="rounded-xl bg-[#15803D] px-4 py-2 text-sm font-bold text-white disabled:opacity-50"
                                >
                                    Je valide et je signe
                                </button>
                            </div>
                        </div>
                    ) : null}

                    {/* Panneau : ouvrir une nouvelle version (cahier §3.1) */}
                    {panneau === 'rouvrir' ? (
                        <div className="flex flex-col gap-2 rounded-xl border border-[#FDBA74] bg-[#FFF7ED] p-3" data-test="panneau-rouvrir">
                            <p className="text-sm text-[#7C2D12]">
                                La fiche repassera en brouillon (version {version + 1}). Si le changement est substantiel, un engagement
                                de conformité sera préparé à la signature.
                            </p>
                            <label htmlFor="type_modification" className="text-sm font-bold text-[#7C2D12]">
                                Type de modification
                            </label>
                            <select
                                id="type_modification"
                                value={form.data.type_modification}
                                onChange={(e) => form.setData('type_modification', e.target.value)}
                                className="rounded-lg border border-[#FDBA74] bg-white p-2 text-sm"
                            >
                                <option value="">Choisir…</option>
                                {circuit.typesModification.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                            <label htmlFor="motif" className="text-sm font-bold text-[#7C2D12]">
                                Motif
                            </label>
                            <textarea
                                id="motif"
                                rows={2}
                                value={form.data.commentaire}
                                onChange={(e) => form.setData('commentaire', e.target.value)}
                                className="rounded-lg border border-[#FDBA74] bg-white p-2 text-sm"
                                placeholder="Ex. : ajout de caméras sur le parking."
                            />
                            <div>
                                <button
                                    type="button"
                                    disabled={form.processing}
                                    onClick={() => envoyer('rouvrir')}
                                    className="rounded-xl bg-[#C2410C] px-4 py-2 text-sm font-bold text-white disabled:opacity-50"
                                >
                                    Ouvrir la version {version + 1}
                                </button>
                            </div>
                        </div>
                    ) : null}

                    {form.errors.action ? <p className="text-sm font-semibold text-[#B91C1C]">{form.errors.action}</p> : null}
                    {form.errors.type_modification ? (
                        <p className="text-sm font-semibold text-[#B91C1C]">{form.errors.type_modification}</p>
                    ) : null}
                    {form.errors.commentaire ? <p className="text-sm font-semibold text-[#B91C1C]">{form.errors.commentaire}</p> : null}
                </div>
            ) : (
                <p className="text-sm text-[#3B5470]">Aucune action à faire de votre part sur cette fiche pour le moment.</p>
            )}

            {/* L'historique */}
            <div className="flex flex-col gap-2">
                <h3 className="font-mono text-xs font-semibold tracking-wider text-[#0284C7]">HISTORIQUE</h3>
                {circuit.historique.length === 0 ? (
                    <p className="text-sm text-[#7A8CA3]">Pas encore d'action sur cette fiche.</p>
                ) : (
                    <ul className="flex flex-col gap-2">
                        {circuit.historique.map((h) => (
                            <li key={h.id} className="border-l-2 border-[#BAE6FD] pl-3 text-sm">
                                <div>
                                    <span className="font-bold">{h.libelle}</span> <span className="text-[#3B5470]">par {h.auteur}</span>
                                </div>
                                <div className="font-mono text-xs text-[#7A8CA3]">
                                    {h.date} · v{h.version}
                                </div>
                                {h.commentaire ? <p className="mt-1 rounded-lg bg-[#FFF7ED] p-2 text-[#7C2D12]">« {h.commentaire} »</p> : null}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </section>
    );
}