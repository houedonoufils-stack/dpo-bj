import { usePage } from '@inertiajs/react';
import type { AuthLayoutProps } from '@/types';

// Le site public (dpo.bj) est en Blade : on y revient par un lien normal, pas un lien Inertia.
const quadrillage = {
    backgroundImage:
        'linear-gradient(rgba(3,105,161,.07) 1px, transparent 1px), linear-gradient(90deg, rgba(3,105,161,.07) 1px, transparent 1px)',
    backgroundSize: '40px 40px',
};

function Coche() {
    return (
        <span className="flex size-7 flex-none items-center justify-center rounded-lg border border-[#BAE6FD] bg-white text-[#0369A1]">
            <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                <path d="M5 12l5 5 9-10" />
            </svg>
        </span>
    );
}

function Etape({ numero, texte }: { numero: number; texte: string }) {
    return (
        <li className="flex items-center gap-3">
            <span className="flex size-7 flex-none items-center justify-center rounded-full bg-[#E0F2FE] font-mono text-[13px] font-semibold text-[#0369A1]">
                {numero}
            </span>
            {texte}
        </li>
    );
}

export default function AuthSitaelLayout({ children, title, description }: AuthLayoutProps) {
    const { component } = usePage();
    const inscription = component === 'auth/register';

    return (
        <div className="flex min-h-svh flex-col bg-[#F4F9FE] font-sans text-[#0C2A43] lg:flex-row">
            {/* Panneau bleu quadrillé (sur téléphone : seulement le logo) */}
            <aside
                className="flex flex-col gap-8 border-b border-[#BAE6FD] bg-[#E6F4FD] px-6 py-6 lg:w-1/2 lg:border-r lg:border-b-0 lg:px-16 lg:py-10"
                style={quadrillage}
            >
                <a href="/" className="flex items-center gap-3 text-[#0C2A43]" aria-label="Retour au site dpo.bj">
                    <img src="/images/logo-dpo.png" alt="" className="h-12 w-auto" />
                    <span className="leading-tight">
                        <span className="block text-xl font-extrabold">Sitael</span>
                        <span className="block font-mono text-xs text-[#3B5470]">par dpo.bj</span>
                    </span>
                </a>

                <div className="my-auto hidden max-w-lg flex-col gap-5 lg:flex">
                    <span className="self-start rounded-md border border-[#BAE6FD] bg-white px-2.5 py-1 font-mono text-xs font-semibold text-[#0369A1]">
                        {inscription ? 'COMPTE VÉRIFIÉ PAR NOTRE ÉQUIPE' : 'LIVRE V · CODE DU NUMÉRIQUE'}
                    </span>

                    {inscription ? (
                        <>
                            <p className="text-4xl leading-tight font-extrabold tracking-tight">
                                Créez votre compte en <span className="text-[#0284C7]">2 minutes</span>
                            </p>
                            <p className="text-lg text-[#3B5470]">
                                Notre équipe vérifie chaque organisation. Une fois acceptée, vous choisissez votre offre et payez par Mobile Money.
                            </p>
                            <div className="rounded-2xl border border-[#BAE6FD] bg-white p-5">
                                <p className="mb-3 font-mono text-xs font-semibold text-[#3B5470]">ENSUITE</p>
                                <ol className="flex flex-col gap-3">
                                    <Etape numero={1} texte="Vous confirmez votre adresse e-mail" />
                                    <Etape numero={2} texte="Vous créez votre organisation, vérifiée par notre équipe" />
                                    <Etape numero={3} texte="Vous choisissez votre offre, puis vous invitez votre équipe" />
                                </ol>
                            </div>
                        </>
                    ) : (
                        <>
                            <p className="text-4xl leading-tight font-extrabold tracking-tight">
                                Votre conformité aux données personnelles,{' '}
                                <span className="text-[#0284C7]">au même endroit</span>
                            </p>
                            <p className="text-lg text-[#3B5470]">
                                Registre des traitements, formalités APDP, violations et formations : tout se pilote depuis Sitael.
                            </p>
                            <ul className="flex flex-col gap-3">
                                <li className="flex items-center gap-3"><Coche />Formulaires APDP préparés et suivi des délais</li>
                                <li className="flex items-center gap-3"><Coche />Votre équipe invitée, chacun avec son rôle</li>
                                <li className="flex items-center gap-3"><Coche />Vos formations, présences et attestations</li>
                            </ul>
                        </>
                    )}
                </div>

                <p className="hidden text-sm text-[#3B5470] lg:block">
                    dpo.bj est un service privé, sans lien avec l'APDP.
                </p>
            </aside>

            {/* Carte blanche du formulaire */}
            <main className="flex flex-1 items-center justify-center p-6 md:p-10">
                <div className="w-full max-w-md rounded-[22px] border border-[#D6EAF8] bg-white p-7 shadow-[0_18px_40px_rgba(3,105,161,0.10)] sm:p-9">
                    <div className="mb-6">
                        <h1 className="text-2xl font-extrabold tracking-tight">{title}</h1>
                        {description && <p className="mt-1 text-[#3B5470]">{description}</p>}
                    </div>
                    {children}
                </div>
            </main>
        </div>
    );
}