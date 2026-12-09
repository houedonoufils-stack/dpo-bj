import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, Circle, Download } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type Option = { value: string; label: string };

type Contenu = {
    annee: number;
    genere_le: string;
    organisation: { nom: string; dpo: string | null; membres: number };
    registre: { total: number; validees: number; sensibles: number; transferts: number; creees_dans_annee: number };
    formalites: { deposees: number; accordees: number; refusees: number; en_attente: number };
    demandes: Record<string, number>;
    securite: string[];
    commentaire: string | null;
    violations: { total: number; risque_eleve: number; notifiees_apdp: number; notifiees_72h: number; cloturees: number } | null;
    aipd: { terminees: number; en_cours: number; manquantes: number } | null;
    procedures: { total: number; par_type: { label: string; nombre: number }[]; closes: number } | null;
};

type Props = {
    slug: string;
    rapport: {
        id: number;
        annee: number;
        statut: 'brouillon' | 'finalise';
        echeance: string;
        securite: string[];
        demandes: Record<string, number>;
        commentaire: string | null;
        finaliseLe: string | null;
        finalisePar: string | null;
        transmisLe: string | null;
    };
    contenu: Contenu;
    manques: string[];
    rubriques: Record<string, string>;
    listes: { securite: Option[]; demandes: Option[] };
    peutGerer: boolean;
    peutFinaliser: boolean;
    peutMarquerTransmis: boolean;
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

/** Une ligne « libellé : nombre ». */
function Chiffre({ label, valeur }: { label: string; valeur: React.ReactNode }) {
    return (
        <div className="flex justify-between gap-4 border-b py-1.5 text-sm last:border-b-0">
            <span className="text-muted-foreground">{label}</span>
            <span className="font-medium">{valeur}</span>
        </div>
    );
}

function NonInclus() {
    return <p className="text-muted-foreground text-sm">Module non inclus dans votre offre : ces informations ne sont pas suivies dans Sitael.</p>;
}

/** La saisie de l'organisation : sécurité, demandes, bilan (un seul formulaire). */
function FormSaisie({ base, p }: { base: string; p: Props }) {
    const { data, setData, post, processing, errors } = useForm<{ action: string; securite: string[]; demandes: Record<string, string>; commentaire: string }>({
        action: 'enregistrer',
        securite: p.rapport.securite,
        demandes: Object.fromEntries(p.listes.demandes.map((d) => [d.value, String(p.rapport.demandes[d.value] ?? 0)])),
        commentaire: p.rapport.commentaire ?? '',
    });

    const basculer = (valeur: string) =>
        setData('securite', data.securite.includes(valeur) ? data.securite.filter((x) => x !== valeur) : [...data.securite, valeur]);

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`${base}/action`, { preserveScroll: true });
            }}
            className="flex flex-col gap-5"
        >
            <div className="flex flex-col gap-2">
                <p className="text-sm font-medium">{p.rubriques.demandes}</p>
                <p className="text-muted-foreground text-xs">Nombre de demandes reçues dans l'année, par type.</p>
                <div className="grid gap-3 sm:grid-cols-2">
                    {p.listes.demandes.map((d) => (
                        <div key={d.value} className="grid gap-1">
                            <Label htmlFor={`demande_${d.value}`} className="text-xs">
                                {d.label}
                            </Label>
                            <Input
                                id={`demande_${d.value}`}
                                type="number"
                                min={0}
                                value={data.demandes[d.value]}
                                onChange={(e) => setData('demandes', { ...data.demandes, [d.value]: e.target.value })}
                            />
                        </div>
                    ))}
                </div>
            </div>

            <div className="flex flex-col gap-2">
                <p className="text-sm font-medium">{p.rubriques.securite}</p>
                <p className="text-muted-foreground text-xs">Cochez les mesures en place (art. 387 et 426).</p>
                <ul className="flex flex-col gap-2">
                    {p.listes.securite.map((s) => (
                        <li key={s.value}>
                            <label className="flex items-start gap-2 text-sm">
                                <input type="checkbox" className="mt-0.5 size-4" checked={data.securite.includes(s.value)} onChange={() => basculer(s.value)} />
                                {s.label}
                            </label>
                        </li>
                    ))}
                </ul>
            </div>

            <div className="grid gap-1">
                <Label htmlFor="commentaire">{p.rubriques.commentaire}</Label>
                <textarea
                    id="commentaire"
                    rows={5}
                    className={champ}
                    placeholder="Ce qui a été fait cette année, et les actions prévues pour l'année prochaine"
                    value={data.commentaire}
                    onChange={(e) => setData('commentaire', e.target.value)}
                />
                <InputError message={errors.commentaire} />
            </div>

            <Button type="submit" disabled={processing} className="self-start">
                Enregistrer
            </Button>
        </form>
    );
}

function Finaliser({ base, manques }: { base: string; manques: string[] }) {
    const { post, processing, errors } = useForm({ action: 'finaliser' });

    if (manques.length > 0) {
        return (
            <div className="text-sm">
                <p className="mb-1">Avant de finaliser :</p>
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
            <p className="text-muted-foreground text-xs">Une fois finalisé, le rapport est figé : il ne change plus, même si le registre évolue.</p>
                <InputError message={(errors as Record<string, string>).finaliser} />
            <Button onClick={() => post(`${base}/action`, { preserveScroll: true })} disabled={processing}>
                Finaliser le rapport
            </Button>
        </div>
    );
}

function Transmis({ base, aujourdhui }: { base: string; aujourdhui: string }) {
    const { data, setData, post, processing, errors } = useForm({ action: 'transmis', date: aujourdhui });

    return (
        <form
            onSubmit={(e) => {
                e.preventDefault();
                post(`${base}/action`, { preserveScroll: true });
            }}
            className="flex flex-col gap-2"
        >
            <Label htmlFor="date_transmis">Envoyé à l'APDP le</Label>
            <Input id="date_transmis" type="date" max={aujourdhui} value={data.date} onChange={(e) => setData('date', e.target.value)} />
            <InputError message={errors.date} />
            <Button type="submit" disabled={processing}>
                Enregistrer l'envoi
            </Button>
        </form>
    );
}

export default function RapportAnnuelShow(p: Props) {
    const { slug, rapport: r, contenu: c, rubriques: t } = p;
    const base = `/${slug}/rapports-annuels/${r.id}`;
    const libelleDemande = (cle: string) => p.listes.demandes.find((d) => d.value === cle)?.label ?? cle;
    const totalDemandes = Object.values(c.demandes ?? {}).reduce((a, b) => a + Number(b), 0);

    return (
        <>
            <Head title={`Rapport annuel ${r.annee}`} />

            <div className="grid gap-6 p-4 md:p-6 lg:grid-cols-[1fr_340px]">
                <div className="flex flex-col gap-5">
                    {/* En-tête */}
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">Rapport annuel {r.annee}</h1>
                            <Badge variant="outline" className={r.transmisLe ? 'bg-green-100 text-green-800' : r.statut === 'finalise' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-700'}>
                                {r.transmisLe ? 'Transmis' : r.statut === 'finalise' ? 'Finalisé' : 'Brouillon'}
                            </Badge>
                        </div>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {r.statut === 'finalise'
                                ? `Finalisé le ${r.finaliseLe}${r.finalisePar ? ` par ${r.finalisePar}` : ''} : chiffres figés.`
                                : `Chiffres calculés le ${c.genere_le}, mis à jour à chaque ouverture tant que le rapport est un brouillon.`}
                            {' '}Échéance : {r.echeance}.
                        </p>
                    </div>

                    <Bloc titre={t.organisation}>
                        <Chiffre label="Organisation" valeur={c.organisation.nom} />
                        <Chiffre label="Délégué à la protection des données" valeur={c.organisation.dpo ?? 'Aucun DPO désigné dans Sitael'} />
                        <Chiffre label="Membres dans Sitael" valeur={c.organisation.membres} />
                    </Bloc>

                    <Bloc titre={t.registre}>
                        <Chiffre label="Fiches de traitement" valeur={c.registre.total} />
                        <Chiffre label="Fiches validées" valeur={c.registre.validees} />
                        <Chiffre label="Avec données sensibles" valeur={c.registre.sensibles} />
                        <Chiffre label="Avec transfert hors du Bénin" valeur={c.registre.transferts} />
                        <Chiffre label="Créées dans l'année" valeur={c.registre.creees_dans_annee} />
                    </Bloc>

                    <Bloc titre={t.formalites}>
                        <Chiffre label="Dossiers déposés dans l'année" valeur={c.formalites.deposees} />
                        <Chiffre label="Décisions favorables dans l'année" valeur={c.formalites.accordees} />
                        <Chiffre label="Décisions défavorables dans l'année" valeur={c.formalites.refusees} />
                        <Chiffre label="Dossiers en attente de décision" valeur={c.formalites.en_attente} />
                    </Bloc>

                    <Bloc titre={t.violations}>
                        {c.violations ? (
                            <>
                                <Chiffre label="Violations découvertes dans l'année" valeur={c.violations.total} />
                                <Chiffre label="À risque élevé" valeur={c.violations.risque_eleve} />
                                <Chiffre label="Notifiées à l'APDP" valeur={c.violations.notifiees_apdp} />
                                <Chiffre label="Notifiées dans les 72 h" valeur={c.violations.notifiees_72h} />
                                <Chiffre label="Clôturées" valeur={c.violations.cloturees} />
                            </>
                        ) : (
                            <NonInclus />
                        )}
                    </Bloc>

                    <Bloc titre={t.aipd}>
                        {c.aipd ? (
                            <>
                                <Chiffre label="Analyses d'impact terminées" valeur={c.aipd.terminees} />
                                <Chiffre label="En cours" valeur={c.aipd.en_cours} />
                                <Chiffre label="Manquantes (données sensibles ou vidéosurveillance)" valeur={c.aipd.manquantes} />
                            </>
                        ) : (
                            <NonInclus />
                        )}
                    </Bloc>

                    <Bloc titre={t.procedures}>
                        {c.procedures ? (
                            <>
                                <Chiffre label="Procédures de l'APDP reçues dans l'année" valeur={c.procedures.total} />
                                {c.procedures.par_type.map((l) => (
                                    <Chiffre key={l.label} label={`dont ${l.label.toLowerCase()}`} valeur={l.nombre} />
                                ))}
                                <Chiffre label="Closes" valeur={c.procedures.closes} />
                            </>
                        ) : (
                            <NonInclus />
                        )}
                    </Bloc>

                    {/* Ce que l'organisation saisit : en brouillon, un formulaire ; finalisé, la lecture */}
                    {p.peutGerer ? (
                        <Bloc titre="À compléter par l'organisation">
                            <FormSaisie base={base} p={p} />
                        </Bloc>
                    ) : (
                        <>
                            <Bloc titre={t.demandes}>
                                {Object.entries(c.demandes ?? {}).map(([cle, nombre]) => (
                                    <Chiffre key={cle} label={libelleDemande(cle)} valeur={nombre} />
                                ))}
                                <Chiffre label="Total" valeur={totalDemandes} />
                            </Bloc>
                            <Bloc titre={t.securite}>
                                <ul className="flex flex-col gap-1.5 text-sm">
                                    {p.listes.securite.map((s) => (
                                        <li key={s.value} className="flex items-start gap-2">
                                            {c.securite.includes(s.value) ? (
                                                <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-green-700" />
                                            ) : (
                                                <Circle className="text-muted-foreground mt-0.5 size-4 shrink-0" />
                                            )}
                                            {s.label}
                                        </li>
                                    ))}
                                </ul>
                            </Bloc>
                            <Bloc titre={t.commentaire}>
                                <p className="text-sm whitespace-pre-line">{c.commentaire || '—'}</p>
                            </Bloc>
                        </>
                    )}
                </div>

                {/* Colonne de droite */}
                <aside className="flex flex-col gap-4">
                    <Bloc titre="Télécharger">
                        <Button variant="outline" asChild>
                            <a href={`${base}/pdf`}>
                                <Download className="mr-1 size-4" />
                                Rapport {r.annee} en PDF
                            </a>
                        </Button>
                    </Bloc>

                    {p.peutFinaliser && (
                        <Bloc titre="Finaliser">
                            <Finaliser base={base} manques={p.manques} />
                        </Bloc>
                    )}

                    {r.statut === 'brouillon' && !p.peutFinaliser && (
                        <Bloc titre="Finaliser">
                            <p className="text-muted-foreground text-sm">Le responsable du traitement finalise le rapport, une fois complété.</p>
                        </Bloc>
                    )}

                    {r.transmisLe && (
                        <Bloc titre="Transmis à l'APDP">
                            <p className="text-sm text-green-800">Envoyé le {r.transmisLe}.</p>
                        </Bloc>
                    )}

                    {p.peutMarquerTransmis && (
                        <Bloc titre="Envoi à l'APDP">
                            <Transmis base={base} aujourdhui={p.aujourdhui} />
                        </Bloc>
                    )}
                </aside>
            </div>
        </>
    );
}

RapportAnnuelShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Rapport annuel', href: `/${props.slug}/rapports-annuels` },
        { title: String(props.rapport.annee), href: `/${props.slug}/rapports-annuels/${props.rapport.id}` },
    ],
});