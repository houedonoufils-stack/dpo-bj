import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Etapes } from '@/components/onboarding-etapes';
import { dashboard } from '@/routes';

type Option = { value: string; label: string };

type Reponses = {
    secteur: string | null;
    taille: string | null;
    statut: string | null;
    implantation: string | null;
    dpo: string | null;
};

type Deduction = { niveau: 'info' | 'attention' | 'ok'; texte: string };

type Props = {
    team: { name: string; slug: string };
    reponses: Reponses;
    deductions: Deduction[];
    options: {
        secteurs: Option[];
        tailles: Option[];
        statuts: Option[];
        implantations: Option[];
        dpo: Option[];
    };
};

const quadrillage = {
    backgroundImage:
        'linear-gradient(#BAE6FD55 1px, transparent 1px), linear-gradient(90deg, #BAE6FD55 1px, transparent 1px)',
    backgroundSize: '28px 28px',
};

/** Une question : des boutons à cliquer, une seule réponse. */
function Question({
    numero,
    titre,
    options,
    valeur,
    erreur,
    onChoisir,
    nom,
}: {
    numero: number;
    titre: string;
    options: Option[];
    valeur: string | null;
    erreur?: string;
    onChoisir: (valeur: string) => void;
    nom: string;
}) {
    return (
        <fieldset className="space-y-3">
            <legend className="flex items-center gap-2 text-base font-bold text-[#0C2A43]">
                <span className="flex h-6 w-6 items-center justify-center rounded-full bg-[#E0F2FE] font-mono text-xs text-[#0369A1]">
                    {numero}
                </span>
                {titre}
            </legend>
            <div className="flex flex-wrap gap-2">
                {options.map((option) => {
                    const choisi = valeur === option.value;

                    return (
                        <button
                            key={option.value}
                            type="button"
                            aria-pressed={choisi}
                            data-test={`onboarding-${nom}-${option.value}`}
                            onClick={() => onChoisir(option.value)}
                            className={
                                'rounded-xl border px-4 py-2.5 text-sm font-semibold transition ' +
                                (choisi
                                    ? 'border-[#0369A1] bg-[#0369A1] text-white shadow-sm'
                                    : 'border-[#BAE6FD] bg-white text-[#0C4A6E] hover:border-[#0284C7] hover:bg-[#F0F9FF]')
                            }
                        >
                            {option.label}
                        </button>
                    );
                })}
            </div>
            <InputError message={erreur} />
        </fieldset>
    );
}

const couleurs: Record<Deduction['niveau'], string> = {
    attention: 'border-[#FDBA74] bg-[#FFF7ED] text-[#7C2D12]',
    ok: 'border-[#86EFAC] bg-[#F0FDF4] text-[#14532D]',
    info: 'border-[#BAE6FD] bg-white text-[#0C4A6E]',
};

export default function OnboardingQuestions({ team, reponses, deductions, options }: Props) {
    const form = useForm<Reponses>(reponses);

    function choisir(champ: keyof Reponses, valeur: string) {
        const nouvelles = { ...form.data, [champ]: valeur };
        form.setData(nouvelles);
        form.clearErrors(champ);

        // Le serveur recalcule « Ce que Sitael en déduit » avec les réponses en cours
        router.reload({
            data: Object.fromEntries(Object.entries(nouvelles).filter(([, v]) => v !== null)),
            only: ['deductions'],
        });
    }

    function envoyer(event: FormEvent) {
        event.preventDefault();
        form.post(`/${team.slug}/demarrage`);
    }

    const questions: { champ: keyof Reponses; titre: string; options: Option[] }[] = [
        { champ: 'secteur', titre: "Quel est le secteur d'activité ?", options: options.secteurs },
        { champ: 'taille', titre: 'Combien de personnes y travaillent ?', options: options.tailles },
        { champ: 'statut', titre: "L'organisation est-elle privée ou publique ?", options: options.statuts },
        { champ: 'implantation', titre: 'Est-elle établie au Bénin ?', options: options.implantations },
        { champ: 'dpo', titre: 'A-t-elle désigné un DPO ?', options: options.dpo },
    ];

    return (
        <>
            <Head title="Présentez votre organisation" />

            <div className="flex flex-1 flex-col gap-6 p-4 text-[#0C2A43] md:p-8">
                <div className="space-y-4">
                    <Etapes actuelle={1} />
                    <div>
                        <div className="font-mono text-sm font-medium text-[#0284C7]">Étape 1 sur 3 · {team.name}</div>
                        <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Présentez votre organisation</h1>
                        <p className="mt-2 max-w-2xl text-[#3B5470]">
                            5 questions, une minute. Sitael en déduit les formalités APDP qui vous concernent.
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap items-start gap-6">
                    <form
                        onSubmit={envoyer}
                        className="flex min-w-0 flex-[1_1_520px] flex-col gap-7 rounded-[22px] border border-[#BAE6FD] bg-white p-6 md:p-8"
                    >
                        {questions.map((question, i) => (
                            <Question
                                key={question.champ}
                                numero={i + 1}
                                nom={question.champ}
                                titre={question.titre}
                                options={question.options}
                                valeur={form.data[question.champ]}
                                erreur={form.errors[question.champ]}
                                onChoisir={(valeur) => choisir(question.champ, valeur)}
                            />
                        ))}

                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-[#E0F2FE] pt-6">
                            <Link
                                href={dashboard(team.slug)}
                                className="text-sm font-semibold text-[#0369A1] hover:underline"
                                data-test="onboarding-plus-tard"
                            >
                                Je répondrai plus tard
                            </Link>
                            <button
                                type="submit"
                                disabled={form.processing}
                                data-test="onboarding-continuer"
                                className="rounded-full bg-[#0369A1] px-6 py-3 font-bold text-white hover:bg-[#075985] disabled:opacity-60"
                            >
                                Continuer : vos traitements →
                            </button>
                        </div>
                    </form>

                    <aside
                        className="flex flex-[1_1_300px] flex-col gap-3 rounded-[22px] border border-[#BAE6FD] bg-[#E6F4FD] p-6 lg:sticky lg:top-6"
                        style={quadrillage}
                    >
                        <div className="font-mono text-sm font-medium text-[#0284C7]">Ce que Sitael en déduit</div>

                        {deductions.length === 0 ? (
                            <p className="text-sm text-[#3B5470]">Répondez aux questions : les déductions s'affichent ici.</p>
                        ) : (
                            <ul className="flex flex-col gap-2.5" data-test="onboarding-deductions">
                                {deductions.map((deduction) => (
                                    <li
                                        key={deduction.texte}
                                        className={`rounded-xl border p-3 text-sm leading-snug ${couleurs[deduction.niveau]}`}
                                    >
                                        {deduction.texte}
                                    </li>
                                ))}
                            </ul>
                        )}

                        <p className="mt-2 text-xs text-[#3B5470]">
                            Indications données à titre informatif. Elles ne remplacent pas l'avis de votre DPO ou d'un
                            juriste.
                        </p>
                    </aside>
                </div>
            </div>
        </>
    );
}

OnboardingQuestions.layout = (props: { team: { name: string; slug: string } }) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.team.slug) },
        { title: "Présentation de l'organisation", href: `/${props.team.slug}/demarrage` },
    ],
});