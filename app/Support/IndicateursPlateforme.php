<?php

namespace App\Support;

use App\Enums\StatutAbonnement;
use App\Enums\StatutPaiement;
use App\Models\Abonnement;
use App\Models\Formalite;
use App\Models\Paiement;
use App\Models\Team;
use App\Models\Violation;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/**
 * Les chiffres du tableau de bord du back-office (vue globale de l'admin).
 *
 * Uniquement des NOMBRES : jamais le contenu des registres, violations ou AIPD des clients.
 */
class IndicateursPlateforme
{
    /**
     * Les 6 objectifs à 12 mois, chacun avec sa valeur, sa cible et s'il est atteint.
     *
     * @return array<string, array{valeur: int|float|null, cible: int|float, atteint: bool|null, detail: string}>
     */
    public static function objectifs(?CarbonInterface $maintenant = null): array
    {
        $maintenant ??= Date::now();
        $cibles = Reglages::objectifs();

        $actives = self::organisationsActives($maintenant);
        $conversion = self::conversionEssai($maintenant);
        $delai = self::delaiPremierPlan();
        $dossiers = Formalite::query()->count();
        $violations = self::violationsDans72h();
        $resiliation = self::resiliationMensuelle($maintenant);

        return [
            'organisations_actives' => [
                'valeur' => $actives,
                'cible' => $cibles['organisations_actives'],
                'atteint' => $actives >= $cibles['organisations_actives'],
                'detail' => 'Abonnement payé et encore valable',
            ],
            'conversion_essai' => [
                'valeur' => $conversion['taux'],
                'cible' => $cibles['conversion_essai'],
                'atteint' => $conversion['taux'] === null ? null : $conversion['taux'] >= $cibles['conversion_essai'],
                'detail' => "{$conversion['payes']} abonnées sur {$conversion['essais']} essais terminés",
            ],
            'delai_premier_plan_jours' => [
                'valeur' => $delai['jours'],
                'cible' => $cibles['delai_premier_plan_jours'],
                'atteint' => $delai['jours'] === null ? null : $delai['jours'] <= $cibles['delai_premier_plan_jours'],
                'detail' => "De la création à la fin de l'onboarding ({$delai['organisations']} organisations)",
            ],
            'dossiers_apdp' => [
                'valeur' => $dossiers,
                'cible' => $cibles['dossiers_apdp'],
                'atteint' => $dossiers >= $cibles['dossiers_apdp'],
                'detail' => 'Dossiers de formalités créés dans Sitael',
            ],
            'violations_72h' => [
                'valeur' => $violations['taux'],
                'cible' => $cibles['violations_72h'],
                'atteint' => $violations['taux'] === null ? null : $violations['taux'] >= $cibles['violations_72h'],
                'detail' => "{$violations['dans72h']} notifiées dans les 72 h sur {$violations['notifiees']}",
            ],
            'resiliation_mensuelle' => [
                'valeur' => $resiliation['taux'],
                'cible' => $cibles['resiliation_mensuelle'],
                'atteint' => $resiliation['taux'] === null ? null : $resiliation['taux'] <= $cibles['resiliation_mensuelle'],
                'detail' => "{$resiliation['non_renouvelees']} non renouvelées sur {$resiliation['actives_debut']} actives au 1er du mois",
            ],
        ];
    }

    /**
     * L'activité : argent encaissé, essais, violations en cours.
     *
     * @return array{mois: array{ttc: int, tva: int, nombre: int}, annee: array{ttc: int, tva: int, nombre: int}, essais_en_cours: int, essais_bientot_finis: int, violations_en_cours: int}
     */
    public static function activite(?CarbonInterface $maintenant = null): array
    {
        $maintenant ??= Date::now();

        $essais = self::essaisEnCours($maintenant);

        return [
            'mois' => self::encaisse($maintenant->copy()->startOfMonth(), $maintenant),
            'annee' => self::encaisse($maintenant->copy()->startOfYear(), $maintenant),
            'essais_en_cours' => (clone $essais)->count(),
            'essais_bientot_finis' => (clone $essais)->where('essai_jusqu_au', '<=', $maintenant->copy()->addDays(Reglages::get('alertes.essai_relance_jours')))->count(),
            // Nombre seulement, pour la ligne prioritaire du support (cahier 4.4)
            'violations_en_cours' => Violation::query()->whereNull('cloturee_le')->count(),
        ]; 
    }

    /** Les organisations en essai (pas l'espace personnel), sans abonnement payé en cours. */
    public static function essaisEnCours(CarbonInterface $maintenant): \Illuminate\Database\Eloquent\Builder
    {
        return Team::query()
            ->where('is_personal', false)
            ->where('essai_jusqu_au', '>=', $maintenant)
            ->whereDoesntHave('abonnements', fn ($q) => self::actifs($q, $maintenant));
    }

    /** Les abonnements payés encore valables à cette date. */
    public static function actifs($requete, CarbonInterface $date)
    {
        return $requete
            ->where('statut', StatutAbonnement::Actif->value)
            ->whereDate('fin_le', '>=', $date->toDateString());
    }

        /**
     * La situation d'une organisation, pour le back-office.
     *
     * @return array{libelle: string, couleur: string, jusquau: CarbonInterface|null}
     */
    public static function situation(Team $team, ?CarbonInterface $maintenant = null): array
    {
        $maintenant ??= Date::now();

        // Un abonnement payé encore valable (le plus lointain, renouvellement compris)
        if ($actif = $team->abonnementActif()) {
            $bientot = $actif->fin_le->lte($maintenant->copy()->addDays(30));

            return [
                'libelle' => $bientot ? 'Expire bientôt' : 'Actif',
                'couleur' => $bientot ? 'warning' : 'success',
                'jusquau' => $actif->fin_le,
            ];
        }

        // Pas encore acceptée par l'équipe dpo.bj, ou refusée (décision du boss, 22/12)
        if (! $team->estAcceptee()) {
            return [
                'libelle' => $team->validation->label(),
                'couleur' => $team->validation->couleur(),
                'jusquau' => null,
            ];
        }

        // Ancien essai gratuit (supprimé le 22/12), avec ou sans offre choisie
        if ($team->essai_jusqu_au !== null && $team->essai_jusqu_au->gte($maintenant)) {
            $aPayer = $team->abonnementEnAttente() !== null;

            return [
                'libelle' => $aPayer ? 'Essai · à payer' : 'Essai',
                'couleur' => 'info',
                'jusquau' => $team->essai_jusqu_au,
            ];
        }

        // A déjà payé, mais l'abonnement est fini
        $derniereFin = $team->abonnements()->where('statut', StatutAbonnement::Actif->value)->max('fin_le');

        if ($derniereFin !== null) {
            return ['libelle' => 'Expiré', 'couleur' => 'danger', 'jusquau' => Date::parse($derniereFin)];
        }

        // Acceptée, jamais payée : « Essai terminé » seulement pour les anciennes organisations en essai
        if ($team->essai_jusqu_au === null) {
            $aPayer = $team->abonnementEnAttente() !== null;

            return ['libelle' => $aPayer ? 'Acceptée · à payer' : 'Acceptée · sans offre', 'couleur' => 'info', 'jusquau' => null];
        }

        return ['libelle' => 'Essai terminé', 'couleur' => 'gray', 'jusquau' => $team->essai_jusqu_au];
    }

    private static function organisationsActives(CarbonInterface $maintenant): int
    {
        return self::actifs(Abonnement::query(), $maintenant)
            ->whereHas('team', fn ($q) => $q->where('is_personal', false))
            ->distinct()
            ->count('team_id');
    }

    /** @return array{taux: int|null, payes: int, essais: int} */
    private static function conversionEssai(CarbonInterface $maintenant): array
    {
        $essaisTermines = Team::query()
            ->where('is_personal', false)
            ->whereNotNull('essai_jusqu_au')
            ->where('essai_jusqu_au', '<', $maintenant);

        $essais = (clone $essaisTermines)->count();
        $payes = (clone $essaisTermines)
            ->whereHas('abonnements', fn ($q) => $q->where('statut', StatutAbonnement::Actif->value))
            ->count();

        return ['taux' => self::pourcentage($payes, $essais), 'payes' => $payes, 'essais' => $essais];
    }

    /** @return array{jours: float|null, organisations: int} */
    private static function delaiPremierPlan(): array
    {
        // Calcul en PHP : il marche pareil sur SQLite (tests), PostgreSQL (local) et MySQL (en ligne)
        $durees = Team::query()
            ->where('is_personal', false)
            ->whereNotNull('onboarding_termine_le')
            ->get(['created_at', 'onboarding_termine_le'])
            ->map(fn (Team $t) => max(0, $t->created_at->diffInMinutes($t->onboarding_termine_le)) / 1440);

        return [
            'jours' => $durees->isEmpty() ? null : round($durees->avg(), 1),
            'organisations' => $durees->count(),
        ];
    }

    /** @return array{taux: int|null, dans72h: int, notifiees: int} */
    private static function violationsDans72h(): array
    {
        $notifiees = Violation::query()->whereNotNull('notifiee_apdp_le')->get(['decouverte_le', 'notifiee_apdp_le']);

        $dans72h = $notifiees
            ->filter(fn (Violation $v) => $v->decouverte_le->diffInMinutes($v->notifiee_apdp_le) <= Violations::HEURES_CIBLE * 60)
            ->count();

        return ['taux' => self::pourcentage($dans72h, $notifiees->count()), 'dans72h' => $dans72h, 'notifiees' => $notifiees->count()];
    }

    /** @return array{taux: int|null, non_renouvelees: int, actives_debut: int} */
    private static function resiliationMensuelle(CarbonInterface $maintenant): array
    {
        $debutMois = $maintenant->copy()->startOfMonth();

        $activesDebut = Abonnement::query()
            ->where('statut', StatutAbonnement::Actif->value)
            ->whereDate('debut_le', '<=', $debutMois->toDateString())
            ->whereDate('fin_le', '>=', $debutMois->toDateString())
            ->whereHas('team', fn ($q) => $q->where('is_personal', false))
            ->distinct()
            ->pluck('team_id');

        $encoreActives = self::actifs(Abonnement::query(), $maintenant)
            ->whereIn('team_id', $activesDebut)
            ->distinct()
            ->count('team_id');

        $nonRenouvelees = $activesDebut->count() - $encoreActives;

        return [
            'taux' => self::pourcentage($nonRenouvelees, $activesDebut->count()),
            'non_renouvelees' => $nonRenouvelees,
            'actives_debut' => $activesDebut->count(),
        ];
    }

    /** @return array{ttc: int, tva: int, nombre: int} */
    private static function encaisse(CarbonInterface $depuis, CarbonInterface $jusqua): array
    {
        $payes = Paiement::query()
            ->where('statut', StatutPaiement::Paye->value)
            ->whereBetween('paye_le', [$depuis, $jusqua]);

        return [
            'ttc' => (int) (clone $payes)->sum('montant_ttc'),
            'tva' => (int) (clone $payes)->sum('tva'),
            'nombre' => (clone $payes)->count(),
        ];
    }

    /** Un pourcentage entier, ou null quand il n'y a encore rien à mesurer. */
    private static function pourcentage(int $partie, int $total): ?int
    {
        return $total === 0 ? null : (int) round($partie * 100 / $total);
    }
}