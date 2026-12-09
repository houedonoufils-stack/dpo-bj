import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, Lock } from 'lucide-react';
import { useState } from 'react';
import { edit as pageOrganisation, index as organisations } from '@/routes/teams';

type Props = {
    team: { name: string; slug: string };
    recap: {
        nom: string;
        inclus: string[];
        prixHt: string;
        tva: string;
        tauxTva: string;
        prixTtc: string;
    };
    emailFacturation: string | null;
    modeTest: boolean;
};

export default function AbonnementPaiement({ team, recap, emailFacturation, modeTest }: Props) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const [envoi, setEnvoi] = useState(false);

    function payer() {
        router.post(
            `/organisations/${team.slug}/abonnement/payer`,
            {},
            {
                onStart: () => setEnvoi(true),
                onFinish: () => setEnvoi(false),
            },
        );
    }

    return (
        <>
            <Head title="Paiement" />

            <div className="flex w-full max-w-3xl flex-col gap-6 p-4 text-[#0C2A43] md:p-8">
                <div>
                    <div className="font-mono text-sm font-medium text-[#0284C7]">Abonnement · {team.name}</div>
                    <h1 className="mt-1 text-3xl font-extrabold tracking-tight">Récapitulatif</h1>
                </div>

                {modeTest && (
                    <div className="rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-sm text-[#78350F]" data-test="mode-test">
                        <b>Mode test</b> : aucun argent réel n'est prélevé. Utilisez les numéros de test de FedaPay.
                    </div>
                )}

                {errors.paiement && (
                    <div className="rounded-2xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]" data-test="erreur-paiement">
                        {errors.paiement}
                    </div>
                )}

                <section className="rounded-[22px] border border-[#BAE6FD] bg-white p-6">
                    <h2 className="text-xl font-extrabold">Offre {recap.nom}</h2>
                    <p className="text-sm text-[#3B5470]">Abonnement annuel</p>

                    <ul className="mt-4 flex flex-col gap-2 text-sm">
                        {recap.inclus.map((ligne) => (
                            <li key={ligne} className="flex gap-2">
                                <Check className="mt-0.5 h-4 w-4 shrink-0 text-[#0284C7]" />
                                <span>{ligne}</span>
                            </li>
                        ))}
                    </ul>

                    <dl className="mt-6 flex flex-col gap-2 border-t border-[#E0F2FE] pt-4 text-sm">
                        <div className="flex justify-between">
                            <dt>Prix HT</dt>
                            <dd>{recap.prixHt}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt>TVA ({recap.tauxTva})</dt>
                            <dd>{recap.tva}</dd>
                        </div>
                        <div className="flex justify-between border-t border-[#E0F2FE] pt-2 text-lg font-extrabold">
                            <dt>Total TTC</dt>
                            <dd data-test="prix-ttc">{recap.prixTtc}</dd>
                        </div>
                    </dl>

                    <button
                        type="button"
                        onClick={payer}
                        disabled={envoi}
                        data-test="payer"
                        className="mt-6 flex w-full items-center justify-center gap-2 rounded-full bg-[#0369A1] px-4 py-3 font-bold text-white hover:bg-[#075985] disabled:opacity-60"
                    >
                        <Lock className="h-4 w-4" />
                        {envoi ? 'Redirection vers FedaPay…' : `Payer ${recap.prixTtc}`}
                    </button>

                    <p className="mt-3 text-center text-xs text-[#3B5470]">
                        Paiement sécurisé par FedaPay : Mobile Money ou carte bancaire. Sitael ne voit jamais votre
                        numéro de carte ni votre code Mobile Money.
                    </p>
                </section>

                <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <Link href={`/organisations/${team.slug}/abonnement`} className="text-[#0369A1] underline">
                        ← Changer d'offre
                    </Link>
                    {emailFacturation && (
                        <span className="text-[#3B5470]">
                            Une question ? <a href={`mailto:${emailFacturation}`} className="underline">{emailFacturation}</a>
                        </span>
                    )}
                </div>
            </div>
        </>
    );
}

AbonnementPaiement.layout = (props: { team: { name: string; slug: string } }) => ({
    breadcrumbs: [
        { title: 'Organisations', href: organisations() },
        { title: props.team.name, href: pageOrganisation(props.team.slug) },
        { title: 'Abonnement', href: `/organisations/${props.team.slug}/abonnement` },
        { title: 'Paiement', href: `/organisations/${props.team.slug}/abonnement/paiement` },
    ],
});