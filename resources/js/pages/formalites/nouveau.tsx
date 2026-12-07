import { Head, useForm } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';

type Option = { value: string; label: string };

type Fiche = {
    id: number;
    nom: string;
    version: number;
    regimeSuggere: string;
    categorieSuggeree: string;
};

type Props = {
    slug: string;
    fiches: Fiche[];
    regimes: Option[];
    categories: Option[];
};

export default function FormaliteNouveau({ slug, fiches, regimes, categories }: Props) {
    const base = `/${slug}/formalites`;

    const { data, setData, post, processing, errors } = useForm({
        fiches: [] as number[],
        objet: '',
        regime: '',
        categorie: '',
    });

    const choisies = fiches.filter((f) => data.fiches.includes(f.id));
    const regimesSuggeres = [...new Set(choisies.map((f) => f.regimeSuggere))];
    const libelle = (liste: Option[], valeur: string) => liste.find((o) => o.value === valeur)?.label ?? valeur;

    /** Coche ou décoche une fiche. À la 1re fiche cochée, on propose son régime et son type. */
    const basculer = (fiche: Fiche) => {
        const dejaCochee = data.fiches.includes(fiche.id);
        const liste = dejaCochee ? data.fiches.filter((id) => id !== fiche.id) : [...data.fiches, fiche.id];

        setData((d) => ({
            ...d,
            fiches: liste,
            regime: d.regime || (dejaCochee ? '' : fiche.regimeSuggere),
            categorie: d.categorie || (dejaCochee ? '' : fiche.categorieSuggeree),
            objet: d.objet || (dejaCochee ? '' : fiche.nom),
        }));
    };

    const envoyer = (e: React.FormEvent) => {
        e.preventDefault();
        post(base);
    };

    const champSelect = 'border-input bg-background h-9 w-full rounded-md border px-3 text-sm';

    return (
        <>
            <Head title="Nouveau dossier APDP" />

            <form onSubmit={envoyer} className="flex max-w-3xl flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Nouveau dossier APDP</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        Choisissez les fiches validées du registre à déclarer ensemble. Le régime et le type proposés
                        viennent des fiches : vérifiez-les avant de créer le dossier.
                    </p>
                </div>

                {/* 1. Les fiches */}
                <section className="flex flex-col gap-2">
                    <Label>1. Fiches du registre</Label>
                    <ul className="flex flex-col divide-y rounded-md border">
                        {fiches.map((f) => (
                            <li key={f.id}>
                                <label className="hover:bg-muted/50 flex cursor-pointer items-center gap-3 p-3 text-sm">
                                    <input
                                        type="checkbox"
                                        className="size-4"
                                        checked={data.fiches.includes(f.id)}
                                        onChange={() => basculer(f)}
                                    />
                                    <span className="flex-1 font-medium">{f.nom}</span>
                                    <span className="text-muted-foreground">
                                        v{f.version} · {libelle(regimes, f.regimeSuggere)}
                                    </span>
                                </label>
                            </li>
                        ))}
                    </ul>
                    <InputError message={errors.fiches} />
                </section>

                {regimesSuggeres.length > 1 && (
                    <p className="flex gap-2 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                        <AlertTriangle className="size-4 shrink-0" />
                        Les fiches choisies ne relèvent pas toutes du même régime. Un dossier n'a qu'un régime : faites
                        plutôt un dossier par régime.
                    </p>
                )}

                {/* 2. Le dossier */}
                <section className="flex flex-col gap-4">
                    <div className="grid gap-1">
                        <Label htmlFor="objet">2. Objet du dossier</Label>
                        <Input
                            id="objet"
                            maxLength={200}
                            placeholder="Exemple : Vidéosurveillance du siège"
                            value={data.objet}
                            onChange={(e) => setData('objet', e.target.value)}
                        />
                        <InputError message={errors.objet} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <Label htmlFor="regime">3. Régime</Label>
                            <select id="regime" className={champSelect} value={data.regime} onChange={(e) => setData('regime', e.target.value)}>
                                <option value="">Choisir…</option>
                                {regimes.map((r) => (
                                    <option key={r.value} value={r.value}>{r.label}</option>
                                ))}
                            </select>
                            <InputError message={errors.regime} />
                        </div>

                        <div className="grid gap-1">
                            <Label htmlFor="categorie">4. Type de dossier</Label>
                            <select id="categorie" className={champSelect} value={data.categorie} onChange={(e) => setData('categorie', e.target.value)}>
                                <option value="">Choisir…</option>
                                {categories.map((c) => (
                                    <option key={c.value} value={c.value}>{c.label}</option>
                                ))}
                            </select>
                            <InputError message={errors.categorie} />
                        </div>
                    </div>
                </section>

                <p className="text-muted-foreground text-xs">
                    Le régime proposé est indicatif : il doit être confirmé par le DPO, et au besoin par un juriste.
                </p>

                <div className="flex gap-2">
                    <Button type="submit" disabled={processing || data.fiches.length === 0}>
                        Créer le dossier
                    </Button>
                    <Button type="button" variant="ghost" onClick={() => window.history.back()}>
                        Annuler
                    </Button>
                </div>
            </form>
        </>
    );
}
FormaliteNouveau.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.slug) },
        { title: 'Formalités APDP', href: `/${props.slug}/formalites` },
        { title: 'Nouveau dossier', href: `/${props.slug}/formalites/nouveau` },
    ],
});