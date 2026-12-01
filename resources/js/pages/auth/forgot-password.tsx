// Components
import { Form, Head } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { email } from '@/routes/password';

// Style « technique bleu clair » de dpo.bj
const champ =
    'h-11 rounded-xl border-[#BAE6FD] bg-[#F8FBFE] focus-visible:border-[#0284C7] focus-visible:ring-[#BAE6FD]';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title="Mot de passe oublié" />

            {status && (
                <div className="mb-5 rounded-xl border border-green-200 bg-green-50 p-3 text-center text-sm font-medium text-green-700">
                    {status}
                </div>
            )}

            <div className="flex flex-col gap-5">
                <Form {...email.form()} className="flex flex-col gap-5">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email" className="font-semibold">
                                    Adresse e-mail
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    autoFocus
                                    placeholder="vous@organisation.bj"
                                    className={champ}
                                />
                                <InputError message={errors.email} />
                            </div>

                            <Button
                                className="h-12 w-full rounded-full bg-[#0369A1] text-base font-bold text-white hover:bg-[#075985]"
                                disabled={processing}
                                data-test="email-password-reset-link-button"
                            >
                                {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                Recevoir le lien
                            </Button>
                        </>
                    )}
                </Form>

                <p className="text-center text-sm text-[#3B5470]">
                    Vous vous en souvenez ?{' '}
                    <TextLink href={login()} className="font-semibold text-[#0369A1]">
                        Se connecter
                    </TextLink>
                </p>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Mot de passe oublié',
    description: 'Indiquez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.',
};