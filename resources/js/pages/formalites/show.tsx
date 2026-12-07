import { Head, Link, useForm } from '@inertiajs/react';
import { AlertTriangle, Check, Circle, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type Delai = { etat: 'en_cours' | 'alerte' | 'depasse'; jours: number; echeance: string } | null;
type Option = { value: string; label: string };
type Action = 'deposer' | 'accuser' | 'proroger' | 'decider';

type Props = {
    slug: string;
    dossier: {
        id: number;
        objet: string;
        regime: string;
        article: string;
        nomDecision: string;
        categorie: string;
        statut: string;
        statutLibelle: string;
        modeDepot: string | null;
        referenceApdp: string | null;
        numeroDecision: string | null;
        echeance: string | null;
        delai: Delai;
    };
    fiches: { id: number; nom: string; versionDossier: number; versionActuelle: number }[];
    suivi: { etape: string; libelle: string; date: string; note: string | null; auteur: string | null }[];
    actions: Action[];
    modesDepot: Option[];
};

/** Le texte des boutons. */
const BOUTONS: Record<Action, string> = {
    deposer: 'Enregistrer le dépôt',
    accuser: "Enregistrer l'accusé de réception",
    proroger: 'Enregistrer une prorogation',
    decider: 'Enregistrer la décision',
};

/** Les étapes à venir, affichées en gris dans la ligne du temps. */
const A_VENIR: Record<string, string[]> = {
    en_preparation: ["Dépôt à l'APDP", 'Accusé de réception', "Décision de l'APDP"],
    depose: ['Accusé de réception', "Décision de l'APDP"],
    accuse: ["Décision de l'APDP"],
    proroge: ["Décision de l'APDP"],
};

/** La couleur du statut : les mêmes que dans la liste des dossiers. */
const COULEURS: Record<string, string> = {
    en_preparation: 'bg-gray-100 text-gray-700',
    depose: 'bg-blue-100 text-blue-800',
    accuse: 'bg-blue-100 text-blue-800',
    proroge: 'bg-blue-100 text-blue-800',
    accorde: 'bg-green-100 text-green-800',
    refuse: 'bg-red-100 text-red-800',
};

const aujourdhui = () => new Date().toISOString().slice(0, 10);

/** Le formulaire d'une étape : les champs changent selon l'action. */
function FormulaireEtape({ base, action, modesDepot, nomDecision, fermer }: {
    base: string;
    action: Action;
    modesDepot: Option[];
    nomDecision: string;
    fermer: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        action,
        date: aujourdhui(),
        mode_depot: '',
        reference_apdp: '',
        decision: '',
        numero_decision: '',
        note: '',
    });

    const envoyer = (e: React.FormEvent) => {
        e.preventDefault();
        post(`${base}/etape`, { preserveScroll: true, onSuccess: fermer });
    };

    const champSelect = 'border-input bg-background h-9 w-full rounded-md border px-3 text-sm';

    return (
        <form onSubmit={envoyer} className="flex flex-col gap-4 rounded-lg border bg-gray-50 p-4">
            <p className="font-medium">{BOUTONS[action]}</p>

            <div className="grid gap-1">
                <Label htmlFor="date">Date</Label>
                <Input id="date" type="date" max={aujourdhui()} value={data.date} onChange={(e) => setData('date', e.target.value)} />
                <InputError message={errors.date} />
            </div>

            {action === 'deposer' && (
                <div className="grid gap-1">
                    <Label htmlFor="mode_depot">Mode de dépôt</Label>
                    <select id="mode_depot" className={champSelect} value={data.mode_depot} onChange={(e) => setData('mode_depot', e.target.value)}>
                        <option value="">Choisir…</option>
                        {modesDepot.map((m) => (
                            <option key={m.value} value={m.value}>{m.label}</option>
                        ))}
                    </select>
                    <InputError message={errors.mode_depot} />
                </div>
            )}

            {action === 'accuser' && (
                <div className="grid gap-1">
                    <Label htmlFor="reference_apdp">Référence donnée par l'APDP</Label>
                    <Input id="reference_apdp" maxLength={100} value={data.reference_apdp} onChange={(e) => setData('reference_apdp', e.target.value)} />
                    <InputError message={errors.reference_apdp} />
                </div>
            )}

            {action === 'decider' && (
                <>
                    <div className="grid gap-1">
                        <Label htmlFor="decision">Décision de l'APDP</Label>
                        <select id="decision" className={champSelect} value={data.decision} onChange={(e) => setData('decision', e.target.value)}>
                            <option value="">Choisir…</option>
                            <option value="favorable">Favorable</option>
                            <option value="defavorable">Défavorable</option>
                        </select>
                        <InputError message={errors.decision} />
                    </div>

                    {data.decision === 'favorable' && (
                        <div className="grid gap-1">
                            <Label htmlFor="numero_decision">Numéro du {nomDecision.toLowerCase()}</Label>
                            <Input id="numero_decision" maxLength={100} value={data.numero_decision} onChange={(e) => setData('numero_decision', e.target.value)} />
                            <InputError message={errors.numero_decision} />
                        </div>
                    )}
                </>
            )}

            {action === 'proroger' && (
                <p className="text-muted-foreground text-sm">
                    L'APDP a prolongé son délai de 30 jours (art. 412). Cette étape n'est possible qu'une fois.
                </p>
            )}

            <div className="grid gap-1">
                <Label htmlFor="note">Note (facultatif)</Label>
                <textarea id="note" rows={2} maxLength={1000} className="border-input bg-background rounded-md border px-3 py-2 text-sm" value={data.note} onChange={(e) => setData('note', e.target.value)} />
                <InputError message={errors.note} />
            </div>

            <InputError message={errors.action} />

            <div className="flex gap-2">
                <Button type="submit" disabled={processing}>Enregistrer</Button>
                <Button type="button" variant="ghost" onClick={fermer}>Annuler</Button>
            </div>
        </form>
    );
}

export default function FormaliteShow({ slug, dossier, fiches, suivi, actions, modesDepot }: Props) {
    const base = `/${slug}/formalites/${dossier.id}`;
    const [ouverte, setOuverte] = useState<Action | null>(null);
    const aVenir = A_VENIR[dossier.statut] ?? [];

    return (
        <>
            <Head title={dossier.objet} />

            <div className="grid gap-6 p-4 md:p-6 lg:grid-cols-[1fr_340px]">
                <div className="flex flex-col gap-6">
                    {/* En-tête */}
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">{dossier.objet}</h1>
                            <Badge variant="outline" className={COULEURS[dossier.statut] ?? ''}>
                                {dossier.statutLibelle}
                            </Badge>
                        </div>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {dossier.categorie} · {dossier.regime} ({dossier.article})
                            {dossier.modeDepot && ` · ${dossier.modeDepot}`}
                            {dossier.referenceApdp && ` · Réf. APDP ${dossier.referenceApdp}`}
                        </p>
                    </div>

                    {/* Délai de l'art. 412 */}
                    {dossier.delai && (
                        <div
                            className={`rounded-md border p-3 text-sm ${
                                dossier.delai.etat === 'depasse'
                                    ? 'border-red-200 bg-red-50 text-red-900'
                                    : dossier.delai.etat === 'alerte'
                                      ? 'border-amber-200 bg-amber-50 text-amber-900'
                                      : 'border-blue-200 bg-blue-50 text-blue-900'
                            }`}
                        >
                            {dossier.delai.etat === 'depasse' ? (
                                <span className="flex gap-2">
                                    <AlertTriangle className="size-4 shrink-0" />
                                    Le délai de réponse de l'APDP a expiré le {dossier.delai.echeance}. Son silence ne vaut
                                    pas accord : relancez l'APDP. Le traitement ne doit pas démarrer.
                                </span>
                            ) : (
                                <>
                                    Décision attendue au plus tard le <strong>{dossier.delai.echeance}</strong>, dans{' '}
                                    {dossier.delai.jours} jour{dossier.delai.jours > 1 ? 's' : ''} (art. 412).
                                </>
                            )}
                        </div>
                    )}

                    {/* La décision enregistrée */}
                    {dossier.statut === 'accorde' && (
                        <div className="rounded-md border border-green-200 bg-green-50 p-3 text-sm text-green-900">
                            {dossier.nomDecision} n° <strong>{dossier.numeroDecision}</strong> enregistré(e).
                        </div>
                    )}

                    {/* Le refus : ce qu'il faut faire */}
                    {dossier.statut === 'refuse' && (
                        <div className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-900">
                            L'APDP a refusé ce dossier : le traitement ne doit pas démarrer. Après correction, ses fiches
                            peuvent entrer dans un{' '}
                            <Link href={`/${slug}/formalites/nouveau`} className="font-medium underline">
                                nouveau dossier
                            </Link>
                            .
                        </div>
                    )}

                    {/* Le suivi façon colis */}
                    <section>
                        <h2 className="mb-3 font-semibold">Suivi du dossier</h2>
                        <ol className="relative ml-3 border-l">
                            {suivi.map((s, i) => (
                                <li key={i} className="mb-5 ml-5">
                                    <span
                                        className={`absolute -left-3 flex size-6 items-center justify-center rounded-full text-white ${
                                            s.etape === 'refuse' ? 'bg-red-600' : 'bg-green-600'
                                        }`}
                                    >
                                        {s.etape === 'refuse' ? <X className="size-3.5" /> : <Check className="size-3.5" />}
                                    </span>
                                    <p className="font-medium">{s.libelle}</p>
                                    <p className="text-muted-foreground text-sm">
                                        {s.date}
                                        {s.auteur && ` · ${s.auteur}`}
                                    </p>
                                    {s.note && <p className="mt-1 text-sm">{s.note}</p>}
                                </li>
                            ))}

                            {aVenir.map((libelle) => (
                                <li key={libelle} className="mb-5 ml-5">
                                    <span className="bg-background absolute -left-3 flex size-6 items-center justify-center rounded-full border">
                                        <Circle className="text-muted-foreground size-3" />
                                    </span>
                                    <p className="text-muted-foreground">{libelle}</p>
                                </li>
                            ))}
                        </ol>
                    </section>
                </div>

                {/* Colonne de droite */}
                <aside className="flex flex-col gap-6">
                    {actions.length > 0 && (
                        <section className="flex flex-col gap-2">
                            <h2 className="font-semibold">Étape suivante</h2>
                            {ouverte ? (
                                <FormulaireEtape
                                    base={base}
                                    action={ouverte}
                                    modesDepot={modesDepot}
                                    nomDecision={dossier.nomDecision}
                                    fermer={() => setOuverte(null)}
                                />
                            ) : (
                                actions.map((a) => (
                                    <Button key={a} variant={a === 'proroger' ? 'outline' : 'default'} onClick={() => setOuverte(a)}>
                                        {BOUTONS[a]}
                                    </Button>
                                ))
                            )}
                        </section>
                    )}

                    <section>
                        <h2 className="mb-2 font-semibold">Fiches du dossier ({fiches.length})</h2>
                        <ul className="flex flex-col gap-2">
                            {fiches.map((f) => (
                                <li key={f.id} className="rounded-md border p-3 text-sm">
                                    <Link href={`/${slug}/registre/${f.id}`} className="font-medium hover:underline">
                                        {f.nom}
                                    </Link>
                                    <p className="text-muted-foreground">Version {f.versionDossier} dans le dossier</p>
                                    {f.versionActuelle > f.versionDossier && (
                                        <p className="mt-1 text-amber-700">
                                            Fiche modifiée depuis (version {f.versionActuelle}) : vérifiez si l'APDP doit être informée.
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                </aside>
            </div>
        </>
    );
}

FormaliteShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Formalités APDP', href: `/${props.slug}/formalites` },
        { title: props.dossier.objet, href: `/${props.slug}/formalites/${props.dossier.id}` },
    ],
});