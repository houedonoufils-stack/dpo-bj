import { Head, Link, useForm } from '@inertiajs/react';
import { AlertTriangle, FileText } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Rapport = {
    id: number;
    annee: number;
    statut: 'brouillon' | 'finalise';
    echeance: string;
    finaliseLe: string | null;
    transmisLe: string | null;
};

type Props = {
    slug: string;
    moduleActif: boolean;
    rapports: Rapport[];
    aPreparer: { annee: number; echeance: string; existe: boolean } | null;
    anneeEnCours: number;
    peutGerer: boolean;
};

/** Créer le rapport d'une année (par défaut : l'année passée). */
function NouveauRapport({ slug, anneeEnCours, anneesPrises }: { slug: string; anneeEnCours: number; anneesPrises: number[] }) {
    const annees = Array.from({ length: anneeEnCours - 2017 }, (_, i) => anneeEnCours - i).filter((a) => !anneesPrises.includes(a));
    const { data, setData, post, processing, errors } = useForm({ annee: String(annees.includes(anneeEnCours - 1) ? anneeEnCours - 1 : (annees[0] ?? '')) });

    if (annees.length === 0) {
        return null;
    }

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`/${slug}/rapports-annuels`);
            }}
            className="flex flex-wrap items-end gap-2"
        >
            <div className="grid gap-1">
                <label htmlFor="annee" className="text-sm font-medium">
                    Préparer le rapport de l'année
                </label>
                <select id="annee" className="border-input bg-background h-9 rounded-md border px-3 text-sm" value={data.annee} onChange={(e) => setData('annee', e.target.value)}>
                    {annees.map((a) => (
                        <option key={a} value={a}>
                            {a}
                        </option>
                    ))}
                </select>
                <InputError message={errors.annee} />
            </div>
            <Button type="submit" disabled={processing}>
                Créer le rapport
            </Button>
        </form>
    );
}

export default function RapportsAnnuelsIndex({ slug, moduleActif, rapports, aPreparer, anneeEnCours, peutGerer }: Props) {
    const rapportAPreparer = aPreparer ? rapports.find((r) => r.annee === aPreparer.annee) : undefined;

    return (
        <>
            <Head title="Rapport annuel à l'APDP" />

            <div className="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Rapport annuel à l'APDP</h1>
                    <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                        Le bilan de l'année (art. 387) : registre, formalités, demandes des personnes, violations, analyses
                        d'impact, contrôles et mesures de sécurité. Sitael le remplit à partir de vos données ; vous
                        complétez la sécurité, les demandes et le bilan.
                    </p>
                </div>

                {/* Le module n'est pas dans l'offre (page Tarifs) */}
                {!moduleActif && (
                    <div className="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                        <p className="font-semibold">Le rapport annuel à l'APDP fait partie des offres Avancé et Pro.</p>
                        <p>Rapport généré à partir de votre registre et de vos dossiers, check-list de sécurité, export PDF.</p>
                        <Link href={`/organisations/${slug}/abonnement`} className="font-medium underline">
                            Voir les offres
                        </Link>
                    </div>
                )}

                {/* Le rapport de l'année passée à préparer */}
                {aPreparer && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <span className="flex items-center gap-2">
                            <AlertTriangle className="size-4 shrink-0" />
                            Rapport {aPreparer.annee} à finaliser et transmettre à l'APDP avant le {aPreparer.echeance}.
                        </span>
                        {rapportAPreparer && (
                            <Link href={`/${slug}/rapports-annuels/${rapportAPreparer.id}`} className="font-medium underline">
                                Ouvrir le rapport {aPreparer.annee}
                            </Link>
                        )}
                    </div>
                )}

                {moduleActif && peutGerer && <NouveauRapport slug={slug} anneeEnCours={anneeEnCours} anneesPrises={rapports.map((r) => r.annee)} />}

                {moduleActif && rapports.length === 0 && (
                    <div className="flex flex-col items-center gap-2 rounded-lg border border-dashed p-8 text-center">
                        <FileText className="text-muted-foreground size-8" />
                        <p className="text-muted-foreground text-sm">Aucun rapport annuel pour l'instant.</p>
                    </div>
                )}

                {rapports.length > 0 && (
                    <ul className="flex flex-col gap-3">
                        {rapports.map((r) => (
                            <li key={r.id}>
                                <Link href={`/${slug}/rapports-annuels/${r.id}`} className="hover:bg-muted/50 flex flex-col gap-1 rounded-lg border bg-white p-4 transition">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-medium">Rapport {r.annee}</span>
                                        <Badge
                                            variant="outline"
                                            className={r.transmisLe ? 'bg-green-100 text-green-800' : r.statut === 'finalise' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-700'}
                                        >
                                            {r.transmisLe ? 'Transmis' : r.statut === 'finalise' ? 'Finalisé' : 'Brouillon'}
                                        </Badge>
                                    </div>
                                    <span className="text-muted-foreground text-sm">
                                        {r.transmisLe
                                            ? `Transmis à l'APDP le ${r.transmisLe}`
                                            : r.finaliseLe
                                              ? `Finalisé le ${r.finaliseLe} · à transmettre avant le ${r.echeance}`
                                              : `À finaliser avant le ${r.echeance}`}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

RapportsAnnuelsIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Rapport annuel', href: `/${props.slug}/rapports-annuels` },
    ],
});