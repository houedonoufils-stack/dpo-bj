import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import CircuitFiche, { type Circuit } from '@/components/circuit-fiche';
import EngagementsFiche, { type Engagement } from '@/components/engagements-fiche';
import InputError from '@/components/input-error';
import { dashboard } from '@/routes';

import AipdFiche, { type AnalyseImpactFiche } from '@/components/aipd-fiche';

import FormaliteFiche, { type EtatFormalite } from '@/components/formalite-fiche';


type Option = { value: string; label: string };

type FicheData = {
    id: number;
    nom: string;
    service: string | null;
    finalite: string | null;
    base_legale: string | null;
    personnes_concernees: string | null;
    volume: string | null;
    categories_donnees: string | null;
    donnees_sensibles: boolean;
    destinataires: string | null;
    sous_traitants: string | null;
    duree_conservation: string | null;
    mesures_securite: string | null;
    transfert_hors_benin: boolean;
    transfert_details: string | null;
    service_droits: string | null;
    formalite: string | null;
    confie_a: number | null;
    version: number;
    etape: string;
    etapeLabel: string;
    referent: string | null;
};

type Props = {
    team: { name: string; slug: string };
    fiche: FicheData;
    completude: number;
    controles: { niveau: 'ok' | 'attention'; texte: string }[];
    peutModifier: boolean;
    peutConfier: boolean;
    basesLegales: Option[];
    referents: { id: number; name: string }[];
    circuit: Circuit;
    engagements: Engagement[];
    formalite: EtatFormalite;
    analyseImpact: AnalyseImpactFiche;
};

const champ =
    'w-full rounded-xl border border-[#BAE6FD] bg-[#F8FBFE] px-3 py-2.5 disabled:cursor-not-allowed disabled:bg-[#F1F5F9] disabled:text-[#475569]';

/** Une section de la fiche (un cadre blanc avec son titre). */
function Section({ titre, article, children }: { titre: string; article?: string; children: ReactNode }) {
    return (
        <section className="flex flex-col gap-4 rounded-[20px] border border-[#D6EAF8] bg-white p-5">
            <h2 className="text-[17px] font-bold">
                {titre} {article ? <span className="font-mono text-xs font-medium text-[#3B5470]">{article}</span> : null}
            </h2>
            {children}
        </section>
    );
}

/** Les 3 étapes du circuit, comme dans la maquette. */
function EtapesCircuit({ etape }: { etape: string }) {
    const rang: Record<string, number> = { brouillon: 1, renvoyee: 1, a_verifier: 2, a_valider: 3, validee: 4 };
    const actuelle = rang[etape] ?? 1;
    const etapes = ['Le référent remplit', 'Le DPO vérifie', 'Le responsable valide'];

    return (
        <ol className="grid gap-2 sm:grid-cols-3">
            {etapes.map((titre, i) => {
                const numero = i + 1;
                const classe =
                    numero < actuelle
                        ? 'bg-[#DCFCE7] text-[#166534]'
                        : numero === actuelle
                          ? 'bg-[#0369A1] text-white'
                          : 'bg-white text-[#64748B] ring-1 ring-[#D6EAF8]';

                return (
                    <li key={titre} className={`rounded-2xl px-4 py-3 text-sm font-bold ${classe}`}>
                        {numero}. {titre}
                    </li>
                );
            })}
        </ol>
    );
}

export default function RegistreFiche({
    team,
    fiche,
    completude,
    controles,
    peutModifier,
    peutConfier,
    basesLegales,
    referents, 
    circuit,
    engagements,
    formalite,
    analyseImpact,
}: Props) {
    // Pendant la validation, ou une fois validée, la fiche est figée.
    const figee = fiche.etape === 'a_valider' || fiche.etape === 'validee';
    const modifiable = peutModifier && !figee;

    const form = useForm({
        nom: fiche.nom,
        service: fiche.service ?? '',
        finalite: fiche.finalite ?? '',
        base_legale: fiche.base_legale ?? '',
        personnes_concernees: fiche.personnes_concernees ?? '',
        volume: fiche.volume ?? '',
        categories_donnees: fiche.categories_donnees ?? '',
        donnees_sensibles: fiche.donnees_sensibles,
        destinataires: fiche.destinataires ?? '',
        sous_traitants: fiche.sous_traitants ?? '',
        duree_conservation: fiche.duree_conservation ?? '',
        mesures_securite: fiche.mesures_securite ?? '',
        transfert_hors_benin: fiche.transfert_hors_benin,
        transfert_details: fiche.transfert_details ?? '',
        service_droits: fiche.service_droits ?? '',
        confie_a: fiche.confie_a ? String(fiche.confie_a) : '',
    });

    type Champ = keyof typeof form.data;

    function texte(nom: Champ, label: string, lignes = 1) {
        const valeur = form.data[nom] as string;

        return (
            <label className="flex flex-col gap-1.5 text-sm font-semibold">
                {label}
                {lignes > 1 ? (
                    <textarea
                        rows={lignes}
                        value={valeur}
                        onChange={(event) => form.setData(nom, event.target.value)}
                        className={`${champ} font-normal`}
                    />
                ) : (
                    <input
                        value={valeur}
                        onChange={(event) => form.setData(nom, event.target.value)}
                        className={`${champ} font-normal`}
                    />
                )}
                <InputError message={form.errors[nom]} />
            </label>
        );
    }

    function enregistrer(event: FormEvent) {
        event.preventDefault();
        form.transform((data) => (peutConfier ? data : { ...data, confie_a: undefined }));
        form.patch(`/${team.slug}/registre/${fiche.id}`, { preserveScroll: true });
    }

    return (
        <>
            <Head title={fiche.nom} />

            <div className="flex w-full max-w-6xl flex-col gap-5 p-4 text-[#0C2A43] md:p-8">
                {/* En-tête */}
                <div>
                    <Link href={`/${team.slug}/registre`} className="text-sm font-semibold text-[#0369A1]">
                        ← Registre
                    </Link>
                    <div className="mt-2 flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-extrabold tracking-tight">{fiche.nom}</h1>
                        <span className="rounded-full bg-[#F1F5F9] px-3 py-1 text-sm font-bold">{fiche.etapeLabel}</span>
                        {fiche.formalite ? (
                            <span className="rounded-md border border-[#BAE6FD] bg-white px-2 py-0.5 font-mono text-[11px] font-semibold text-[#0369A1]">
                                {fiche.formalite === 'autorisation' ? 'AUTORISATION · ART. 407' : 'DÉCLARATION · ART. 405'}
                            </span>
                        ) : null}
                    </div>
                    <p className="mt-1 text-sm text-[#3B5470]">
                        {fiche.service ? `Service ${fiche.service} · ` : ''}
                        {fiche.referent ? `confiée à ${fiche.referent} · ` : ''}version {fiche.version} ·{' '}
                        <Link href={`/${team.slug}/registre/${fiche.id}/versions`} className="font-semibold text-[#0369A1] underline">
                            voir les versions
                        </Link>
                    </p>
                </div>

                <EtapesCircuit etape={fiche.etape} />

                {!modifiable ? (
                    <div className="rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] px-4 py-3 text-sm text-[#0C4A6E]">
                        {fiche.etape === 'validee'
                            ? 'Cette fiche est validée. Pour la changer, utilisez « Modifier (nouvelle version) » dans le circuit de validation.'
                            : fiche.etape === 'a_valider'
                              ? 'Cette fiche attend la signature du responsable : elle ne peut plus être modifiée.'
                              : 'Vous consultez cette fiche. Selon votre rôle et son étape, vous ne pouvez pas la modifier.'}
                    </div>
                ) : null}

                <div className="flex flex-wrap items-start gap-5">
                    <form onSubmit={enregistrer} className="flex min-w-0 flex-[999_1_560px] flex-col gap-4">
                        <fieldset disabled={!modifiable} className="flex flex-col gap-4">
                            <Section titre="Identification">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {texte('nom', 'Nom du traitement')}
                                    {texte('service', 'Service')}
                                </div>
                                {peutConfier ? (
                                    <label className="flex flex-col gap-1.5 text-sm font-semibold">
                                        Confier à un référent
                                        <select
                                            value={form.data.confie_a}
                                            onChange={(event) => form.setData('confie_a', event.target.value)}
                                            className={`${champ} font-normal`}
                                        >
                                            <option value="">Personne</option>
                                            {referents.map((referent) => (
                                                <option key={referent.id} value={referent.id}>
                                                    {referent.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={form.errors.confie_a} />
                                        {referents.length === 0 ? (
                                            <span className="text-xs font-normal text-[#3B5470]">
                                                Aucun référent : invitez un membre avec le rôle « Référent métier ».
                                            </span>
                                        ) : null}
                                    </label>
                                ) : null}
                            </Section>

                            <Section titre="1. Finalité et base légale" article="art. 389, 409">
                                {texte('finalite', 'Finalité', 2)}
                                <label className="flex flex-col gap-1.5 text-sm font-semibold">
                                    Base légale
                                    <select
                                        value={form.data.base_legale}
                                        onChange={(event) => form.setData('base_legale', event.target.value)}
                                        className={`${champ} font-normal`}
                                    >
                                        <option value="">Choisir…</option>
                                        {basesLegales.map((base) => (
                                            <option key={base.value} value={base.value}>
                                                {base.label}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={form.errors.base_legale} />
                                </label>
                            </Section>

                            <Section titre="2. Données et personnes concernées">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {texte('personnes_concernees', 'Personnes concernées')}
                                    {texte('volume', 'Nombre approximatif')}
                                </div>
                                {texte('categories_donnees', 'Catégories de données', 2)}
                                <label className="flex items-center gap-3 text-sm font-semibold">
                                    <input
                                        type="checkbox"
                                        checked={form.data.donnees_sensibles}
                                        onChange={(event) => form.setData('donnees_sensibles', event.target.checked)}
                                        className="h-5 w-5 accent-[#0369A1]"
                                    />
                                    Données sensibles (santé, origine, religion, opinions, biométrie, infractions…)
                                </label>
                            </Section>

                            <Section titre="3. Destinataires, conservation, sécurité">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {texte('destinataires', 'Destinataires')}
                                    {texte('sous_traitants', 'Sous-traitants')}
                                    {texte('duree_conservation', 'Durée de conservation')}
                                    {texte('service_droits', "Service où s'exercent les droits")}
                                </div>
                                {texte('mesures_securite', 'Mesures de sécurité', 2)}
                                <label className="flex items-center gap-3 text-sm font-semibold">
                                    <input
                                        type="checkbox"
                                        checked={form.data.transfert_hors_benin}
                                        onChange={(event) => form.setData('transfert_hors_benin', event.target.checked)}
                                        className="h-5 w-5 accent-[#0369A1]"
                                    />
                                    Les données sont transférées hors du Bénin
                                </label>
                                {form.data.transfert_hors_benin ? texte('transfert_details', 'Pays et destinataire du transfert') : null}
                            </Section>
                        </fieldset>

                        {modifiable ? (
                            <div className="flex justify-end">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    data-test="enregistrer-fiche"
                                    className="rounded-full bg-[#0369A1] px-6 py-3 font-bold text-white hover:bg-[#075985] disabled:opacity-60"
                                >
                                    Enregistrer la fiche
                                </button>
                            </div>
                        ) : null}
                    </form>

                    {/* À droite : circuit de validation, complétude, contrôles, formalité */}
                    
                    <aside className="flex flex-[1_1_300px] flex-col gap-4">
                        <FormaliteFiche formalite={formalite} />
                        <AipdFiche analyse={analyseImpact} /> 
                        
                        <CircuitFiche
                            slug={team.slug}
                            ficheId={fiche.id}
                            etape={fiche.etape}
                            version={fiche.version}
                            circuit={circuit}
                            

                            frise={false}
                        />
                        <EngagementsFiche engagements={engagements} />

                        <div className="rounded-[20px] border border-[#D6EAF8] bg-white p-5">
                            <div className="font-mono text-xs font-semibold text-[#0284C7]">COMPLÉTUDE</div>
                            <div className="mt-1 font-mono text-3xl font-semibold">{completude} %</div>
                            <div className="mt-2 h-1.5 rounded-full bg-[#E0F2FE]">
                                <div className="h-1.5 rounded-full bg-[#0284C7]" style={{ width: `${completude}%` }} />
                            </div>
                        </div>

                        <div className="rounded-[20px] border border-[#D6EAF8] bg-white p-5">
                            <div className="font-mono text-xs font-semibold text-[#0284C7]">CONTRÔLES DE COHÉRENCE</div>
                            <ul className="mt-2 flex flex-col gap-2 text-sm">
                                {controles.map((controle) => (
                                    <li
                                        key={controle.texte}
                                        className={controle.niveau === 'ok' ? 'text-[#166534]' : 'text-[#B45309]'}
                                    >
                                        {controle.texte}
                                    </li>
                                ))}
                            </ul>
                        </div>

                        {fiche.formalite === 'autorisation' ? (
                            <div className="rounded-[20px] border border-[#FED7AA] bg-[#FFF7ED] p-5 text-sm text-[#7C2D12]">
                                <div className="font-mono text-xs font-semibold">NON AUTORISÉ À DÉMARRER</div>
                                <p className="mt-1">
                                    Tant que l'autorisation de l'APDP n'est pas enregistrée (art. 407). Formalité indicative, à
                                    confirmer par un juriste.
                                </p>
                            </div>
                        ) : null}
                    </aside>
                </div>
            </div>
        </>
    );
}

RegistreFiche.layout = (props: { team: { name: string; slug: string }; fiche: { id: number; nom: string } }) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: dashboard(props.team.slug) },
        { title: 'Registre', href: `/${props.team.slug}/registre` },
        { title: props.fiche.nom, href: `/${props.team.slug}/registre/${props.fiche.id}` },
    ],
});