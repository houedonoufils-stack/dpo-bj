import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, FileSearch } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';


type Analyse = {
    id: number;
    fiche: string;
    statut: 'en_cours' | 'terminee';
    aReexaminer: boolean;
    reexamenLe: string | null;
    creeeLe: string;
};

type Props = {
    slug: string;
    moduleActif: boolean;
    aipds: Analyse[];
    fiches: { id: number; nom: string; manquante: boolean; aipdEnCours: number | null }[];
    peutGerer: boolean;
};

const champ = 'border-input bg-background h-9 rounded-md border px-3 text-sm';

/** Le formulaire pour ouvrir une AIPD sur n'importe quelle fiche. */
function OuvrirAipd({ slug, fiches }: { slug: string; fiches: Props['fiches'] }) {
    const { data, setData, post, processing, errors } = useForm({ traitement_id: '' });

    const envoyer = (e: React.FormEvent) => {
        e.preventDefault();
        post(`/${slug}/analyses-impact`);
    };

    return (
        <form onSubmit={envoyer} className="flex flex-wrap items-end gap-2">
            <div className="grid gap-1">
                <label htmlFor="traitement_id" className="text-sm font-medium">
                    Analyser une fiche du registre
                </label>
                <select id="traitement_id" className={champ} value={data.traitement_id} onChange={(e) => setData('traitement_id', e.target.value)}>
                    <option value="">Choisir une fiche…</option>
                    {fiches.map((f) => (
                        <option key={f.id} value={f.id}>
                            {f.nom}
                        </option>
                    ))}
                </select>
                <InputError message={errors.traitement_id} />
            </div>
            <Button type="submit" disabled={processing || !data.traitement_id}>
                Ouvrir l'analyse d'impact
            </Button>
        </form>
    );
}

function LigneAipd({ slug, a }: { slug: string; a: Analyse }) {
    return (
        <Link href={`/${slug}/analyses-impact/${a.id}`} className="hover:bg-muted/50 flex flex-col gap-1 rounded-lg border bg-white p-4 transition">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <span className="font-medium">{a.fiche}</span>
                <div className="flex gap-2">
                    {a.aReexaminer && (
                        <Badge variant="outline" className="bg-amber-100 text-amber-800">
                            À réexaminer
                        </Badge>
                    )}
                    <Badge variant="outline" className={a.statut === 'terminee' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'}>
                        {a.statut === 'terminee' ? 'Terminée' : 'En cours'}
                    </Badge>
                </div>
            </div>
            <span className="text-muted-foreground text-sm">
                Ouverte le {a.creeeLe}
                {a.reexamenLe && ` · réexamen prévu le ${a.reexamenLe}`}
            </span>
        </Link>
    );
}

export default function AipdIndex({ slug, moduleActif, aipds, fiches, peutGerer }: Props) {
    const manquantes = fiches.filter((f) => f.manquante);
    const enCours = aipds.filter((a) => a.statut === 'en_cours');
    const terminees = aipds.filter((a) => a.statut === 'terminee');

    const ouvrir = (id: number) => router.post(`/${slug}/analyses-impact`, { traitement_id: id });
    const erreurs = usePage().props.errors as Record<string, string>;

    return (
        <>
            <Head title="Audit et analyse d'impact" />

            <div className="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Audit et analyse d'impact</h1>
                    <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                        L'analyse d'impact (AIPD) est obligatoire quand un traitement présente un risque élevé pour les
                        personnes (art. 428). Si un risque reste élevé après les mesures, l'APDP doit être consultée
                        avant de démarrer (art. 429).
                    </p>
                </div>

                {/* Le module n'est pas dans l'offre (page Tarifs) */}
                {!moduleActif && (
                    <div className="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                        <p className="font-semibold">L'audit et l'analyse d'impact font partie de l'offre Pro.</p>
                        <p>
                            Déclencheurs de l'art. 428, check-list de protection dès la conception, grille gravité ×
                            vraisemblance, plan d'action, avis du DPO et consultation préalable de l'APDP.
                        </p>
                        <Link href={`/organisations/${slug}/abonnement`} className="font-medium underline">
                            Voir les offres
                        </Link>
                    </div>
                )}

                {erreurs.traitement_id && (
                    <p className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-900">{erreurs.traitement_id}</p>
                )}

                {/* Les fiches qui semblent demander une AIPD (§3.12 « AIPD manquantes ») */}
                {moduleActif && manquantes.length > 0 && (
                    <section className="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <h2 className="flex items-center gap-2 font-semibold text-amber-900">
                            <AlertTriangle className="size-4" />
                            AIPD manquantes ({manquantes.length})
                        </h2>
                        <p className="text-sm text-amber-900">
                            Ces fiches contiennent des données sensibles ou de la vidéosurveillance, sans analyse d'impact
                            terminée. Le DPO juge si une AIPD est requise.
                        </p>
                        <ul className="flex flex-col gap-1">
                            {manquantes.map((f) => (
                                <li key={f.id} className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <span>{f.nom}</span>
                                                                        {f.aipdEnCours ? (
                                        <Button size="sm" variant="outline" asChild>
                                            <Link href={`/${slug}/analyses-impact/${f.aipdEnCours}`}>Continuer l'AIPD</Link>
                                        </Button>
                                    ) : (
                                        peutGerer && (
                                            <Button size="sm" variant="outline" onClick={() => ouvrir(f.id)}>
                                                Ouvrir l'AIPD
                                            </Button>
                                        )
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {moduleActif && peutGerer && fiches.length > 0 && <OuvrirAipd slug={slug} fiches={fiches} />}

                {moduleActif && aipds.length === 0 && (
                    <div className="flex flex-col items-center gap-2 rounded-lg border border-dashed p-8 text-center">
                        <FileSearch className="text-muted-foreground size-8" />
                        <p className="text-muted-foreground text-sm">Aucune analyse d'impact pour l'instant.</p>
                    </div>
                )}

                {enCours.length > 0 && (
                    <section className="flex flex-col gap-3">
                        <h2 className="font-semibold">En cours ({enCours.length})</h2>
                        {enCours.map((a) => (
                            <LigneAipd key={a.id} slug={slug} a={a} />
                        ))}
                    </section>
                )}

                {terminees.length > 0 && (
                    <section className="flex flex-col gap-3">
                        <h2 className="font-semibold">Terminées ({terminees.length})</h2>
                        {terminees.map((a) => (
                            <LigneAipd key={a.id} slug={slug} a={a} />
                        ))}
                    </section>
                )}
            </div>
        </>
    );
}

AipdIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: "Audit et analyse d'impact", href: `/${props.slug}/analyses-impact` },
    ],
});