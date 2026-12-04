import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { dashboard } from '@/routes';

type Props = {
    organisation: string;
    emailInvite: string;
    emailConnecte: string;
    code: string;
};

export default function InvitationAutreCompte({ organisation, emailInvite, emailConnecte, code }: Props) {
    const equipe = usePage().props.currentTeam;
    const [envoi, setEnvoi] = useState(false);

    function changerDeCompte() {
        router.post(`/invitations/${code}/changer-de-compte`, {}, {
            onStart: () => setEnvoi(true),
            onFinish: () => setEnvoi(false),
        });
    }

    return (
        <>
            <Head title="Invitation" />

            <div className="flex flex-1 items-start justify-center p-4 text-[#0C2A43] md:p-8">
                <div className="flex w-full max-w-lg flex-col gap-5 rounded-[22px] border border-[#BAE6FD] bg-white p-6 md:p-8">
                    <div>
                        <div className="font-mono text-sm font-medium text-[#0284C7]">Invitation</div>
                        <h1 className="mt-1 text-2xl font-extrabold tracking-tight">
                            Rejoindre « {organisation} »
                        </h1>
                    </div>

                    <div className="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-4 text-sm text-[#78350F]" data-test="invitation-autre-compte">
                        Cette invitation est destinée à <b>{emailInvite}</b>.
                        <br />
                        Vous êtes connecté avec un autre compte : <b>{emailConnecte}</b>.
                    </div>

                    <p className="text-sm text-[#3B5470]">
                        Pour accepter l'invitation, déconnectez-vous : vous pourrez ensuite vous connecter, ou créer votre
                        compte, avec l'adresse invitée.
                    </p>

                    <div className="flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            onClick={changerDeCompte}
                            disabled={envoi}
                            data-test="invitation-changer-de-compte"
                            className="rounded-full bg-[#0369A1] px-5 py-3 font-bold text-white hover:bg-[#075985] disabled:opacity-60"
                        >
                            {envoi ? 'Un instant…' : 'Me déconnecter et continuer'}
                        </button>
                        {equipe ? (
                            <Link
                                href={dashboard(equipe.slug)}
                                className="text-sm font-semibold text-[#0369A1] hover:underline"
                            >
                                Rester sur mon compte
                            </Link>
                        ) : null}
                    </div>
                </div>
            </div>
        </>
    );
}

InvitationAutreCompte.layout = {
    breadcrumbs: [{ title: 'Invitation', href: '#' }],
};