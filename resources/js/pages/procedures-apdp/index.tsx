import { Head, Link, useForm } from '@inertiajs/react';
import { Gavel, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type CompteARebours = { etat: 'en_cours' | 'alerte' | 'depasse'; jours: number; echeance: string } | null;

type TypeProcedure = {
    value: string;
    label: string;
    delaiDefaut: number | null;
    delaiMax: number | null;
    delaiFixe: number | null;
    delaiRequis: boolean;
};

type Procedure = {
    id: number;
    type: string;
    article: string | null;
    objet: string;
    recueLe: string;
    statut: 'en_cours' | 'repondue' | 'close';
    statutLibelle: string;
    compteARebours: CompteARebours;
};

type Props = {
    slug: string;
    moduleActif: boolean;
    procedures: Procedure[];
    pouvoirs: string[];
    procedureAccueil: string | null;
    accueilRedige: boolean;
    types: TypeProcedure[];
    peutGerer: boolean;
    aujourdhui: string;
};

const champ = 'border-input bg-background w-full rounded-md border px-3 py-2 text-sm';

/** Le compte à rebours jusqu'à l'échéance (§3.12). Réutilisé sur la page d'une procédure. */
export function BadgeEcheance({ c }: { c: CompteARebours }) {
    if (!c) {
        return null;
    }

    if (c.etat === 'depasse') {
        return <span className="text-sm font-medium text-red-700">Échéance dépassée depuis le {c.echeance}</span>;
    }

    return (
        <span className={`text-sm ${c.etat === 'alerte' ? 'font-medium text-amber-700' : 'text-muted-foreground'}`}>
            Répondre avant le {c.echeance} ({c.jours === 0 ? "aujourd'hui" : `encore ${c.jours} jour${c.jours > 1 ? 's' : ''}`})
        </span>
    );
}

/** La procédure interne d'accueil : lisible par tous, modifiable par le DPO et le responsable. */
function ProcedureAccueil({ slug, texte, redige, peutGerer }: { slug: string; texte: string; redige: boolean; peutGerer: boolean }) {
    const [modifier, setModifier] = useState(false);
    const { data, setData, post, processing, errors } = useForm({ procedure_accueil: texte });

    if (!modifier) {
        return (
            <div className="flex flex-col gap-2">
                {!redige && (
                    <p className="text-xs text-amber-800">
                        Modèle proposé par Sitael : adaptez-le à votre organisation (qui accueille, qui prévenir, où sont les documents).
                    </p>
                )}
                <p className="rounded-md bg-gray-50 p-3 text-sm whitespace-pre-line">{texte}</p>
                {peutGerer && (
                    <Button variant="outline" className="self-start" onClick={() => setModifier(true)}>
                        {redige ? 'Modifier' : 'Adapter ce modèle'}
                    </Button>
                )}
            </div>
        );
    }

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`/${slug}/controles-apdp/accueil`, { preserveScroll: true, onSuccess: () => setModifier(false) });
            }}
            className="flex flex-col gap-2"
        >
            <textarea rows={12} className={champ} value={data.procedure_accueil} onChange={(e) => setData('procedure_accueil', e.target.value)} />
            <InputError message={errors.procedure_accueil} />
            <div className="flex gap-2">
                <Button type="submit" disabled={processing}>
                    Enregistrer
                </Button>
                <Button type="button" variant="ghost" onClick={() => setModifier(false)}>
                    Annuler
                </Button>
            </div>
        </form>
    );
}

/** Enregistrer un courrier ou une visite de l'APDP. Le délai suit les règles du type choisi. */
function NouvelleProcedure({ slug, types, aujourdhui, fermer }: { slug: string; types: TypeProcedure[]; aujourdhui: string; fermer: () => void }) {
    const { data, setData, post, processing, errors } = useForm({
        type: '',
        objet: '',
        reference_apdp: '',
        recue_le: aujourdhui,
        delai_jours: '',
    });

    const reglage = types.find((t) => t.value === data.type);

    const choisirType = (valeur: string) => {
        const t = types.find((x) => x.value === valeur);
        setData((d) => ({ ...d, type: valeur, delai_jours: String(t?.delaiFixe ?? t?.delaiDefaut ?? '') }));
    };

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`/${slug}/controles-apdp`);
            }}
            className="flex flex-col gap-4 rounded-lg border bg-gray-50 p-4"
        >
            <p className="font-semibold">Enregistrer un courrier ou une visite de l'APDP</p>

            <div className="grid gap-1">
                <Label htmlFor="type">Type</Label>
                <select id="type" className={champ} value={data.type} onChange={(e) => choisirType(e.target.value)}>
                    <option value="">Choisir…</option>
                    {types.map((t) => (
                        <option key={t.value} value={t.value}>
                            {t.label}
                        </option>
                    ))}
                </select>
                <InputError message={errors.type} />
            </div>

            <div className="grid gap-1">
                <Label htmlFor="objet">Ce que demande l'APDP</Label>
                <Input id="objet" maxLength={200} placeholder="Exemple : mettre à jour la notice d'information des clients" value={data.objet} onChange={(e) => setData('objet', e.target.value)} />
                <InputError message={errors.objet} />
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
                <div className="grid gap-1">
                    <Label htmlFor="reference_apdp">Référence du courrier</Label>
                    <Input id="reference_apdp" maxLength={100} value={data.reference_apdp} onChange={(e) => setData('reference_apdp', e.target.value)} />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor="recue_le">{data.type === 'controle' ? 'Date du contrôle' : 'Reçu le'}</Label>
                    <Input id="recue_le" type="date" max={aujourdhui} value={data.recue_le} onChange={(e) => setData('recue_le', e.target.value)} />
                    <InputError message={errors.recue_le} />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor="delai_jours">Délai (jours){reglage?.delaiRequis ? '' : ' — facultatif'}</Label>
                    <Input
                        id="delai_jours"
                        type="number"
                        min={1}
                        max={reglage?.delaiMax ?? undefined}
                        disabled={reglage?.delaiFixe != null}
                        value={data.delai_jours}
                        onChange={(e) => setData('delai_jours', e.target.value)}
                    />
                    <InputError message={errors.delai_jours} />
                </div>
            </div>

            {reglage?.delaiFixe != null && (
                <p className="text-muted-foreground text-xs">Délai fixé par la loi : {reglage.delaiFixe} jours pour déposer vos observations.</p>
            )}
            {reglage?.delaiMax != null && (
                <p className="text-muted-foreground text-xs">Une mise en demeure laisse {reglage.delaiMax} jours au plus : reprenez le délai écrit sur le courrier.</p>
            )}

            <div className="flex gap-2">
                <Button type="submit" disabled={processing}>
                    Enregistrer
                </Button>
                <Button type="button" variant="ghost" onClick={fermer}>
                    Annuler
                </Button>
            </div>
        </form>
    );
}

function LigneProcedure({ slug, p }: { slug: string; p: Procedure }) {
    const couleur = p.statut === 'close' ? 'bg-gray-100 text-gray-700' : p.statut === 'repondue' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800';

    return (
        <Link href={`/${slug}/controles-apdp/${p.id}`} className="hover:bg-muted/50 flex flex-col gap-1 rounded-lg border bg-white p-4 transition">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <span className="font-medium">{p.objet}</span>
                <Badge variant="outline" className={couleur}>
                    {p.statutLibelle}
                </Badge>
            </div>
            <span className="text-muted-foreground text-sm">
                {p.type}
                {p.article && ` (${p.article})`} · reçu le {p.recueLe}
            </span>
            <BadgeEcheance c={p.compteARebours} />
        </Link>
    );
}

export default function ProceduresApdpIndex(p: Props) {
    const [ouvert, setOuvert] = useState(false);
    const enCours = p.procedures.filter((x) => x.statut !== 'close');
    const closes = p.procedures.filter((x) => x.statut === 'close');

    return (
        <>
            <Head title="Contrôles et injonctions" />

            <div className="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">Contrôles et injonctions de l'APDP</h1>
                        <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                            Préparez l'accueil d'un contrôle, et suivez les mises en demeure, injonctions et procédures de
                            sanction de l'APDP jusqu'à leur clôture, avec leurs délais.
                        </p>
                    </div>

                    {p.moduleActif && p.peutGerer && !ouvert && (
                        <Button onClick={() => setOuvert(true)}>
                            <Gavel className="mr-1 size-4" />
                            Enregistrer un courrier
                        </Button>
                    )}
                </div>

                {/* Le module n'est pas dans l'offre (page Tarifs) */}
                {!p.moduleActif && (
                    <div className="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                        <p className="font-semibold">La prise en compte des injonctions de l'APDP fait partie des offres Avancé et Pro.</p>
                        <p>Préparation aux contrôles, suivi des mises en demeure et injonctions avec compte à rebours, dépôt des observations.</p>
                        <Link href={`/organisations/${p.slug}/abonnement`} className="font-medium underline">
                            Voir les offres
                        </Link>
                    </div>
                )}

                {p.moduleActif && ouvert && <NouvelleProcedure slug={p.slug} types={p.types} aujourdhui={p.aujourdhui} fermer={() => setOuvert(false)} />}

                {/* Le jour d'un contrôle (§3.12) */}
                {p.moduleActif && p.procedureAccueil !== null && (
                    <section className="flex flex-col gap-3 rounded-lg border bg-white p-4">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <ShieldCheck className="size-4" />
                            Le jour d'un contrôle
                        </h2>
                        <ul className="list-disc pl-5 text-sm">
                            {p.pouvoirs.map((pouvoir) => (
                                <li key={pouvoir}>{pouvoir}</li>
                            ))}
                        </ul>
                        <p className="text-sm font-medium">Notre procédure d'accueil</p>
                        <ProcedureAccueil slug={p.slug} texte={p.procedureAccueil} redige={p.accueilRedige} peutGerer={p.peutGerer} />
                    </section>
                )}

                {p.moduleActif && p.procedures.length === 0 && (
                    <p className="text-muted-foreground rounded-lg border border-dashed p-8 text-center text-sm">Aucune procédure de l'APDP enregistrée.</p>
                )}

                {enCours.length > 0 && (
                    <section className="flex flex-col gap-3">
                        <h2 className="font-semibold">En cours ({enCours.length})</h2>
                        {enCours.map((x) => (
                            <LigneProcedure key={x.id} slug={p.slug} p={x} />
                        ))}
                    </section>
                )}

                {closes.length > 0 && (
                    <details className="rounded-lg border p-4">
                        <summary className="cursor-pointer font-semibold">Closes ({closes.length})</summary>
                        <div className="mt-3 flex flex-col gap-3">
                            {closes.map((x) => (
                                <LigneProcedure key={x.id} slug={p.slug} p={x} />
                            ))}
                        </div>
                    </details>
                )}
            </div>
        </>
    );
}

ProceduresApdpIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Contrôles et injonctions', href: `/${props.slug}/controles-apdp` },
    ],
});