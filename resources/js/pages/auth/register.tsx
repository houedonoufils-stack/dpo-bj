import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TeamInvitationAlert from '@/components/team-invitation-alert';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';
import type { TeamInvitationContext } from '@/types';

type Offre = { slug: string; nom: string; prix: string };

type Props = {
    passwordRules: string;
    teamInvitation?: TeamInvitationContext | null;
    offre?: Offre | null; // envoyée par le serveur quand on vient de la page Tarifs
};

// Style « technique bleu clair » de dpo.bj
const champ =
    'h-11 rounded-xl border-[#BAE6FD] bg-[#F8FBFE] focus-visible:border-[#0284C7] focus-visible:ring-[#BAE6FD]';

export default function Register({ passwordRules, teamInvitation, offre }: Props) {
    return (
        <>
            <Head title="Créer un compte" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        {/* Code de l'invitation, envoyé avec le formulaire (CreateNewUser) */}
                        {teamInvitation && <input type="hidden" name="invitation" value={teamInvitation.code} />}

                        {/* Champ piège contre les robots : invisible, une personne ne le remplit jamais (CreateNewUser) */}
                        <div aria-hidden="true" style={{ position: 'absolute', left: '-10000px', width: 1, height: 1, overflow: 'hidden' }}>
                            <label htmlFor="site_web">Ne pas remplir ce champ</label>
                            <input id="site_web" name="site_web" type="text" tabIndex={-1} autoComplete="off" />
                        </div>

                        {teamInvitation && (
                            <TeamInvitationAlert
                                invitation={teamInvitation}
                                action="Register"
                            />
                        )}

                        {offre && (
                            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#BAE6FD] bg-[#F0F9FF] px-4 py-3">
                                <div className="leading-tight">
                                    <div className="font-mono text-[11px] font-semibold text-[#0369A1]">
                                        OFFRE CHOISIE
                                    </div>
                                    <div className="font-bold">
                                        {offre.nom} · {offre.prix} F HT par an
                                    </div>
                                </div>
                                <a href="/tarifs" className="text-sm font-semibold text-[#0369A1] hover:underline">
                                    Changer
                                </a>
                                <input type="hidden" name="offre" value={offre.slug} />
                            </div>
                        )}

                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="name" className="font-semibold">
                                    Nom et prénom
                                </Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    name="name"
                                    placeholder="Koffi Adjovi"
                                    className={champ}
                                />
                                <InputError message={errors.name} className="mt-2" />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email" className="font-semibold">
                                    Adresse e-mail professionnelle
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="vous@organisation.bj"
                                    defaultValue={teamInvitation?.email ?? ''}
                                    readOnly={Boolean(teamInvitation)}
                                    className={`${champ} ${teamInvitation ? 'bg-[#F1F5F9] text-[#475569]' : ''}`}
                                />
                                {teamInvitation ? (
                                    <p className="text-xs text-[#4B6178]">
                                        L'adresse de votre invitation : votre compte sera créé avec celle-ci.
                                    </p>
                                ) : null}
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="password" className="font-semibold">
                                        Mot de passe
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        required
                                        tabIndex={3}
                                        autoComplete="new-password"
                                        name="password"
                                        placeholder="Mot de passe"
                                        passwordrules={passwordRules}
                                        className={champ}
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation" className="font-semibold">
                                        Confirmation
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        required
                                        tabIndex={4}
                                        autoComplete="new-password"
                                        name="password_confirmation"
                                        placeholder="Confirmez"
                                        passwordrules={passwordRules}
                                        className={champ}
                                    />
                                    <InputError message={errors.password_confirmation} />
                                </div>
                            </div>

                            <Button
                                type="submit"
                                className="mt-1 h-12 w-full rounded-full bg-[#0369A1] text-base font-bold text-white hover:bg-[#075985]"
                                tabIndex={5}
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Créer mon compte
                            </Button>
                        </div>

                        {/* Information obligatoire lors de la collecte (art. 415) */}
                        <p className="text-xs leading-relaxed text-[#3B5470]">
                            Vos données servent à créer et sécuriser votre compte (contrat). Responsable :
                            HOUEDONOU &amp; FILS, éditeur de dpo.bj. Vos droits et leur exercice :{' '}
                            <a href="/confidentialite" className="font-semibold text-[#0369A1] hover:underline">
                                politique de confidentialité
                            </a>{' '}
                            ·{' '}
                            <a href="mailto:dpo@dpo.bj" className="font-semibold text-[#0369A1] hover:underline">
                                dpo@dpo.bj
                            </a>
                            .
                        </p>

                        <div className="text-center text-sm text-[#3B5470]">
                            Vous avez déjà un compte ?{' '}
                            <TextLink
                                href={
                                    teamInvitation
                                        ? login.url({
                                              query: {
                                                  invitation: teamInvitation.code,
                                              },
                                          })
                                        : login()
                                }
                                data-test="team-invitation-login-link"
                                tabIndex={6}
                                className="font-semibold text-[#0369A1]"
                            >
                                Se connecter
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Créer un compte',
    description: 'Votre organisation est vérifiée par notre équipe, puis vous choisissez votre offre.',
};