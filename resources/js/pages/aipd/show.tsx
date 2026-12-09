import { Head, Link, useForm } from '@inertiajs/react';
import { AlertTriangle, Check, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type Option = { value: string; label: string };
type Valeurs = Record<string, string | boolean | string[]>;

type Risque = {
    id: number;
    libelle: string;
    gravite: number;
    vraisemblance: number;
    mesures: string | null;
    graviteResiduelle: number | null;
    vraisemblanceResiduelle: number | null;
    eleve: boolean;
    residuelEleve: boolean;
};

type Props = {
    slug: string;
    aipd: {
        id: number;
        statut: 'en_cours' | 'terminee';
        fiche: { id: number; nom: string };
        versionFiche: number;
        versionActuelle: number;
        declencheurs: string[];
        conception: string[];
        description: string | null;
        necessite: string | null;
        consultationPersonnes: string | null;
        avisDpo: string | null;
        avisDpoLe: string | null;
        avisDpoPar: string | null;
        consultationDeposeeLe: string | null;
        consultationProrogee: boolean;
        consultationReponseLe: string | null;
        consultationReponse: string | null;
        reexamenLe: string | null;
    };
    risques: Risque[];
    actions: { id: number; libelle: string; responsable: string | null; echeance: string | null; faiteLe: string | null; enRetard: boolean }[];
    consultationRequise: boolean;
    echeanceConsultation: string | null;
    consultationDepassee: boolean;
    manques: string[];
    aReexaminer: boolean;
    peutGerer: boolean;
    peutDonnerAvis: boolean;
    listes: { declencheurs: Option[]; conception: Option[]; echelle: Option[] };
    membres: { id: number; name: string }[];
    aujourdhui: string;
};

const champ = 'border-input bg-background w-full rounded-md border px-3 py-2 text-sm';

/** Un formulaire d'action : envoie { action, ...champs } à /action. */
function useAction(base: string, action: string, valeurs: Valeurs) {
    const form = useForm<Valeurs>({ action, ...valeurs });
    const envoyer = (e?: React.FormEvent) => {
        e?.preventDefault();
        form.post(`${base}/action`, { preserveScroll: true });
    };
    return { ...form, envoyer };
}

function Bloc({ titre, children }: { titre: string; children: React.ReactNode }) {
    return (
        <section className="flex flex-col gap-3 rounded-lg border bg-white p-4">
            <h2 className="font-semibold">{titre}</h2>
            {children}
        </section>
    );
}

/** Une note de 1 à 4, en couleur. */
function Note({ g, v, eleve }: { g: number | null; v: number | null; eleve: boolean }) {
    if (g === null || v === null) {
        return <span className="text-muted-foreground text-xs">non noté</span>;
    }
    return (
        <span className={`rounded px-1.5 py-0.5 font-mono text-xs ${eleve ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'}`}>
            G{g} × V{v}
        </span>
    );
}

// ---------- 1. Le contenu exigé (§3.8) ----------

function FormContenu({ base, p }: { base: string; p: Props }) {
    const a = p.aipd;
    const f = useAction(base, 'enregistrer', {
        declencheurs: a.declencheurs,
        conception: a.conception,
        description: a.description ?? '',
        necessite: a.necessite ?? '',
        consultation_personnes: a.consultationPersonnes ?? '',
    });

    const basculer = (champListe: 'declencheurs' | 'conception', valeur: string) => {
        const liste = f.data[champListe] as string[];
        f.setData(champListe, liste.includes(valeur) ? liste.filter((x) => x !== valeur) : [...liste, valeur]);
    };

    // Des fonctions (pas des composants) : React ne recrée pas les champs à chaque frappe
    const cases = (nom: 'declencheurs' | 'conception', options: Option[]) => (
        <ul className="flex flex-col gap-2">
            {options.map((o) => (
                <li key={o.value}>
                    <label className="flex items-start gap-2 text-sm">
                        <input
                            type="checkbox"
                            className="mt-0.5 size-4"
                            disabled={!p.peutGerer}
                            checked={(f.data[nom] as string[]).includes(o.value)}
                            onChange={() => basculer(nom, o.value)}
                        />
                        {o.label}
                    </label>
                </li>
            ))}
        </ul>
    );

    const texte = (nom: string, label: string, aide?: string) => (
        <div key={nom} className="grid gap-1">
            <Label htmlFor={nom}>{label}</Label>
            {aide && <p className="text-muted-foreground text-xs">{aide}</p>}
            <textarea id={nom} rows={3} className={champ} readOnly={!p.peutGerer} value={f.data[nom] as string} onChange={(e) => f.setData(nom, e.target.value)} />
        </div>
    );

    return (
        <form onSubmit={f.envoyer} className="flex flex-col gap-5">
            <div className="flex flex-col gap-2">
                <p className="text-sm font-medium">Pourquoi une AIPD ? Déclencheurs (art. 428)</p>
                {cases('declencheurs', p.listes.declencheurs)}
            </div>

            <div className="flex flex-col gap-2">
                <p className="text-sm font-medium">Protection dès la conception et par défaut (art. 424)</p>
                {cases('conception', p.listes.conception)}
            </div>

            {texte('description', 'Description du traitement', 'Finalité, données, personnes, durée, outils.')}
            {texte('necessite', 'Nécessité et proportionnalité', 'Pourquoi ces données sont nécessaires, et pas plus.')}
            {texte('consultation_personnes', 'Consultation des personnes concernées (facultatif)')}

            {p.peutGerer && (
                <Button type="submit" disabled={f.processing} className="self-start">
                    Enregistrer
                </Button>
            )}
        </form>
    );
}

// ---------- 2. Les risques (grille gravité × vraisemblance) ----------

function FormRisque({ base, echelle }: { base: string; echelle: Option[] }) {
    const f = useAction(base, 'ajouter_risque', {
        libelle: '',
        gravite: '',
        vraisemblance: '',
        mesures: '',
        gravite_residuelle: '',
        vraisemblance_residuelle: '',
    });

    // Une fonction (pas un composant) : la liste garde sa valeur et le curseur
    const niveau = (nom: string, label: string) => (
        <div key={nom} className="grid gap-1">
            <Label htmlFor={nom} className="text-xs">
                {label}
            </Label>
            <select id={nom} className={champ} value={f.data[nom] as string} onChange={(e) => f.setData(nom, e.target.value)}>
                <option value="">—</option>
                {echelle.map((o) => (
                    <option key={o.value} value={o.value}>
                        {o.value}. {o.label}
                    </option>
                ))}
            </select>
            <InputError message={f.errors[nom]} />
        </div>
    );

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                f.post(`${base}/action`, { preserveScroll: true, onSuccess: () => f.reset() });
            }}
            className="flex flex-col gap-3 rounded-md border bg-gray-50 p-3"
        >
            <p className="text-sm font-medium">Ajouter un risque</p>
            <Input placeholder="Exemple : accès illégitime aux dossiers des patients" value={f.data.libelle as string} onChange={(e) => f.setData('libelle', e.target.value)} />
            <InputError message={f.errors.libelle} />
            <div className="grid gap-3 sm:grid-cols-2">
                {niveau('gravite', 'Gravité')}
                {niveau('vraisemblance', 'Vraisemblance')}
            </div>
            <textarea rows={2} className={champ} placeholder="Mesures qui réduisent ce risque" value={f.data.mesures as string} onChange={(e) => f.setData('mesures', e.target.value)} />
            <div className="grid gap-3 sm:grid-cols-2">
                {niveau('gravite_residuelle', 'Gravité après les mesures')}
                {niveau('vraisemblance_residuelle', 'Vraisemblance après les mesures')}
            </div>
            <Button type="submit" variant="outline" disabled={f.processing} className="self-start">
                Ajouter le risque
            </Button>
        </form>
    );
}

function ListeRisques({ base, p }: { base: string; p: Props }) {
    const supprimer = useAction(base, 'supprimer_risque', { risque_id: '' });

    if (p.risques.length === 0) {
        return <p className="text-muted-foreground text-sm">Aucun risque évalué.</p>;
    }

    return (
        <ul className="flex flex-col divide-y rounded-md border">
            {p.risques.map((r) => (
                <li key={r.id} className="flex flex-col gap-1 p-3 text-sm">
                    <div className="flex flex-wrap items-start justify-between gap-2">
                        <span className="font-medium">{r.libelle}</span>
                        {p.peutGerer && (
                            <button
                                type="button"
                                aria-label="Supprimer le risque"
                                className="text-muted-foreground hover:text-red-700"
                                onClick={() => {
                                    supprimer.transform(() => ({ action: 'supprimer_risque', risque_id: String(r.id) }));
                                    supprimer.envoyer();
                                }}
                            >
                                <Trash2 className="size-4" />
                            </button>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-muted-foreground">Avant :</span>
                        <Note g={r.gravite} v={r.vraisemblance} eleve={r.eleve} />
                        <span className="text-muted-foreground">Après les mesures :</span>
                        <Note g={r.graviteResiduelle} v={r.vraisemblanceResiduelle} eleve={r.residuelEleve} />
                    </div>
                    {r.mesures && <p className="text-muted-foreground whitespace-pre-line">{r.mesures}</p>}
                </li>
            ))}
        </ul>
    );
}

// ---------- 3. Le plan d'action ----------

function PlanAction({ base, p }: { base: string; p: Props }) {
    const ajouter = useAction(base, 'ajouter_action', { libelle: '', responsable_id: '', echeance: '' });
    const terminer = useAction(base, 'terminer_action', { action_id: '' });

    return (
        <div className="flex flex-col gap-3">
            {p.actions.length === 0 ? (
                <p className="text-muted-foreground text-sm">Aucune action prévue.</p>
            ) : (
                <ul className="flex flex-col gap-2 text-sm">
                    {p.actions.map((a) => (
                        <li key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded-md border p-2">
                            <span className={a.faiteLe ? 'text-muted-foreground line-through' : ''}>
                                {a.libelle}
                                <span className="text-muted-foreground">
                                    {a.responsable && ` · ${a.responsable}`}
                                    {a.echeance && ` · avant le ${a.echeance}`}
                                </span>
                                {a.enRetard && <span className="ml-2 font-medium text-red-700">En retard</span>}
                            </span>
                            {a.faiteLe ? (
                                <span className="text-xs text-green-700">Faite le {a.faiteLe}</span>
                            ) : (
                                p.peutGerer && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            terminer.transform(() => ({ action: 'terminer_action', action_id: String(a.id) }));
                                            terminer.envoyer();
                                        }}
                                    >
                                        <Check className="mr-1 size-3.5" /> Faite
                                    </Button>
                                )
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {p.peutGerer && (
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        ajouter.post(`${base}/action`, { preserveScroll: true, onSuccess: () => ajouter.reset() });
                    }}
                    className="grid gap-2 sm:grid-cols-[1fr_180px_150px_auto] sm:items-end"
                >
                    <Input placeholder="Nouvelle action" value={ajouter.data.libelle as string} onChange={(e) => ajouter.setData('libelle', e.target.value)} />
                    <select className={champ} value={ajouter.data.responsable_id as string} onChange={(e) => ajouter.setData('responsable_id', e.target.value)}>
                        <option value="">Responsable…</option>
                        {p.membres.map((m) => (
                            <option key={m.id} value={m.id}>
                                {m.name}
                            </option>
                        ))}
                    </select>
                    <Input type="date" min={p.aujourdhui} value={ajouter.data.echeance as string} onChange={(e) => ajouter.setData('echeance', e.target.value)} />
                    <Button type="submit" variant="outline" disabled={ajouter.processing}>
                        Ajouter
                    </Button>
                    <InputError message={ajouter.errors.libelle ?? ajouter.errors.responsable_id ?? ajouter.errors.echeance} />
                </form>
            )}
        </div>
    );
}

// ---------- Colonne de droite : avis, consultation, clôture ----------

function AvisDpo({ base, p }: { base: string; p: Props }) {
    const f = useAction(base, 'avis', { avis_dpo: p.aipd.avisDpo ?? '' });

    if (!p.peutDonnerAvis) {
        return p.aipd.avisDpo ? (
            <div className="text-sm">
                <p className="whitespace-pre-line">{p.aipd.avisDpo}</p>
                <p className="text-muted-foreground mt-1 text-xs">
                    {p.aipd.avisDpoPar} · {p.aipd.avisDpoLe}
                </p>
            </div>
        ) : (
            <p className="text-sm text-amber-800">En attente de l'avis du DPO.</p>
        );
    }

    return (
        <form onSubmit={f.envoyer} className="flex flex-col gap-2">
            <textarea rows={4} className={champ} placeholder="L'avis du DPO sur l'analyse et les mesures" value={f.data.avis_dpo as string} onChange={(e) => f.setData('avis_dpo', e.target.value)} />
            <InputError message={f.errors.avis_dpo} />
            {p.aipd.avisDpoLe && <p className="text-muted-foreground text-xs">Dernier avis le {p.aipd.avisDpoLe}</p>}
            <Button type="submit" disabled={f.processing}>
                Enregistrer l'avis
            </Button>
        </form>
    );
}

function Consultation({ base, p }: { base: string; p: Props }) {
    const a = p.aipd;
    const deposer = useAction(base, 'deposer_consultation', { date: p.aujourdhui });
    const proroger = useAction(base, 'proroger_consultation', {});
    const repondre = useAction(base, 'reponse_consultation', { date: p.aujourdhui, consultation_reponse: '' });

    return (
        <div className="flex flex-col gap-3 text-sm">
            {p.consultationRequise ? (
                <p className="text-amber-800">Un risque reste élevé après les mesures : l'APDP doit être consultée avant de démarrer (art. 429).</p>
            ) : (
                <p className="text-muted-foreground">Aucun risque résiduel élevé : pas de consultation préalable nécessaire.</p>
            )}

            {a.consultationDeposeeLe && (
                <p>
                    Déposée le {a.consultationDeposeeLe}
                    {a.consultationProrogee && ' · délai prorogé de 6 semaines'}
                    {p.echeanceConsultation && !a.consultationReponseLe && ` · réponse attendue avant le ${p.echeanceConsultation}`}
                </p>
            )}

            {p.consultationDepassee && <p className="font-medium text-red-700">Délai de réponse dépassé : relancez l'APDP.</p>}

            {a.consultationReponseLe && (
                <div>
                    <p className="font-medium text-green-800">Réponse de l'APDP du {a.consultationReponseLe}</p>
                    <p className="whitespace-pre-line">{a.consultationReponse}</p>
                </div>
            )}

            {p.peutGerer && p.consultationRequise && !a.consultationDeposeeLe && (
                <form onSubmit={deposer.envoyer} className="flex flex-col gap-2">
                    <Label htmlFor="date_depot">Consultation déposée le</Label>
                    <Input id="date_depot" type="date" max={p.aujourdhui} value={deposer.data.date as string} onChange={(e) => deposer.setData('date', e.target.value)} />
                    <InputError message={deposer.errors.date} />
                    <Button type="submit" disabled={deposer.processing}>
                        Enregistrer le dépôt
                    </Button>
                </form>
            )}

            {p.peutGerer && a.consultationDeposeeLe && !a.consultationReponseLe && (
                <>
                    {!a.consultationProrogee && (
                        <Button type="button" variant="outline" onClick={() => proroger.envoyer()} disabled={proroger.processing}>
                            L'APDP a prorogé de 6 semaines
                        </Button>
                    )}
                    <form onSubmit={repondre.envoyer} className="flex flex-col gap-2">
                        <Label htmlFor="date_reponse">Réponse écrite reçue le</Label>
                        <Input id="date_reponse" type="date" max={p.aujourdhui} value={repondre.data.date as string} onChange={(e) => repondre.setData('date', e.target.value)} />
                        <textarea rows={3} className={champ} placeholder="Résumé de la réponse de l'APDP" value={repondre.data.consultation_reponse as string} onChange={(e) => repondre.setData('consultation_reponse', e.target.value)} />
                        <InputError message={repondre.errors.date ?? repondre.errors.consultation_reponse} />
                        <Button type="submit" disabled={repondre.processing}>
                            Enregistrer la réponse
                        </Button>
                    </form>
                </>
            )}
        </div>
    );
}

function Terminer({ base, manques }: { base: string; manques: string[] }) {
    const f = useAction(base, 'terminer', {});

    if (manques.length > 0) {
        return (
            <div className="text-sm">
                <p className="mb-1">Avant de terminer :</p>
                <ul className="list-disc pl-5 text-amber-800">
                    {manques.map((m) => (
                        <li key={m}>{m}</li>
                    ))}
                </ul>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-2">
            <InputError message={f.errors.terminer} />
            <Button onClick={() => f.envoyer()} disabled={f.processing}>
                Terminer l'analyse d'impact
            </Button>
        </div>
    );
}

// ---------- La page ----------

export default function AipdShow(p: Props) {
    const { slug, aipd: a } = p;
    const base = `/${slug}/analyses-impact/${a.id}`;

    return (
        <>
            <Head title={`AIPD · ${a.fiche.nom}`} />

            <div className="grid gap-6 p-4 md:p-6 lg:grid-cols-[1fr_360px]">
                <div className="flex flex-col gap-5">
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">Analyse d'impact</h1>
                            <Badge variant="outline" className={a.statut === 'terminee' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'}>
                                {a.statut === 'terminee' ? 'Terminée' : 'En cours'}
                            </Badge>
                        </div>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Fiche :{' '}
                            <Link href={`/${slug}/registre/${a.fiche.id}`} className="underline">
                                {a.fiche.nom}
                            </Link>{' '}
                            · version {a.versionFiche} analysée
                            {a.reexamenLe && ` · réexamen prévu le ${a.reexamenLe}`}
                        </p>
                    </div>

                    {p.aReexaminer && (
                        <p className="flex gap-2 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                            <AlertTriangle className="size-4 shrink-0" />
                            {a.versionActuelle > a.versionFiche
                                ? `La fiche a changé depuis l'analyse (version ${a.versionActuelle}) : l'AIPD doit être réexaminée.`
                                : "La date de réexamen est passée : l'AIPD doit être réexaminée."}
                        </p>
                    )}

                    <Bloc titre="1. Le traitement et sa conception">
                        <FormContenu base={base} p={p} />
                    </Bloc>

                    <Bloc titre="2. Les risques (gravité × vraisemblance)">
                        <p className="text-muted-foreground text-xs">
                            Un risque est élevé (rouge) quand la gravité et la vraisemblance sont toutes deux importantes ou maximales.
                        </p>
                        <ListeRisques base={base} p={p} />
                        {p.peutGerer && <FormRisque base={base} echelle={p.listes.echelle} />}
                    </Bloc>

                    <Bloc titre="3. Le plan d'action">
                        <PlanAction base={base} p={p} />
                    </Bloc>
                </div>

                <aside className="flex flex-col gap-4">
                    <Bloc titre="Avis du DPO">
                        <AvisDpo base={base} p={p} />
                    </Bloc>

                    <Bloc titre="Consultation préalable de l'APDP">
                        <Consultation base={base} p={p} />
                    </Bloc>

                    {p.peutGerer && (
                        <Bloc titre="Terminer">
                            <Terminer base={base} manques={p.manques} />
                        </Bloc>
                    )}
                </aside>
            </div>
        </>
    );
}

AipdShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: "Audit et analyse d'impact", href: `/${props.slug}/analyses-impact` },
        { title: props.aipd.fiche.nom, href: `/${props.slug}/analyses-impact/${props.aipd.id}` },
    ],
});