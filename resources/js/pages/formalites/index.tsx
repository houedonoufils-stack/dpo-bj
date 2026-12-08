import { Head, Link } from '@inertiajs/react';
import { FileCheck2, Plus } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Delai = { etat: 'en_cours' | 'alerte' | 'depasse'; jours: number; echeance: string } | null;

type Dossier = {
    id: number;
    objet: string;
    regime: string;
    categorie: string;
    statut: string;
    statutLibelle: string;
    nbFiches: number;
    deposeLe: string | null;
    delai: Delai;
};

type Props = {
    slug: string;
    dossiers: Dossier[];
    nbFichesDisponibles: number;
    peutGerer: boolean;
    formulaires: { utilises: number; max: number | null; peutCreer: boolean; message: string };
};

/** La couleur du statut : gris en préparation, bleu en cours à l'APDP, vert accordé, rouge refusé. */
const COULEURS: Record<string, string> = {
    en_preparation: 'bg-gray-100 text-gray-700',
    depose: 'bg-blue-100 text-blue-800',
    accuse: 'bg-blue-100 text-blue-800',
    proroge: 'bg-blue-100 text-blue-800',
    accorde: 'bg-green-100 text-green-800',
    refuse: 'bg-red-100 text-red-800',
};

/** Le délai de l'art. 412, en clair. */
function BadgeDelai({ delai }: { delai: Delai }) {
    if (!delai) {
        return null;
    }

    if (delai.etat === 'depasse') {
        return (
            <span className="text-sm font-medium text-red-700">
                Délai dépassé depuis le {delai.echeance} : le silence de l'APDP ne vaut pas accord, relancez.
            </span>
        );
    }

    const couleur = delai.etat === 'alerte' ? 'text-amber-700 font-medium' : 'text-muted-foreground';

    return (
        <span className={`text-sm ${couleur}`}>
            Décision attendue avant le {delai.echeance} ({delai.jours} jour{delai.jours > 1 ? 's' : ''})
        </span>
    );
}

export default function FormalitesIndex({ slug, dossiers, nbFichesDisponibles, peutGerer, formulaires }: Props) {
    const base = `/${slug}/formalites`;
    const peutCreer = peutGerer && nbFichesDisponibles > 0 && formulaires.peutCreer;

    return (
        <>
            <Head title="Formalités APDP" />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">Formalités APDP</h1>
                        <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                            Les dossiers de déclaration et d'autorisation déposés à l'APDP, et leur suivi. Après
                            l'accusé de réception, l'APDP a 60 jours pour répondre (90 si le délai est prorogé).
                        </p>
                    </div>

                    {peutCreer && (
                        <Button asChild>
                            <Link href={`${base}/nouveau`}>
                                <Plus className="mr-1 size-4" />
                                Nouveau dossier
                            </Link>
                        </Button>
                    )}
                </div>

                {/* Les formulaires APDP de l'offre (page Tarifs) */}
                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <span className="text-muted-foreground">Formulaires APDP utilisés :</span>
                    <strong>
                        {formulaires.utilises} / {formulaires.max ?? 'sans limite'}
                    </strong>
                </div>

                {peutGerer && !formulaires.peutCreer && (
                    <p className="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                        {formulaires.message}{' '}
                        <Link href={`/organisations/${slug}/abonnement`} className="font-medium underline">
                            Voir les offres
                        </Link>
                    </p>
                )}

                {peutCreer && (
                    <p className="rounded-md border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900">
                        {nbFichesDisponibles} fiche{nbFichesDisponibles > 1 ? 's' : ''} validée
                        {nbFichesDisponibles > 1 ? 's' : ''} du registre {nbFichesDisponibles > 1 ? 'ne sont' : "n'est"}{' '}
                        dans aucun dossier.
                    </p>
                )}

                {dossiers.length === 0 ? (
                    <div className="flex flex-col items-center gap-2 rounded-lg border border-dashed p-10 text-center">
                        <FileCheck2 className="text-muted-foreground size-8" />
                        <p className="font-medium">Aucun dossier pour l'instant</p>
                        <p className="text-muted-foreground max-w-md text-sm">
                            Un dossier se crée à partir des fiches validées du registre.
                            {nbFichesDisponibles === 0 && " Faites d'abord valider des fiches."}
                        </p>
                    </div>
                ) : (
                    <ul className="flex flex-col gap-3">
                        {dossiers.map((d) => (
                            <li key={d.id}>
                                <Link
                                    href={`${base}/${d.id}`}
                                    className="hover:bg-muted/50 flex flex-col gap-2 rounded-lg border p-4 transition"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-medium">{d.objet}</span>
                                        <Badge className={COULEURS[d.statut] ?? ''} variant="outline">
                                            {d.statutLibelle}
                                        </Badge>
                                    </div>

                                    <div className="text-muted-foreground flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                        <span>{d.categorie}</span>
                                        <span>{d.regime}</span>
                                        <span>
                                            {d.nbFiches} fiche{d.nbFiches > 1 ? 's' : ''}
                                        </span>
                                        {d.deposeLe && <span>Déposé le {d.deposeLe}</span>}
                                    </div>

                                    <BadgeDelai delai={d.delai} />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

FormalitesIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Formalités APDP', href: `/${props.slug}/formalites` },
    ],
});