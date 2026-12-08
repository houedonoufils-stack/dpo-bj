import { Head, Link, useForm } from '@inertiajs/react';
import { AlertTriangle, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type CompteARebours = { etat: 'en_cours' | 'alerte' | 'depasse' | 'notifiee'; heures: number; echeance: string } | null;

type Violation = {
    id: number;
    titre: string;
    decouverteLe: string;
    statut: 'ouverte' | 'cloturee';
    niveauRisque: string | null;
    nbFiches: number;
    compteARebours: CompteARebours;
};

type Props = {
    slug: string;
    moduleActif: boolean;
    violations: Violation[];
    fiches: { id: number; nom: string }[];
    maintenant: string;
};

/** Le compte à rebours de 72 h, en clair (cahier §3.9). */
export function BadgeCompteARebours({ c }: { c: CompteARebours }) {
    if (!c) {
        return null;
    }

    if (c.etat === 'notifiee') {
        return <span className="text-sm text-green-700">APDP notifiée</span>;
    }

    if (c.etat === 'depasse') {
        return (
            <span className="text-sm font-medium text-red-700">
                72 h dépassées depuis le {c.echeance} : notifiez l'APDP sans délai
            </span>
        );
    }

    return (
        <span className={`text-sm ${c.etat === 'alerte' ? 'font-medium text-amber-700' : 'text-muted-foreground'}`}>
            Notifier l'APDP avant le {c.echeance} (encore {c.heures} h)
        </span>
    );
}

/** Le formulaire de déclaration rapide : un titre et l'heure de découverte suffisent. */
function DeclarationRapide({ slug, fiches, maintenant, fermer }: { slug: string; fiches: Props['fiches']; maintenant: string; fermer: () => void }) {
    const { data, setData, post, processing, errors } = useForm({
        titre: '',
        decouverte_le: maintenant,
        description: '',
        fiches: [] as number[],
    });

    const basculer = (id: number) =>
        setData('fiches', data.fiches.includes(id) ? data.fiches.filter((f) => f !== id) : [...data.fiches, id]);

    const envoyer = (e: React.FormEvent) => {
        e.preventDefault();
        post(`/${slug}/violations`);
    };

    return (
        <form onSubmit={envoyer} className="flex flex-col gap-4 rounded-lg border border-red-200 bg-red-50/40 p-4">
            <p className="font-semibold">Déclarer une violation</p>

            <div className="grid gap-1">
                <Label htmlFor="titre">Que s'est-il passé ?</Label>
                <Input
                    id="titre"
                    maxLength={200}
                    placeholder="Exemple : ordinateur portable volé, e-mail envoyé au mauvais destinataire…"
                    value={data.titre}
                    onChange={(e) => setData('titre', e.target.value)}
                    autoFocus
                />
                <InputError message={errors.titre} />
            </div>

            <div className="grid gap-1 sm:max-w-xs">
                <Label htmlFor="decouverte_le">Découverte le (heure du Bénin)</Label>
                <Input
                    id="decouverte_le"
                    type="datetime-local"
                    max={maintenant}
                    value={data.decouverte_le}
                    onChange={(e) => setData('decouverte_le', e.target.value)}
                />
                <InputError message={errors.decouverte_le} />
            </div>

            <div className="grid gap-1">
                <Label htmlFor="description">Détails (facultatif)</Label>
                <textarea
                    id="description"
                    rows={3}
                    maxLength={5000}
                    className="border-input bg-background rounded-md border px-3 py-2 text-sm"
                    value={data.description}
                    onChange={(e) => setData('description', e.target.value)}
                />
                <InputError message={errors.description} />
            </div>

            {fiches.length > 0 && (
                <details className="text-sm">
                    <summary className="cursor-pointer font-medium">Traitements touchés (facultatif)</summary>
                    <ul className="mt-2 flex max-h-48 flex-col gap-1 overflow-y-auto">
                        {fiches.map((f) => (
                            <li key={f.id}>
                                <label className="flex items-center gap-2">
                                    <input type="checkbox" className="size-4" checked={data.fiches.includes(f.id)} onChange={() => basculer(f.id)} />
                                    {f.nom}
                                </label>
                            </li>
                        ))}
                    </ul>
                </details>
            )}

            <p className="text-muted-foreground text-xs">
                La qualification (données et personnes touchées, risque) se complète ensuite. Le DPO est prévenu tout de suite.
            </p>

            <div className="flex gap-2">
                <Button type="submit" disabled={processing} className="bg-red-700 hover:bg-red-800">
                    Déclarer
                </Button>
                <Button type="button" variant="ghost" onClick={fermer}>
                    Annuler
                </Button>
            </div>
        </form>
    );
}

export default function ViolationsIndex({ slug, moduleActif, violations, fiches, maintenant }: Props) {
    const [ouvert, setOuvert] = useState(false);
    const ouvertes = violations.filter((v) => v.statut === 'ouverte');
    const cloturees = violations.filter((v) => v.statut === 'cloturee');

    return (
        <>
            <Head title="Violations de données" />

            <div className="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">Violations de données</h1>
                        <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                            Le registre des incidents touchant des données personnelles. Une violation doit être notifiée
                            sans délai à l'APDP et, si besoin, aux personnes concernées (art. 427).
                        </p>
                    </div>

                    {moduleActif && !ouvert && (
                        <Button onClick={() => setOuvert(true)} className="bg-red-700 hover:bg-red-800">
                            <ShieldAlert className="mr-1 size-4" />
                            Déclarer une violation
                        </Button>
                    )}
                </div>

                {/* Le module n'est pas dans l'offre (page Tarifs) */}
                {!moduleActif && (
                    <div className="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                        <p className="font-semibold">La gestion des incidents de violation de données fait partie de l'offre Pro.</p>
                        <p>
                            Registre des violations, compte à rebours de 72 h, notification à l'APDP et aux personnes,
                            alerte immédiate du DPO.
                        </p>
                        <Link href={`/organisations/${slug}/abonnement`} className="font-medium underline">
                            Voir les offres
                        </Link>
                    </div>
                )}

                {moduleActif && ouvert && <DeclarationRapide slug={slug} fiches={fiches} maintenant={maintenant} fermer={() => setOuvert(false)} />}

                {moduleActif && violations.length === 0 && !ouvert && (
                    <p className="text-muted-foreground rounded-lg border border-dashed p-8 text-center text-sm">
                        Aucune violation déclarée.
                    </p>
                )}

                {ouvertes.length > 0 && (
                    <section className="flex flex-col gap-3">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <AlertTriangle className="size-4 text-red-700" />
                            En cours ({ouvertes.length})
                        </h2>
                        {ouvertes.map((v) => (
                            <LigneViolation key={v.id} slug={slug} v={v} />
                        ))}
                    </section>
                )}

                {cloturees.length > 0 && (
                    <details className="rounded-lg border p-4">
                        <summary className="cursor-pointer font-semibold">Clôturées ({cloturees.length})</summary>
                        <div className="mt-3 flex flex-col gap-3">
                            {cloturees.map((v) => (
                                <LigneViolation key={v.id} slug={slug} v={v} />
                            ))}
                        </div>
                    </details>
                )}
            </div>
        </>
    );
}

function LigneViolation({ slug, v }: { slug: string; v: Violation }) {
    return (
        <Link href={`/${slug}/violations/${v.id}`} className="hover:bg-muted/50 flex flex-col gap-1 rounded-lg border bg-white p-4 transition">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <span className="font-medium">{v.titre}</span>
                <Badge variant="outline" className={v.statut === 'ouverte' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700'}>
                    {v.statut === 'ouverte' ? 'En cours' : 'Clôturée'}
                </Badge>
            </div>
            <div className="text-muted-foreground flex flex-wrap gap-x-4 text-sm">
                <span>Découverte le {v.decouverteLe}</span>
                {v.niveauRisque ? <span>{v.niveauRisque}</span> : <span className="text-amber-700">À qualifier</span>}
                <span>
                    {v.nbFiches} traitement{v.nbFiches > 1 ? 's' : ''} touché{v.nbFiches > 1 ? 's' : ''}
                </span>
            </div>
            <BadgeCompteARebours c={v.compteARebours} />
        </Link>
    );
}

ViolationsIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Violations de données', href: `/${props.slug}/violations` },
    ],
});