import { Link } from '@inertiajs/react';
import { FileSearch } from 'lucide-react';

export type AnalyseImpactFiche = {
    manquante: boolean;
    statut: 'en_cours' | 'terminee' | null;
    aReexaminer: boolean;
    lien: string;
} | null;

/** L'état de l'analyse d'impact de la fiche (cahier §3.8). Rien si l'offre n'a pas le module, ou si rien n'est à signaler. */
export default function AipdFiche({ analyse }: { analyse: AnalyseImpactFiche }) {
    if (!analyse || (!analyse.manquante && !analyse.statut)) {
        return null;
    }

    const [classe, texte] = analyse.aReexaminer
        ? ['border-amber-200 bg-amber-50 text-amber-900', "Analyse d'impact à réexaminer."]
        : analyse.statut === 'terminee'
          ? ['border-green-200 bg-green-50 text-green-900', "Analyse d'impact terminée."]
          : analyse.statut === 'en_cours'
            ? ['border-blue-200 bg-blue-50 text-blue-900', "Analyse d'impact en cours."]
            : ['border-amber-200 bg-amber-50 text-amber-900', "AIPD requise mais absente : données sensibles ou vidéosurveillance (art. 428)."];

    return (
        <section className={`flex gap-3 rounded-lg border p-4 text-sm ${classe}`}>
            <FileSearch className="mt-0.5 size-5 shrink-0" />
            <div className="flex flex-col gap-1">
                <p>{texte}</p>
                <Link href={analyse.lien} className="font-medium underline">
                    {analyse.statut ? "Voir l'analyse d'impact" : 'Ouvrir une analyse d\'impact'}
                </Link>
            </div>
        </section>
    );
}