import { Head, router, useForm } from '@inertiajs/react';
import { GraduationCap, PlayCircle, ShieldCheck, Trash2, Users } from 'lucide-react';
import SensibilisationController from '@/actions/App/Http/Controllers/SensibilisationController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type Ligne = {
    id: number;
    personne: string;
    service: string | null;
    theme: string;
    mode: string;
    le: string;
    duree_heures: string | null;
    preuve: string | null;
    valide: boolean;
};

type Indicateur = {
    effectif: number | null;
    sensibilisees: number;
    taux: number | null;
    validite_mois: number | null;
};

type Lien = { titre: string; url: string; description?: string };

type Props = {
    slug: string;
    moduleActif: boolean;
    peutGerer: boolean;
    indicateur: Indicateur | null;
    sensibilisations: Ligne[];
    themes: Record<string, string>;
    modes: Record<string, string>;
    ressources: Lien[];
    videos: Record<string, Lien[]>;
    academie: string;
};

type Valeurs = Record<string, string>;

const MODULES: Record<string, string> = {
    registre: 'Registre des traitements',
    formalites: 'Formalités APDP',
    violations: 'Violations de données',
    audit_analyse_impact: "Analyses d'impact (AIPD)",
    injonctions: 'Contrôles et procédures APDP',
    rapport_annuel: 'Rapport annuel',
    formation: 'Formation protection données',
};

const classeSelect =
    'border-input bg-background h-9 w-full rounded-md border px-3 text-sm shadow-xs';

export default function SensibilisationIndex(props: Props) {
    const { slug, moduleActif, peutGerer, indicateur, sensibilisations, themes, modes, ressources, videos, academie } = props;
    const url = SensibilisationController.action.url(slug);

    const ajout = useForm<Valeurs>({
        action: 'ajouter',
        personne: '',
        service: '',
        theme: '',
        mode: '',
        le: '',
        duree_heures: '',
        preuve: '',
    });

    const effectif = useForm<Valeurs>({
        action: 'effectif',
        effectif: indicateur?.effectif ? String(indicateur.effectif) : '',
    });

    const ajouter = (e: React.FormEvent) => {
        e.preventDefault();
        ajout.post(url, {
            preserveScroll: true,
            onSuccess: () => ajout.reset('personne', 'service', 'preuve'),
        });
    };

    const enregistrerEffectif = (e: React.FormEvent) => {
        e.preventDefault();
        effectif.post(url, { preserveScroll: true });
    };

    const supprimer = (ligne: Ligne) => {
        router.post(url, { action: 'supprimer', id: ligne.id }, { preserveScroll: true });
    };

    const aujourdhui = new Date().toISOString().slice(0, 10);
    const modulesVideos = Object.keys(videos).filter((m) => (videos[m] ?? []).length > 0);

    return (
        <>
            <Head title="Formation protection données" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Formation à la protection des données personnelles"
                    description="Suivi des personnes de votre organisation formées à la protection des données."
                />

                {/* La différence avec l'Académie */}
                <div className="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950 dark:text-blue-100">
                    <GraduationCap className="mt-0.5 size-5 shrink-0" />
                    <p>
                        Cette page sert à <strong>noter les personnes de votre organisation</strong> qui ont été
                        sensibilisées. Vous cherchez une formation à suivre ?{' '}
                        <a href={academie} className="font-medium underline">
                            Voir l'Académie dpo.bj
                        </a>
                        .
                    </p>
                </div>

                {!moduleActif && (
                    <div className="rounded-lg border p-6 text-sm">
                        <p className="font-medium">Ce module est compris dans les offres Avancé et Pro.</p>
                        <p className="text-muted-foreground mt-1">
                            Il permet de suivre les personnes sensibilisées et d'afficher le pourcentage de votre
                            personnel formé.{' '}
                            <a href="/tarifs" className="underline">
                                Voir les offres
                            </a>
                        </p>
                    </div>
                )}

                {moduleActif && indicateur && (
                    <>
                        {/* L'indicateur */}
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="rounded-lg border p-5">
                                <div className="text-muted-foreground flex items-center gap-2 text-sm">
                                    <ShieldCheck className="size-4" /> Personnel sensibilisé
                                </div>
                                {indicateur.taux !== null ? (
                                    <>
                                        <p className="mt-2 text-3xl font-semibold">{indicateur.taux} %</p>
                                        <div className="bg-muted mt-3 h-2 rounded-full">
                                            <div
                                                className="h-2 rounded-full bg-green-600"
                                                style={{ width: `${indicateur.taux}%` }}
                                            />
                                        </div>
                                        <p className="text-muted-foreground mt-2 text-sm">
                                            {indicateur.sensibilisees} personne(s) sur {indicateur.effectif}
                                            {indicateur.validite_mois !== null &&
                                                ` (sensibilisations des ${indicateur.validite_mois} derniers mois)`}
                                        </p>
                                    </>
                                ) : (
                                    <p className="text-muted-foreground mt-2 text-sm">
                                        {indicateur.sensibilisees} personne(s) sensibilisée(s). Indiquez le nombre de
                                        personnes à sensibiliser pour voir le pourcentage.
                                    </p>
                                )}
                            </div>

                            <div className="rounded-lg border p-5">
                                <div className="text-muted-foreground flex items-center gap-2 text-sm">
                                    <Users className="size-4" /> Personnes à sensibiliser
                                </div>
                                {peutGerer ? (
                                    <form onSubmit={enregistrerEffectif} className="mt-3 flex items-end gap-2">
                                        <div className="flex-1">
                                            <Input
                                                type="number"
                                                min={1}
                                                value={effectif.data.effectif}
                                                onChange={(e) => effectif.setData('effectif', e.target.value)}
                                                placeholder="Ex. : 40"
                                            />
                                            <InputError message={effectif.errors.effectif} />
                                        </div>
                                        <Button type="submit" disabled={effectif.processing}>
                                            Enregistrer
                                        </Button>
                                    </form>
                                ) : (
                                    <p className="mt-2 text-3xl font-semibold">{indicateur.effectif ?? '—'}</p>
                                )}
                                <p className="text-muted-foreground mt-2 text-xs">
                                    Le personnel qui manipule des données personnelles.
                                </p>
                            </div>
                        </div>

                        {/* Le formulaire d'ajout */}
                        {peutGerer && (
                            <form onSubmit={ajouter} className="rounded-lg border p-5">
                                <h2 className="mb-4 font-medium">Ajouter une personne sensibilisée</h2>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="personne">Nom et prénom *</Label>
                                        <Input
                                            id="personne"
                                            maxLength={150}
                                            value={ajout.data.personne}
                                            onChange={(e) => ajout.setData('personne', e.target.value)}
                                        />
                                        <InputError message={ajout.errors.personne} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="service">Service</Label>
                                        <Input
                                            id="service"
                                            maxLength={150}
                                            value={ajout.data.service}
                                            onChange={(e) => ajout.setData('service', e.target.value)}
                                        />
                                        <InputError message={ajout.errors.service} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="theme">Thème *</Label>
                                        <select
                                            id="theme"
                                            className={classeSelect}
                                            value={ajout.data.theme}
                                            onChange={(e) => ajout.setData('theme', e.target.value)}
                                        >
                                            <option value="">Choisir…</option>
                                            {Object.entries(themes).map(([cle, libelle]) => (
                                                <option key={cle} value={cle}>
                                                    {libelle}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={ajout.errors.theme} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="mode">Mode *</Label>
                                        <select
                                            id="mode"
                                            className={classeSelect}
                                            value={ajout.data.mode}
                                            onChange={(e) => ajout.setData('mode', e.target.value)}
                                        >
                                            <option value="">Choisir…</option>
                                            {Object.entries(modes).map(([cle, libelle]) => (
                                                <option key={cle} value={cle}>
                                                    {libelle}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={ajout.errors.mode} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="le">Date *</Label>
                                        <Input
                                            id="le"
                                            type="date"
                                            max={aujourdhui}
                                            value={ajout.data.le}
                                            onChange={(e) => ajout.setData('le', e.target.value)}
                                        />
                                        <InputError message={ajout.errors.le} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="duree_heures">Durée (heures)</Label>
                                        <Input
                                            id="duree_heures"
                                            type="number"
                                            step="0.5"
                                            min="0.5"
                                            value={ajout.data.duree_heures}
                                            onChange={(e) => ajout.setData('duree_heures', e.target.value)}
                                        />
                                        <InputError message={ajout.errors.duree_heures} />
                                    </div>
                                    <div className="grid gap-1.5 md:col-span-2">
                                        <Label htmlFor="preuve">Preuve (n° d'attestation, feuille de présence…)</Label>
                                        <Input
                                            id="preuve"
                                            maxLength={150}
                                            value={ajout.data.preuve}
                                            onChange={(e) => ajout.setData('preuve', e.target.value)}
                                        />
                                        <InputError message={ajout.errors.preuve} />
                                    </div>
                                </div>
                                <div className="mt-4">
                                    <Button type="submit" disabled={ajout.processing}>
                                        Ajouter
                                    </Button>
                                </div>
                            </form>
                        )}

                        {/* La liste */}
                        <div className="rounded-lg border">
                            <h2 className="border-b p-4 font-medium">
                                Personnes sensibilisées ({sensibilisations.length})
                            </h2>
                            {sensibilisations.length === 0 ? (
                                <p className="text-muted-foreground p-4 text-sm">Aucune personne enregistrée pour le moment.</p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-sm">
                                        <thead className="text-muted-foreground text-left">
                                            <tr className="border-b">
                                                <th className="p-3 font-medium">Personne</th>
                                                <th className="p-3 font-medium">Thème</th>
                                                <th className="p-3 font-medium">Mode</th>
                                                <th className="p-3 font-medium">Date</th>
                                                <th className="p-3 font-medium">Durée</th>
                                                <th className="p-3 font-medium">Preuve</th>
                                                {peutGerer && <th className="p-3" />}
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {sensibilisations.map((s) => (
                                                <tr key={s.id} className={`border-b last:border-0 ${s.valide ? '' : 'opacity-60'}`}>
                                                    <td className="p-3">
                                                        <div className="font-medium">{s.personne}</div>
                                                        {s.service && <div className="text-muted-foreground text-xs">{s.service}</div>}
                                                    </td>
                                                    <td className="p-3">{s.theme}</td>
                                                    <td className="p-3">{s.mode}</td>
                                                    <td className="p-3 whitespace-nowrap">
                                                        {s.le}
                                                        {!s.valide && (
                                                            <div className="text-xs text-orange-600">À renouveler</div>
                                                        )}
                                                    </td>
                                                    <td className="p-3">{s.duree_heures ? `${s.duree_heures} h` : '—'}</td>
                                                    <td className="p-3">{s.preuve ?? '—'}</td>
                                                    {peutGerer && (
                                                        <td className="p-3 text-right">
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                title="Supprimer (erreur de saisie)"
                                                                onClick={() => supprimer(s)}
                                                            >
                                                                <Trash2 className="size-4" />
                                                            </Button>
                                                        </td>
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    </>
                )}

                {/* Les ressources de l'APDP */}
                <div className="rounded-lg border p-5">
                    <h2 className="font-medium">Ressources de l'APDP</h2>
                    {ressources.length === 0 ? (
                        <p className="text-muted-foreground mt-2 text-sm">Bientôt disponible.</p>
                    ) : (
                        <ul className="mt-3 space-y-2 text-sm">
                            {ressources.map((r) => (
                                <li key={r.url}>
                                    <a href={r.url} target="_blank" rel="noopener noreferrer" className="font-medium underline">
                                        {r.titre}
                                    </a>
                                    {r.description && <span className="text-muted-foreground"> — {r.description}</span>}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {/* Les vidéos tutorielles par module */}
                <div className="rounded-lg border p-5">
                    <h2 className="font-medium">Vidéos tutorielles</h2>
                    {modulesVideos.length === 0 ? (
                        <p className="text-muted-foreground mt-2 text-sm">Bientôt disponible.</p>
                    ) : (
                        <div className="mt-3 space-y-4 text-sm">
                            {modulesVideos.map((m) => (
                                <div key={m}>
                                    <p className="font-medium">{MODULES[m] ?? m}</p>
                                    <ul className="mt-1 space-y-1">
                                        {videos[m].map((v) => (
                                            <li key={v.url} className="flex items-center gap-2">
                                                <PlayCircle className="size-4 shrink-0" />
                                                <a href={v.url} target="_blank" rel="noopener noreferrer" className="underline">
                                                    {v.titre}
                                                </a>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

SensibilisationIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Formation protection données', href: SensibilisationController.index.url(props.slug) },
    ],
});