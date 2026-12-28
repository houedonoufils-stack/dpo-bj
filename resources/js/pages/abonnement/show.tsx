import { Head, Link, router } from '@inertiajs/react';
import { Check, Download } from 'lucide-react';
import { useState } from 'react';
import { edit as pageOrganisation, index as organisations } from '@/routes/teams';

type Offre = {
    slug: string;
    nom: string;
    prixHt: string;
    prixTtc: string;
    inclus: string[];
};

type Paiement = {
    id: number;
    date: string;
    offre: string;
    periode: string | null;
    montant: string;
    statut: 'en_attente' | 'paye' | 'refuse' | 'annule';
    statutLibelle: string;
    numero: string | null;
    recu: string | null;
};

type Props = {
    team: { name: string; slug: string; enEssai: boolean; essaiJusquAu: string | null };
    actif: { offre: string; nom: string; finLe: string } | null;
    enAttente: { nom: string; prixTtc: string } | null;
    resultatPaiement: Paiement['statut'] | null;
    resume: { nombre: number; total: string };
    paiements: Paiement[];
    offres: Offre[];
};

const COULEURS_STATUT: Record<Paiement['statut'], string> = {
    paye: 'bg-[#DCFCE7] text-[#166534]',
    en_attente: 'bg-[#E0F2FE] text-[#075985]',
    refuse: 'bg-[#FEE2E2] text-[#991B1B]',
    annule: 'bg-[#F1F5F9] text-[#475569]',
};

const RESULTATS: Record<Paiement['statut'], { classe: string; texte: string }> = {
    paye: {
        classe: 'border-[#86EFAC] bg-[#F0FDF4] text-[#14532D]',
        texte: 'Paiement réussi. Merci ! Votre abonnement est actif, et votre reçu est disponible ci-dessous.',
    },
    en_attente: {
        classe: 'border-[#BAE6FD] bg-[#F0F9FF] text-[#0C4A6E]',
        texte: "Votre paiement est en cours de vérification. Rechargez la page dans quelques instants.",
    },
    refuse: {
        classe: 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]',
        texte: "Le paiement a échoué. Aucun montant n'a été prélevé. Vous pouvez réessayer.",
    },
    annule: {
        classe: 'border-[#E2E8F0] bg-[#F8FAFC] text-[#334155]',
        texte: 'Le paiement a été annulé. Vous pouvez réessayer quand vous voulez.',
    },
};

export default function AbonnementShow({ team, actif, enAttente, resultatPaiement, resume, paiements, offres }: Props) {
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

                {/* Résultat du paiement, au retour de FedaPay */}
                {resultatPaiement && (
                    <div
                        className={`rounded-2xl border p-4 text-sm ${RESULTATS[resultatPaiement].classe}`}
                        data-test={`resultat-${resultatPaiement}`}
                    >
                        {RESULTATS[resultatPaiement].texte}
                    </div>
                )}

                {/* Situation actuelle */}
                {actif ? (
                    <div className="rounded-2xl border border-[#86EFAC] bg-[#F0FDF4] p-4 text-sm text-[#14532D]" data-test="abonnement-actif">
                        <span className="font-mono text-xs font-semibold">ABONNEMENT ACTIF</span>
                        <p className="mt-1">
                            Offre <b>{actif.nom}</b>, valable jusqu'au <b>{actif.finLe}</b>.
                        </p>
                    </div>
                ) : null}

                {enAttente ? (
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
                ) : !actif && team.enEssai && team.essaiJusquAu ? (
                    <div className="rounded-2xl border border-[#BAE6FD] bg-[#F0F9FF] p-4 text-sm text-[#0C4A6E]">
                        <span className="font-mono text-xs font-semibold text-[#0369A1]">ESSAI GRATUIT</span>
                        <p className="mt-1">
                            Votre organisation est en essai jusqu'au <b>{team.essaiJusquAu}</b>. Choisissez une offre
                            pour continuer ensuite.
                        </p>
                    </div>
                ) : !actif ? (
                    <div className="rounded-2xl border border-[#BBF7D0] bg-[#F0FDF4] p-4 text-sm text-[#14532D]" data-test="organisation-acceptee">
                        <span className="font-mono text-xs font-semibold text-[#15803D]">ORGANISATION ACCEPTÉE</span>
                        <p className="mt-1">
                            L'équipe dpo.bj a vérifié votre organisation. Choisissez votre offre et payez-la pour commencer
                            à travailler dans Sitael.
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

                                <button
                                    type="button"
                                    onClick={() => choisir(offre.slug)}
                                    disabled={envoi !== null}
                                    data-test={`choisir-${offre.slug}`}
                                    className={
                                        'rounded-full px-4 py-2.5 font-bold disabled:opacity-60 ' +
                                        (actuelle
                                            ? 'bg-[#DCFCE7] text-[#166534] hover:bg-[#BBF7D0]'
                                            : 'bg-[#0369A1] text-white hover:bg-[#075985]')
                                    }
                                >
                                    {envoi === offre.slug
                                        ? 'Un instant…'
                                        : actuelle
                                          ? 'Renouveler'
                                          : `Choisir ${offre.nom}`}
                                </button>
                            </section>
                        );
                    })}
                </div>

                <p className="text-xs text-[#3B5470]">
                    TVA de 18 % en sus. Paiement sécurisé par FedaPay : Mobile Money (MTN, Moov, Celtiis) ou carte
                    bancaire.
                </p>

                {/* Historique des paiements */}
                <section className="rounded-[22px] border border-[#BAE6FD] bg-white p-6" data-test="historique">
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 className="text-xl font-extrabold">Historique des paiements</h2>
                        <p className="text-sm text-[#3B5470]" data-test="resume">
                            <b>{resume.nombre}</b> paiement{resume.nombre > 1 ? 's' : ''} effectué
                            {resume.nombre > 1 ? 's' : ''} · <b>{resume.total}</b> au total
                        </p>
                    </div>

                    {paiements.length === 0 ? (
                        <p className="mt-4 text-sm text-[#3B5470]">Aucun paiement pour le moment.</p>
                    ) : (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-[#3B5470]">
                                    <tr className="border-b border-[#E0F2FE]">
                                        <th className="p-2 font-medium">Date</th>
                                        <th className="p-2 font-medium">Offre</th>
                                        <th className="p-2 font-medium">Période couverte</th>
                                        <th className="p-2 font-medium">Montant TTC</th>
                                        <th className="p-2 font-medium">Statut</th>
                                        <th className="p-2 font-medium">Reçu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {paiements.map((p) => (
                                        <tr key={p.id} className="border-b border-[#F0F9FF] last:border-0">
                                            <td className="p-2 whitespace-nowrap">{p.date}</td>
                                            <td className="p-2">{p.offre}</td>
                                            <td className="p-2 whitespace-nowrap">{p.periode ?? '—'}</td>
                                            <td className="p-2 whitespace-nowrap">{p.montant}</td>
                                            <td className="p-2">
                                                <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${COULEURS_STATUT[p.statut]}`}>
                                                    {p.statutLibelle}
                                                </span>
                                            </td>
                                            <td className="p-2">
                                                {p.recu ? (
                                                    <a
                                                        href={p.recu}
                                                        className="inline-flex items-center gap-1 text-[#0369A1] underline"
                                                        data-test={`recu-${p.id}`}
                                                    >
                                                        <Download className="h-4 w-4" />
                                                        {p.numero}
                                                    </a>
                                                ) : (
                                                    '—'
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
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