// Components
import { Form, Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <>
            <Head title="Vérification de l'adresse e-mail" />

            <div className="mb-5 flex items-start gap-3 rounded-2xl border border-[#BAE6FD] bg-[#F0F9FF] p-4 text-sm text-[#3B5470]">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0369A1" strokeWidth="2" className="mt-0.5 flex-none">
                    <rect x="3" y="5" width="18" height="14" rx="2" />
                    <path d="M3 7l9 6 9-6" />
                </svg>
                <span>
                    Ouvrez l'e-mail « Confirmez votre adresse e-mail · Sitael » et cliquez sur le bouton.
                    Pensez à regarder dans les <b>spams</b>.
                </span>
            </div>

            {status === 'verification-link-sent' && (
                <div className="mb-5 rounded-xl border border-green-200 bg-green-50 p-3 text-center text-sm font-medium text-green-700">
                    Un nouveau lien de confirmation vient d'être envoyé à l'adresse indiquée lors de votre inscription.
                </div>
            )}

            <Form {...send.form()} className="flex flex-col gap-4 text-center">
                {({ processing }) => (
                    <>
                        <Button
                            disabled={processing}
                            className="h-12 w-full rounded-full bg-[#0369A1] text-base font-bold text-white hover:bg-[#075985]"
                        >
                            {processing && <Spinner />}
                            Renvoyer l'e-mail de confirmation
                        </Button>

                        <TextLink
                            href={logout()}
                            className="mx-auto block text-sm font-semibold text-[#0369A1]"
                        >
                            Se déconnecter
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Confirmez votre adresse e-mail',
    description: 'Nous venons de vous envoyer un lien. Cliquez dessus pour activer votre compte Sitael.',
};