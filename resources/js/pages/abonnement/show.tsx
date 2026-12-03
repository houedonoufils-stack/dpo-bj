import { Head, Link, router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';
import { edit as pageOrganisation, index as organisations } from '@/routes/teams';

type Offre = {
    slug: string;
    nom: string;
    prixHt: string;
    prixTtc: string;
    inclus: string[];
};

type Props = {
    team: { name: string; slug: string; enEssai: boolean; essaiJusquAu: string | null };
    actif: { offre: string; nom: string; finLe: string } | null;
    enAttente: { nom: string; prixTtc: string } | null;
    offres: Offre[];
};

export default function AbonnementShow({ team, actif, enAttente, offres }: Props) {
    // Slug de l'offre en cours d'envoi (pour griser son bouton pendant l'envoi)
    const [envoi, setEnvoi] = useState<string | null>(null);

    function choisir(slug: string) {
        router.post(
            `/organisations/${team.slug}/abonnement`,
            { offre: slug },
            {
                onStart: () => setEnvoi(slug),
                onFinish: () => setEnvoi(null),
            },
        );
    }

    return (
        <>
            <Head title="Abonnement" />

            <div className="flex w-full max-w-6xl flex-col gap-6 p-4 text-[#0C2A43] md:p-8">
                {/* En-tête */}
                <div>
                    <div className="font-mono text-sm font-medium text-[#0284C7]">Abonnement · {team.name}</div>
                    <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Choisissez votre offre</h1>
                    <p className="mt-2 max-w-2xl text-[#3B5470]">
                        Prix par an, 2 mois offerts. Chaque offre comprend votre DPO externe et l'accompagnement de
                        dpo.bj.
                    </p>
                </div>

                {/* Situation actuelle */}
                {actif ? (
                    <div className="rounded-2xl border border-[#86EFAC] bg-[#F0FDF4] p-4 text-sm text-[#14532D]" data-test="abonnement-actif">
                        <span className="font-mono text-xs font-semibold">ABONNEMENT ACTIF</span>
                        <p className="mt-1">
                            Offre <b>{actif.nom}</b>, valable jusqu'au <b>{actif.finLe}</b>.
                        </p>
                    </div>
                ) : enAttente ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-sm text-[#78350F]" data-test="abonnement-en-attente">
                        <p>
                            Vous avez choisi l'offre <b>{enAttente.nom}</b>. Il reste à payer <b>{enAttente.prixTtc}</b>.
                        </p>
                        <Link
                            href={`/organisations/${team.slug}/abonnement/paiement`}
                            className="rounded-full bg-[#0369A1] px-4 py-2 font-bold text-white hover:bg-[#075985]"
                        >
                            Payer maintenant
                        </Link>
                    </div>
                ) : team.enEssai && team.essaiJusquAu ? (
                    <div className="rounded-2xl border border-[#BAE6FD] bg-[#F0F9FF] p-4 text-sm text-[#0C4A6E]">
                        <span className="font-mono text-xs font-semibold text-[#0369A1]">ESSAI GRATUIT</span>
                        <p className="mt-1">
                            Votre organisation est en essai jusqu'au <b>{team.essaiJusquAu}</b>. Choisissez une offre
                            pour continuer ensuite.
                        </p>
                    </div>
                ) : null}

                {/* Les offres */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {offres.map((offre) => {
                        const actuelle = actif?.offre === offre.slug;

                        return (
                            <section
                                key={offre.slug}
                                className={
                                    'flex flex-col gap-4 rounded-[22px] border bg-white p-6 ' +
                                    (actuelle ? 'border-[#0369A1] ring-2 ring-[#0369A1]' : 'border-[#BAE6FD]')
                                }
                            >
                                <div>
                                    <h2 className="text-xl font-extrabold">{offre.nom}</h2>
                                    <div className="mt-2 text-2xl font-extrabold text-[#0369A1]">{offre.prixHt}</div>
                                    <div className="font-mono text-xs text-[#3B5470]">
                                        HT par an · {offre.prixTtc} TTC
                                    </div>
                                </div>

                                <ul className="flex flex-1 flex-col gap-2 text-sm">
                                    {offre.inclus.map((ligne) => (
                                        <li key={ligne} className="flex gap-2">
                                            <Check className="mt-0.5 h-4 w-4 shrink-0 text-[#0284C7]" />
                                            <span>{ligne}</span>
                                        </li>
                                    ))}
                                </ul>

                                {actuelle ? (
                                    <div className="rounded-full bg-[#DCFCE7] px-4 py-2.5 text-center text-sm font-bold text-[#166534]">
                                        Votre offre actuelle
                                    </div>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() => choisir(offre.slug)}
                                        disabled={envoi !== null}
                                        data-test={`choisir-${offre.slug}`}
                                        className="rounded-full bg-[#0369A1] px-4 py-2.5 font-bold text-white hover:bg-[#075985] disabled:opacity-60"
                                    >
                                        {envoi === offre.slug ? 'Un instant…' : `Choisir ${offre.nom}`}
                                    </button>
                                )}
                            </section>
                        );
                    })}
                </div>

                <p className="text-xs text-[#3B5470]">
                    TVA de 18 % en sus. Paiement par Mobile Money (MTN, Moov, Celtiis) : bientôt disponible.
                </p>
            </div>
        </>
    );
}

AbonnementShow.layout = (props: { team: { name: string; slug: string } }) => ({
    breadcrumbs: [
        { title: 'Organisations', href: organisations() },
        { title: props.team.name, href: pageOrganisation(props.team.slug) },
        { title: 'Abonnement', href: `/organisations/${props.team.slug}/abonnement` },
    ],
});