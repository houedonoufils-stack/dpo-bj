import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TeamInvitationAlert from '@/components/team-invitation-alert';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import type { TeamInvitationContext } from '@/types';

type Props = {
    status?: string;
    canResetPassword: boolean;
    teamInvitation?: TeamInvitationContext | null;
    emailInscrit?: string | null; // adresse qu'on vient d'inscrire, pour la pré-remplir
};

// Style « technique bleu clair » de dpo.bj
const champ =
    'h-11 rounded-xl border-[#BAE6FD] bg-[#F8FBFE] focus-visible:border-[#0284C7] focus-visible:ring-[#BAE6FD]';

export default function Login({
    status,
    canResetPassword,
    teamInvitation,
    emailInscrit,
}: Props) {
    return (
        <>
            <Head title="Connexion" />

            {teamInvitation && (
                <TeamInvitationAlert
                    invitation={teamInvitation}
                    action="Log in"
                />
            )}

            {status && (
                <div className="rounded-xl border border-green-200 bg-green-50 p-3 text-center text-sm font-medium text-green-700">
                    {status}
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="email" className="font-semibold">
                                    Adresse e-mail
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus={!teamInvitation}
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="vous@organisation.bj"
                                    defaultValue={teamInvitation?.email ?? emailInscrit ?? ''}
                                    className={champ}
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password" className="font-semibold">
                                        Mot de passe
                                    </Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm font-semibold text-[#0369A1]"
                                            tabIndex={5}
                                        >
                                            Mot de passe oublié ?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Votre mot de passe"
                                    className={champ}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox id="remember" name="remember" tabIndex={3} />
                                <Label htmlFor="remember" className="text-[#3B5470]">
                                    Se souvenir de moi
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                className="mt-2 h-12 w-full rounded-full bg-[#0369A1] text-base font-bold text-white hover:bg-[#075985]"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                Se connecter
                            </Button>
                        </div>

                        <div className="flex items-center gap-3 font-mono text-xs font-medium text-[#4B6178]">
                            <span className="h-px flex-1 bg-[#D6EAF8]" />
                            PAS ENCORE DE COMPTE ?
                            <span className="h-px flex-1 bg-[#D6EAF8]" />
                        </div>

                        <TextLink
                            href={register({
                                query: {
                                    invitation: teamInvitation?.code,
                                },
                            })}
                            data-test="register-link"
                            tabIndex={6}
                            className="rounded-full border border-[#BAE6FD] bg-[#F0F9FF] px-5 py-3 text-center font-bold text-[#0369A1] no-underline"
                        >
                            {teamInvitation
                                ? `Créer mon compte pour rejoindre « ${teamInvitation.teamName} »`
                                : 'Créer un compte · essai gratuit 15 jours'}
                        </TextLink>

                        {/* Lien normal (pas Inertia) : le site public n'est pas une page React */}
                        <p className="text-center text-sm">
                            <a href="/" className="font-semibold text-[#0369A1] hover:underline">
                                ← Retour au site dpo.bj
                            </a>
                        </p>
                    </>
                )}
            </Form>
        </>
    );
}

Login.layout = {
    title: 'Se connecter',
    description: 'Accédez à votre espace Sitael.',
};