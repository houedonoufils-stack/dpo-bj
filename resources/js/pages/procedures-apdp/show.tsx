import { Head, useForm } from '@inertiajs/react';
import { AlertTriangle, Check, Circle } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { BadgeEcheance } from './index';

type CompteARebours = { etat: 'en_cours' | 'alerte' | 'depasse'; jours: number; echeance: string } | null;

type Props = {
    slug: string;
    procedure: {
        id: number;
        type: string;
        article: string | null;
        libelleReponse: string;
        objet: string;
        referenceApdp: string | null;
        recueLe: string;
        delaiJours: number | null;
        echeance: string | null;
        reponduLe: string | null;
        reponse: string | null;
        issue: string | null;
        statut: 'en_cours' | 'repondue' | 'close';
        statutLibelle: string;
        recueLeIso: string;
    };
    compteARebours: CompteARebours;
    chronologie: { id: number; libelle: string; le: string; texte: string | null; auteur: string | null }[];
    peutGerer: boolean;
    aujourdhui: string;
};

const champ = 'border-input bg-background w-full rounded-md border px-3 py-2 text-sm';

function Bloc({ titre, children }: { titre: string; children: React.ReactNode }) {
    return (
        <section className="flex flex-col gap-3 rounded-lg border bg-white p-4">
            <h2 className="font-semibold">{titre}</h2>
            {children}
        </section>
    );
}

/** La réponse de l'organisation : mise en conformité, observations, exécution… */
function FormReponse({ base, libelle, min, aujourdhui }: { base: string; libelle: string; min: string; aujourdhui: string }) {
    const { data, setData, post, processing, errors } = useForm({ action: 'repondre', date: aujourdhui, reponse: '' });

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`${base}/action`, { preserveScroll: true });
            }}
            className="flex flex-col gap-2"
        >
            <Label htmlFor="date_reponse">{libelle} le</Label>
            <Input id="date_reponse" type="date" min={min} max={aujourdhui} value={data.date} onChange={(e) => setData('date', e.target.value)} />
            <InputError message={errors.date} />
            <textarea rows={4} className={champ} placeholder="Résumé de ce qui a été envoyé ou fait" value={data.reponse} onChange={(e) => setData('reponse', e.target.value)} />
            <InputError message={errors.reponse} />
            <Button type="submit" disabled={processing}>
                Enregistrer
            </Button>
        </form>
    );
}

/** Une note dans la chronologie (appel de l'APDP, pièce envoyée…). */
function FormNote({ base }: { base: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({ action: 'noter', note: '' });

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`${base}/action`, { preserveScroll: true, onSuccess: () => reset('note') });
            }}
            className="flex flex-col gap-2"
        >
            <textarea rows={2} className={champ} placeholder="Exemple : appel de l'APDP, pièce complémentaire envoyée…" value={data.note} onChange={(e) => setData('note', e.target.value)} />
            <InputError message={errors.note} />
            <Button type="submit" variant="outline" disabled={processing} className="self-start">
                Ajouter la note
            </Button>
        </form>
    );
}

/** Clore la procédure avec son issue. */
function FormClore({ base }: { base: string }) {
    const { data, setData, post, processing, errors } = useForm({ action: 'clore', issue: '' });

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`${base}/action`, { preserveScroll: true });
            }}
            className="flex flex-col gap-2"
        >
            <textarea rows={3} className={champ} placeholder="Issue : mise en demeure levée, décision de l'APDP, suites du contrôle…" value={data.issue} onChange={(e) => setData('issue', e.target.value)} />
            <InputError message={errors.issue} />
            <Button type="submit" variant="outline" disabled={processing}>
                Clore la procédure
            </Button>
        </form>
    );
}

export default function ProcedureApdpShow(p: Props) {
    const { slug, procedure: x, compteARebours: c } = p;
    const base = `/${slug}/controles-apdp/${x.id}`;
    const couleur = x.statut === 'close' ? 'bg-gray-100 text-gray-700' : x.statut === 'repondue' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800';

    return (
        <>
            <Head title={x.objet} />

            <div className="grid gap-6 p-4 md:p-6 lg:grid-cols-[1fr_360px]">
                <div className="flex flex-col gap-5">
                    {/* En-tête */}
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">{x.objet}</h1>
                            <Badge variant="outline" className={couleur}>
                                {x.statutLibelle}
                            </Badge>
                        </div>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {x.type}
                            {x.article && ` (${x.article})`} · reçu le {x.recueLe}
                            {x.referenceApdp && ` · Réf. ${x.referenceApdp}`}
                            {x.delaiJours && ` · délai de ${x.delaiJours} jours`}
                        </p>
                    </div>

                    {/* Le compte à rebours (§3.12) */}
                    {c && (
                        <div
                            className={`flex gap-2 rounded-md border p-3 text-sm ${
                                c.etat === 'depasse'
                                    ? 'border-red-200 bg-red-50 text-red-900'
                                    : c.etat === 'alerte'
                                      ? 'border-amber-200 bg-amber-50 text-amber-900'
                                      : 'border-blue-200 bg-blue-50 text-blue-900'
                            }`}
                        >
                            <AlertTriangle className="size-4 shrink-0" />
                            <BadgeEcheance c={c} />
                        </div>
                    )}

                    {/* La réponse et l'issue */}
                    {x.reponse && (
                        <Bloc titre={`${x.libelleReponse} le ${x.reponduLe}`}>
                            <p className="text-sm whitespace-pre-line">{x.reponse}</p>
                        </Bloc>
                    )}

                    {x.issue && (
                        <Bloc titre="Issue">
                            <p className="text-sm whitespace-pre-line">{x.issue}</p>
                        </Bloc>
                    )}

                    {/* La chronologie */}
                    <section>
                        <h2 className="mb-3 font-semibold">Chronologie</h2>
                        <ol className="relative ml-3 border-l">
                            {p.chronologie.map((e) => (
                                <li key={e.id} className="mb-5 ml-5">
                                    <span className="absolute -left-3 flex size-6 items-center justify-center rounded-full bg-gray-700 text-white">
                                        <Check className="size-3.5" />
                                    </span>
                                    <p className="font-medium">{e.libelle}</p>
                                    <p className="text-muted-foreground text-sm">
                                        {e.le}
                                        {e.auteur && ` · ${e.auteur}`}
                                    </p>
                                    {e.texte && <p className="mt-1 text-sm whitespace-pre-line">{e.texte}</p>}
                                </li>
                            ))}
                            {x.statut !== 'close' && (
                                <li className="ml-5">
                                    <span className="bg-background absolute -left-3 flex size-6 items-center justify-center rounded-full border">
                                        <Circle className="text-muted-foreground size-3" />
                                    </span>
                                    <p className="text-muted-foreground">Clôture</p>
                                </li>
                            )}
                        </ol>
                    </section>
                </div>

                {/* Colonne de droite : ce qu'il faut faire */}
                {p.peutGerer && (
                    <aside className="flex flex-col gap-4">
                        {x.statut === 'en_cours' && (
                            <Bloc titre={x.libelleReponse}>
                                <FormReponse base={base} libelle={x.libelleReponse} min={x.recueLeIso} aujourdhui={p.aujourdhui} />
                            </Bloc>
                        )}

                        <Bloc titre="Ajouter une note">
                            <FormNote base={base} />
                        </Bloc>

                        <Bloc titre="Clore">
                            <FormClore base={base} />
                        </Bloc>
                    </aside>
                )}
            </div>
        </>
    );
}

ProcedureApdpShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Contrôles et injonctions', href: `/${props.slug}/controles-apdp` },
        { title: props.procedure.objet, href: `/${props.slug}/controles-apdp/${props.procedure.id}` },
    ],
});