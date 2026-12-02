import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Etapes } from '@/components/onboarding-etapes';
import { dashboard } from '@/routes';

type Traitement = { slug: string; nom: string; formalite: 'autorisation' | 'declaration' };

type Props = {
    team: { name: string; slug: string };
    traitements: Traitement[];
    coches: string[];
    resume: { question: string; reponse: string | null }[];
};

const etiquettes: Record<Traitement['formalite'], { texte: string; classes: string }> = {
    autorisation: { texte: 'AUTORISATION', classes: 'bg-[#FFEDD5] text-[#9A3412]' },
    declaration: { texte: 'DÉCLARATION', classes: 'bg-[#E0F2FE] text-[#0369A1]' },
};

export default function OnboardingTraitements({ team, traitements, coches, resume }: Props) {
    const form = useForm<{ traitements: string[] }>({ traitements: coches });

    function basculer(slug: string) {
        const liste = form.data.traitements;
        form.setData('traitements', liste.includes(slug) ? liste.filter((s) => s !== slug) : [...liste, slug]);
    }

    function envoyer(event: FormEvent) {
        event.preventDefault();
        form.post(`/${team.slug}/demarrage/traitements`);
    }

    const nbAutorisations = traitements.filter(
        (t) => t.formalite === 'autorisation' && form.data.traitements.includes(t.slug),
    ).length;

    return (
        <>
            <Head title="Vos traitements" />

            <div className="flex flex-1 flex-col gap-6 p-4 text-[#0C2A43] md:p-8">
                <div className="space-y-4">
                    <Etapes actuelle={2} />
                    <div>
                        <div className="font-mono text-sm font-medium text-[#0284C7]">Étape 2 sur 3 · {team.name}</div>
                        <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Vos traitements</h1>
                        <p className="mt-2 max-w-2xl text-[#3B5470]">
                            Voici les traitements de données habituels dans votre secteur. Cochez ceux que vous faites :
                            vous pourrez en ajouter d'autres dans le registre.
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap items-start gap-6">
                    <form
                        onSubmit={envoyer}
                        className="flex min-w-0 flex-[1_1_520px] flex-col gap-3 rounded-[22px] border border-[#BAE6FD] bg-white p-6 md:p-8"
                    >
                        {traitements.map((traitement) => {
                            const coche = form.data.traitements.includes(traitement.slug);
                            const etiquette = etiquettes[traitement.formalite];

                            return (
                                <label
                                    key={traitement.slug}
                                    className={
                                        'flex cursor-pointer items-center gap-3 rounded-xl border p-4 transition ' +
                                        (coche ? 'border-[#0369A1] bg-[#F0F9FF]' : 'border-[#E0F2FE] hover:border-[#BAE6FD]')
                                    }
                                >
                                    <input
                                        type="checkbox"
                                        checked={coche}
                                        onChange={() => basculer(traitement.slug)}
                                        data-test={`traitement-${traitement.slug}`}
                                        className="h-5 w-5 accent-[#0369A1]"
                                    />
                                    <span className="flex-1 font-semibold">{traitement.nom}</span>
                                    <span className={`rounded-full px-2.5 py-1 font-mono text-[11px] font-semibold ${etiquette.classes}`}>
                                        {etiquette.texte}
                                    </span>
                                </label>
                            );
                        })}

                        <InputError message={form.errors.traitements} />

                        <p className="text-xs text-[#3B5470]">
                            La formalité indiquée est probable. Elle sera confirmée dans la fiche de chaque traitement.
                        </p>

                        <div className="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-[#E0F2FE] pt-6">
                            <Link
                                href={`/${team.slug}/demarrage`}
                                className="text-sm font-semibold text-[#0369A1] hover:underline"
                            >
                                ← Retour aux questions
                            </Link>
                            <button
                                type="submit"
                                disabled={form.processing}
                                data-test="onboarding-terminer"
                                className="rounded-full bg-[#0369A1] px-6 py-3 font-bold text-white hover:bg-[#075985] disabled:opacity-60"
                            >
                                Terminer ({form.data.traitements.length} traitement
                                {form.data.traitements.length > 1 ? 's' : ''})
                            </button>
                        </div>
                    </form>

                    <aside className="flex flex-[1_1_300px] flex-col gap-4 rounded-[22px] border border-[#BAE6FD] bg-[#E6F4FD] p-6">
                        <div className="flex items-center justify-between">
                            <div className="font-mono text-sm font-medium text-[#0284C7]">Vos réponses</div>
                            <Link href={`/${team.slug}/demarrage`} className="text-sm font-semibold text-[#0369A1] hover:underline">
                                Modifier
                            </Link>
                        </div>
                        <dl className="flex flex-col gap-2 text-sm">
                            {resume.map((ligne) => (
                                <div key={ligne.question} className="flex justify-between gap-3">
                                    <dt className="text-[#3B5470]">{ligne.question}</dt>
                                    <dd className="text-right font-semibold">{ligne.reponse}</dd>
                                </div>
                            ))}
                        </dl>

                        {nbAutorisations > 0 ? (
                            <div className="rounded-xl border border-[#FDBA74] bg-[#FFF7ED] p-3 text-sm text-[#7C2D12]">
                                {nbAutorisations} traitement{nbAutorisations > 1 ? 's demandent' : ' demande'} probablement
                                une autorisation de l'APDP (art. 407).
                            </div>
                        ) : null}

                        <div className="rounded-xl bg-white p-4 text-sm">
                            <div className="font-mono text-xs font-semibold text-[#64748B]">ÉTAPE SUIVANTE</div>
                            <p className="mt-1 text-[#0C4A6E]">
                                Vos formalités APDP, avec les formulaires préremplis. Bientôt disponible.
                            </p>
                        </div>
                    </aside>
                </div>
            </div>
        </>
    );
}

OnboardingTraitements.layout = (props: { team: { name: string; slug: string } }) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.team.slug) },
        { title: 'Vos traitements', href: `/${props.team.slug}/demarrage/traitements` },
    ],
});