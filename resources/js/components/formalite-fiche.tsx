import { Link } from '@inertiajs/react';
import { BadgeCheck, Clock, OctagonX } from 'lucide-react';

export type EtatFormalite = {
    code: 'en_regle' | 'non_autorise' | 'attente_recepisse';
    texte: string;
    dossier: { id: number; statut: string; lien: string } | null;
} | null;

const STYLES = {
    en_regle: { classe: 'border-green-200 bg-green-50 text-green-900', Icone: BadgeCheck, titre: 'En règle avec l\'APDP' },
    non_autorise: { classe: 'border-red-200 bg-red-50 text-red-900', Icone: OctagonX, titre: 'Non autorisé à démarrer' },
    attente_recepisse: { classe: 'border-amber-200 bg-amber-50 text-amber-900', Icone: Clock, titre: 'En attente de récépissé' },
};

/** L'état de la fiche face aux formalités APDP (cahier §3.2). */
export default function FormaliteFiche({ formalite }: { formalite: EtatFormalite }) {
    if (!formalite) {
        return null;
    }

    const { classe, Icone, titre } = STYLES[formalite.code];

    return (
        <section className={`flex gap-3 rounded-lg border p-4 text-sm ${classe}`}>
            <Icone className="mt-0.5 size-5 shrink-0" />
            <div className="flex flex-col gap-1">
                <p className="font-semibold">{titre}</p>
                <p>{formalite.texte}</p>
                {formalite.dossier ? (
                    <Link href={formalite.dossier.lien} className="font-medium underline">
                        Voir le dossier APDP ({formalite.dossier.statut})
                    </Link>
                ) : (
                    <p className="opacity-80">Cette fiche n'est encore dans aucun dossier APDP.</p>
                )}
            </div>
        </section>
    );
}