import { Head, Link } from '@inertiajs/react';

type Props = {
    team: { name: string; slug: string };
    situation: 'en_attente' | 'refusee' | 'sans_abonnement';
    motif: string | null;
    creeeLe: string | null;
    lienContact: string;
};

/**
 * L'organisation n'est pas encore ouverte (décision du boss, 22/12) :
 * en attente de vérification, refusée, ou acceptée sans offre payée.
 */
export default function AttenteOrganisation({ team, situation, motif, creeeLe, lienContact }: Props) {
    return (
        <>
            <Head title={team.name} />

            <div className="flex w-full max-w-2xl flex-col gap-5 p-4 text-[#0C2A43] md:p-8">
                <div>
                    <h1 className="text-3xl font-extrabold tracking-tight">{team.name}</h1>
                    {creeeLe ? <p className="mt-1 text-sm text-[#3B5470]">Organisation créée le {creeeLe}</p> : null}
                </div>

                {situation === 'en_attente' ? (
                    <div className="flex flex-col gap-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-6" data-test="organisation-en-attente">
                        <span className="font-mono text-xs font-bold text-[#92400E]">EN COURS DE VÉRIFICATION</span>
                        <p className="text-lg font-bold">Votre organisation est en cours de vérification par notre équipe.</p>
                        <p className="text-sm text-[#3B5470]">
                            Vous recevrez un e-mail dès qu'elle sera acceptée. Vous pourrez alors choisir votre offre, la payer,
                            puis commencer votre mise en conformité.
                        </p>
                    </div>
                ) : situation === 'refusee' ? (
                    <div className="flex flex-col gap-3 rounded-2xl border border-[#FCA5A5] bg-[#FEF2F2] p-6" data-test="organisation-refusee">
                        <span className="font-mono text-xs font-bold text-[#991B1B]">ORGANISATION NON ACCEPTÉE</span>
                        <p className="text-lg font-bold">Notre équipe n'a pas pu accepter votre organisation.</p>
                        {motif ? (
                            <p className="rounded-xl bg-white p-3 text-sm whitespace-pre-line text-[#3B5470]">
                                <b className="text-[#0C2A43]">Raison : </b>
                                {motif}
                            </p>
                        ) : null}
                        <p className="text-sm text-[#3B5470]">Pour en parler, écrivez-nous depuis la page Contact du site.</p>
                    </div>
                ) : (
                    <div className="flex flex-col gap-3 rounded-2xl border border-[#BAE6FD] bg-[#F0F9FF] p-6" data-test="organisation-sans-abonnement">
                        <span className="font-mono text-xs font-bold text-[#0369A1]">EN ATTENTE DE L'ABONNEMENT</span>
                        <p className="text-lg font-bold">L'abonnement de l'organisation n'est pas encore payé.</p>
                        <p className="text-sm text-[#3B5470]">
                            Le titulaire du compte doit choisir et payer une offre. Vous pourrez ensuite travailler dans Sitael.
                        </p>
                    </div>
                )}

                <div className="flex flex-wrap gap-3">
                    {/* Lien normal (pas Inertia) : le site public n'est pas une page React */}
                    <a
                        href={lienContact}
                        className="rounded-full border border-[#BAE6FD] bg-white px-5 py-2.5 text-sm font-bold text-[#0369A1] no-underline"
                    >
                        Nous contacter
                    </a>
                    <Link href="/organisations" className="rounded-full px-5 py-2.5 text-sm font-semibold text-[#3B5470]">
                        Mes organisations
                    </Link>
                </div>
            </div>
        </>
    );
}

AttenteOrganisation.layout = (props: Props) => ({
    breadcrumbs: [{ title: props.team.name, href: `/${props.team.slug}/en-attente` }],
});
