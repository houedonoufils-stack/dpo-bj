import { Head, useForm } from '@inertiajs/react';
import { AlertTriangle, Check, Circle } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { BadgeCompteARebours } from './index';

type Option = { value: string; label: string };
type CompteARebours = { etat: 'en_cours' | 'alerte' | 'depasse' | 'notifiee'; heures: number; echeance: string } | null;

type Props = {
    slug: string;
    violation: {
        id: number;
        titre: string;
        description: string | null;
        statut: 'ouverte' | 'cloturee';
        decouverteLe: string;
        survenueLe: string | null;
        nature: string | null;
        niveauRisque: string | null;
        categoriesDonnees: string | null;
        donneesSensibles: boolean;
        categoriesPersonnes: string | null;
        nbPersonnes: number | null;
        consequences: string | null;
        mesuresCorrectives: string | null;
        retourExperience: string | null;
        notifieeApdpLe: string | null;
        referenceApdp: string | null;
        notifieePersonnesLe: string | null;
        dispense: string | null;
        justificationDispense: string | null;
    };
    compteARebours: CompteARebours;
    personnesAInformer: boolean;
    manques: string[];
    modeles: { apdp: string; personnes: string };
    fiches: { id: number; nom: string }[];
    chronologie: { id: number; type: string; libelle: string; le: string; texte: string | null; auteur: string | null }[];
    peutGerer: boolean;
    natures: Option[];
    niveauxRisque: Option[];
    dispenses: Option[];
    maintenant: string;
};

const champ = 'border-input bg-background w-full rounded-md border px-3 py-2 text-sm';
const libelle = (liste: Option[], v: string | null) => liste.find((o) => o.value === v)?.label ?? '—';

/** Les champs d'un formulaire d'action : du texte ou une case à cocher. */
type Valeurs = Record<string, string | boolean>;

/** Un petit formulaire d'action : envoie { action, ...champs } à /action. */
function useAction(base: string, action: string, valeurs: Valeurs) {
    const form = useForm<Valeurs>({ action, ...valeurs });
    const envoyer = (e: React.FormEvent) => {
        e.preventDefault();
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

function Ligne({ label, valeur }: { label: string; valeur: React.ReactNode }) {
    return (
        <div className="grid gap-0.5 text-sm sm:grid-cols-[200px_1fr]">
            <span className="text-muted-foreground">{label}</span>
            <span className="whitespace-pre-line">{valeur || '—'}</span>
        </div>
    );
}

// ---------- Les formulaires ----------

function FormQualification({ base, p }: { base: string; p: Props }) {
    const v = p.violation;
    const f = useAction(base, 'qualifier', {
        nature: v.nature ?? '',
        niveau_risque: v.niveauRisque ?? '',
        survenue_le: '',
        categories_donnees: v.categoriesDonnees ?? '',
        donnees_sensibles: v.donneesSensibles,
        categories_personnes: v.categoriesPersonnes ?? '',
        nb_personnes: v.nbPersonnes?.toString() ?? '',
        consequences: v.consequences ?? '',
    });

    return (
        <form onSubmit={f.envoyer} className="flex flex-col gap-3">
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="grid gap-1">
                    <Label htmlFor="nature">Nature</Label>
                    <select id="nature" className={champ} value={f.data.nature as string} onChange={(e) => f.setData('nature', e.target.value)}>
                        <option value="">Choisir…</option>
                        {p.natures.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                    </select>
                    <InputError message={f.errors.nature} />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor="niveau_risque">Risque pour les personnes</Label>
                    <select id="niveau_risque" className={champ} value={f.data.niveau_risque as string} onChange={(e) => f.setData('niveau_risque', e.target.value)}>
                        <option value="">Choisir…</option>
                        {p.niveauxRisque.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                    </select>
                    <InputError message={f.errors.niveau_risque} />
                </div>
            </div>

            <div className="grid gap-1 sm:max-w-xs">
                <Label htmlFor="survenue_le">Survenue le (si connu)</Label>
                <Input id="survenue_le" type="datetime-local" max={p.maintenant} value={f.data.survenue_le as string} onChange={(e) => f.setData('survenue_le', e.target.value)} />
                <InputError message={f.errors.survenue_le} />
            </div>

            <div className="grid gap-1">
                <Label htmlFor="categories_donnees">Données touchées</Label>
                <textarea id="categories_donnees" rows={2} className={champ} value={f.data.categories_donnees as string} onChange={(e) => f.setData('categories_donnees', e.target.value)} />
            </div>
            <label className="flex items-center gap-2 text-sm">
                <input type="checkbox" className="size-4" checked={f.data.donnees_sensibles as boolean} onChange={(e) => f.setData('donnees_sensibles', e.target.checked)} />
                Des données sensibles sont touchées (santé, biométrie, opinions…)
            </label>

            <div className="grid gap-3 sm:grid-cols-[1fr_160px]">
                <div className="grid gap-1">
                    <Label htmlFor="categories_personnes">Personnes touchées</Label>
                    <Input id="categories_personnes" placeholder="Clients, patients, salariés…" value={f.data.categories_personnes as string} onChange={(e) => f.setData('categories_personnes', e.target.value)} />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor="nb_personnes">Nombre (environ)</Label>
                    <Input id="nb_personnes" type="number" min={0} value={f.data.nb_personnes as string} onChange={(e) => f.setData('nb_personnes', e.target.value)} />
                </div>
            </div>

            <div className="grid gap-1">
                <Label htmlFor="consequences">Conséquences possibles pour les personnes</Label>
                <textarea id="consequences" rows={2} className={champ} value={f.data.consequences as string} onChange={(e) => f.setData('consequences', e.target.value)} />
            </div>

            <Button type="submit" disabled={f.processing} className="self-start">Enregistrer la qualification</Button>
        </form>
    );
}

function FormMesure({ base }: { base: string }) {
    const f = useAction(base, 'mesure', { mesure: '' });
    return (
        <form onSubmit={(e) => { f.envoyer(e); f.reset('mesure'); }} className="flex flex-col gap-2">
            <textarea rows={2} className={champ} placeholder="Exemple : mots de passe changés, accès coupé, sauvegarde restaurée…" value={f.data.mesure as string} onChange={(e) => f.setData('mesure', e.target.value)} />
            <InputError message={f.errors.mesure} />
            <Button type="submit" variant="outline" disabled={f.processing} className="self-start">Ajouter la mesure</Button>
        </form>
    );
}

function FormNotifierApdp({ base, maintenant }: { base: string; maintenant: string }) {
    const f = useAction(base, 'notifier_apdp', { date: maintenant, reference_apdp: '' });
    return (
        <form onSubmit={f.envoyer} className="flex flex-col gap-2">
            <Label htmlFor="date_apdp">Notifiée à l'APDP le</Label>
            <Input id="date_apdp" type="datetime-local" max={maintenant} value={f.data.date as string} onChange={(e) => f.setData('date', e.target.value)} />
            <InputError message={f.errors.date} />
            <Label htmlFor="reference_apdp">Référence APDP (si donnée)</Label>
            <Input id="reference_apdp" maxLength={100} value={f.data.reference_apdp as string} onChange={(e) => f.setData('reference_apdp', e.target.value)} />
            <Button type="submit" disabled={f.processing}>Enregistrer la notification</Button>
        </form>
    );
}

function FormPersonnes({ base, p }: { base: string; p: Props }) {
    const informer = useAction(base, 'notifier_personnes', { date: p.maintenant });
    const dispenser = useAction(base, 'dispenser', { dispense_personnes: '', justification_dispense: '' });

    return (
        <div className="flex flex-col gap-4">
            <form onSubmit={informer.envoyer} className="flex flex-col gap-2">
                <Label htmlFor="date_personnes">Personnes informées le</Label>
                <Input id="date_personnes" type="datetime-local" max={p.maintenant} value={informer.data.date as string} onChange={(e) => informer.setData('date', e.target.value)} />
                <InputError message={informer.errors.date} />
                <Button type="submit" disabled={informer.processing}>Enregistrer l'information</Button>
            </form>

            <details className="text-sm">
                <summary className="cursor-pointer font-medium">Ou : cas de dispense (art. 427)</summary>
                <form onSubmit={dispenser.envoyer} className="mt-2 flex flex-col gap-2">
                    <select className={champ} value={dispenser.data.dispense_personnes as string} onChange={(e) => dispenser.setData('dispense_personnes', e.target.value)}>
                        <option value="">Choisir le cas…</option>
                        {p.dispenses.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                    </select>
                    <InputError message={dispenser.errors.dispense_personnes} />
                    <textarea rows={3} className={champ} placeholder="Justification (archivée comme preuve)" value={dispenser.data.justification_dispense as string} onChange={(e) => dispenser.setData('justification_dispense', e.target.value)} />
                    <InputError message={dispenser.errors.justification_dispense} />
                    <Button type="submit" variant="outline" disabled={dispenser.processing}>Enregistrer la dispense</Button>
                </form>
            </details>
        </div>
    );
}

function FormCloture({ base, manques }: { base: string; manques: string[] }) {
    const f = useAction(base, 'cloturer', { retour_experience: '' });

    if (manques.length > 0) {
        return (
            <div className="text-sm">
                <p className="mb-1">Avant de clôturer :</p>
                <ul className="list-disc pl-5 text-amber-800">
                    {manques.map((m) => <li key={m}>{m}</li>)}
                </ul>
            </div>
        );
    }

    return (
        <form onSubmit={f.envoyer} className="flex flex-col gap-2">
            <Label htmlFor="retour_experience">Retour d'expérience</Label>
            <textarea id="retour_experience" rows={3} className={champ} placeholder="Ce qu'on change pour éviter que ça recommence" value={f.data.retour_experience as string} onChange={(e) => f.setData('retour_experience', e.target.value)} />
            <InputError message={f.errors.retour_experience} />
            <InputError message={f.errors.cloture} />
            <Button type="submit" disabled={f.processing}>Clôturer la violation</Button>
        </form>
    );
}

/** Un modèle de texte, repliable, avec un bouton pour le copier. */
function Modele({ titre, texte }: { titre: string; texte: string }) {
    const [copie, setCopie] = useState(false);

    const copier = async () => {
        try {
            await navigator.clipboard.writeText(texte);
            setCopie(true);
            setTimeout(() => setCopie(false), 2000);
        } catch {
            setCopie(false);
        }
    };

    return (
        <details className="rounded-md border bg-gray-50 p-3 text-sm">
            <summary className="cursor-pointer font-medium">{titre}</summary>
            <textarea readOnly rows={14} className={`${champ} mt-2 font-mono text-xs`} value={texte} />
            <Button type="button" variant="outline" className="mt-2" onClick={copier}>
                {copie ? 'Copié ✓' : 'Copier le texte'}
            </Button>
        </details>
    );
}

// ---------- La page ----------

export default function ViolationShow(p: Props) {
    const { slug, violation: v, compteARebours: c } = p;
    const base = `/${slug}/violations/${v.id}`;

    return (
        <>
            <Head title={v.titre} />

            <div className="grid gap-6 p-4 md:p-6 lg:grid-cols-[1fr_360px]">
                <div className="flex flex-col gap-5">
                    {/* En-tête */}
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">{v.titre}</h1>
                            <Badge variant="outline" className={v.statut === 'ouverte' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700'}>
                                {v.statut === 'ouverte' ? 'En cours' : 'Clôturée'}
                            </Badge>
                        </div>
                        <p className="text-muted-foreground mt-1 text-sm">Découverte le {v.decouverteLe}</p>
                    </div>

                    {/* Le compte à rebours de 72 h (§3.9) */}
                    {c && c.etat !== 'notifiee' && (
                        <div className={`flex gap-2 rounded-md border p-3 text-sm ${c.etat === 'depasse' ? 'border-red-200 bg-red-50 text-red-900' : c.etat === 'alerte' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-blue-200 bg-blue-50 text-blue-900'}`}>
                            <AlertTriangle className="size-4 shrink-0" />
                            <BadgeCompteARebours c={c} />
                        </div>
                    )}

                    {p.personnesAInformer && (
                        <p className="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                            Risque élevé : les personnes concernées doivent être informées sans délai, sauf cas de dispense justifié (art. 427).
                        </p>
                    )}

                    {/* Qualification */}
                    <Bloc titre="Qualification">
                        {p.peutGerer ? (
                            <FormQualification base={base} p={p} />
                        ) : (
                            <div className="flex flex-col gap-2">
                                <Ligne label="Nature" valeur={libelle(p.natures, v.nature)} />
                                <Ligne label="Risque" valeur={libelle(p.niveauxRisque, v.niveauRisque)} />
                                <Ligne label="Survenue le" valeur={v.survenueLe} />
                                <Ligne label="Données touchées" valeur={v.categoriesDonnees} />
                                <Ligne label="Données sensibles" valeur={v.donneesSensibles ? 'Oui' : 'Non'} />
                                <Ligne label="Personnes touchées" valeur={v.categoriesPersonnes && `${v.categoriesPersonnes}${v.nbPersonnes ? ` (environ ${v.nbPersonnes})` : ''}`} />
                                <Ligne label="Conséquences" valeur={v.consequences} />
                            </div>
                        )}
                    </Bloc>

                    {/* Mesures correctives */}
                    <Bloc titre="Mesures correctives">
                        <p className="text-sm whitespace-pre-line">{v.mesuresCorrectives || 'Aucune mesure enregistrée.'}</p>
                        {p.peutGerer && <FormMesure base={base} />}
                    </Bloc>

                    {v.retourExperience && (
                        <Bloc titre="Retour d'expérience">
                            <p className="text-sm whitespace-pre-line">{v.retourExperience}</p>
                        </Bloc>
                    )}

                    {/* Chronologie horodatée (§3.9) */}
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
                            {v.statut === 'ouverte' && (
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

                {/* Colonne de droite : les notifications et la clôture */}
                <aside className="flex flex-col gap-4">
                    <Bloc titre="Notification à l'APDP">
                        {v.notifieeApdpLe ? (
                            <p className="text-sm text-green-800">
                                Notifiée le {v.notifieeApdpLe}
                                {v.referenceApdp && ` · Réf. ${v.referenceApdp}`}
                            </p>
                                                ) : p.peutGerer ? (
                            <>
                                <Modele titre="Modèle de notification à l'APDP" texte={p.modeles.apdp} />
                                <FormNotifierApdp base={base} maintenant={p.maintenant} />
                            </>
                        ) : (
                            <p className="text-sm text-amber-800">Pas encore notifiée.</p>
                        )}
                    </Bloc>

                    <Bloc titre="Personnes concernées">
                        {v.notifieePersonnesLe ? (
                            <p className="text-sm text-green-800">Informées le {v.notifieePersonnesLe}</p>
                        ) : v.dispense ? (
                            <div className="text-sm">
                                <p className="font-medium">Dispense : {v.dispense}</p>
                                <p className="text-muted-foreground whitespace-pre-line">{v.justificationDispense}</p>
                            </div>
                                                ) : p.peutGerer ? (
                            <>
                                <Modele titre="Modèle d'information des personnes" texte={p.modeles.personnes} />
                                <FormPersonnes base={base} p={p} />
                            </>
                        ) : (
                            <p className="text-muted-foreground text-sm">Pas encore traité.</p>
                        )}
                    </Bloc>

                    <Bloc titre={`Traitements touchés (${p.fiches.length})`}>
                        {p.fiches.length === 0 ? (
                            <p className="text-muted-foreground text-sm">Aucun indiqué.</p>
                        ) : (
                            <ul className="flex flex-col gap-1 text-sm">
                                {p.fiches.map((f) => (
                                    <li key={f.id}>
                                        <a href={`/${slug}/registre/${f.id}`} className="hover:underline">{f.nom}</a>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Bloc>

                    {p.peutGerer && (
                        <Bloc titre="Clôture">
                            <FormCloture base={base} manques={p.manques} />
                        </Bloc>
                    )}
                </aside>
            </div>
        </>
    );
}

ViolationShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Violations de données', href: `/${props.slug}/violations` },
        { title: props.violation.titre, href: `/${props.slug}/violations/${props.violation.id}` },
    ],
});