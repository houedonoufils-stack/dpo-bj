export type Engagement = {
    id: number;
    type: string;
    motif: string | null;
    versions: string;
    statut: string;
    brouillon: boolean;
    changements: { champ: string; libelle: string; avant: string; apres: string; substantiel: boolean }[];
    tache: { responsable: string; echeance: string | null; enRetard: boolean; terminee: boolean } | null;
};

/** Les engagements de conformité de la fiche (cahier §3.1). */
export default function EngagementsFiche({ engagements }: { engagements: Engagement[] }) {
    if (engagements.length === 0) {
        return null;
    }

    return (
        <section className="flex flex-col gap-4 rounded-[20px] border border-[#FDBA74] bg-white p-5 text-[#0C2A43]" data-test="engagements">
            <div>
                <div className="font-mono text-xs font-semibold text-[#C2410C]">ENGAGEMENT DE CONFORMITÉ</div>
                <p className="mt-1 text-xs text-[#7A8CA3]">
                    Préparé automatiquement après une modification substantielle. Le formulaire officiel de l'APDP sera généré à
                    partir de ce brouillon.
                </p>
            </div>

            {engagements.map((e) => (
                <div key={e.id} className="flex flex-col gap-3 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] p-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="font-bold">
                            {e.type} · {e.versions}
                        </span>
                        <span
                            className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${
                                e.brouillon ? 'bg-[#FED7AA] text-[#7C2D12]' : 'bg-[#DCFCE7] text-[#166534]'
                            }`}
                        >
                            {e.statut}
                        </span>
                    </div>

                    {e.motif ? <p className="text-sm text-[#7C2D12]">Motif : {e.motif}</p> : null}

                    <ul className="flex flex-col gap-1.5 text-sm">
                        {e.changements.map((c) => (
                            <li key={c.champ} className={c.substantiel ? '' : 'opacity-60'}>
                                <span className="font-semibold">{c.libelle}</span>
                                {c.substantiel ? (
                                    <span className="ml-1 rounded bg-[#C2410C] px-1 font-mono text-[10px] font-bold text-white">substantiel</span>
                                ) : null}
                                <div className="text-xs">
                                    <span className="text-[#991B1B] line-through">{c.avant}</span> →{' '}
                                    <span className="text-[#14532D]">{c.apres}</span>
                                </div>
                            </li>
                        ))}
                    </ul>

                    {e.tache ? (
                        <p className={`text-sm font-semibold ${e.tache.enRetard ? 'text-[#B91C1C]' : 'text-[#3B5470]'}`}>
                            {e.tache.terminee
                                ? 'Tâche terminée.'
                                : `À déposer par ${e.tache.responsable}${e.tache.echeance ? ` avant le ${e.tache.echeance}` : ''}${
                                      e.tache.enRetard ? ' : en retard' : ''
                                  }.`}
                        </p>
                    ) : null}
                </div>
            ))}
        </section>
    );
}