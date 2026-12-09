<?php

namespace App\Support;

use App\Enums\EtapeFiche;
use App\Enums\PermissionConformite;
use App\Enums\RoleConformite;
use App\Models\RapportAnnuel;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Les règles du rapport annuel à l'APDP (cahier §3.10, art. 387).
 * Module « Rapport annuel à l'APDP » des offres Avancé et Pro (page Tarifs).
 */
class RapportsAnnuels
{
    // ---------- Les droits ----------

    public static function moduleActif(Team $team): bool
    {
        return $team->aModule('rapport_annuel');
    }

    public static function peutVoir(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::Consulter);
    }

    /** Préparer le rapport : le DPO et le responsable. */
    public static function peutGerer(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    /** Finaliser : le responsable du traitement, à qui l'art. 387 impose le rapport (proposition, comme la signature des fiches). */
    public static function peutFinaliser(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    // ---------- Créer et remplir ----------

    public static function creer(User $user, Team $team, mixed $annee): RapportAnnuel
    {
        $annee = (int) $annee;

        if ($annee < 2018 || $annee > (int) now()->year) {
            throw ValidationException::withMessages(['annee' => "Choisissez une année entre 2018 et l'année en cours."]);
        }

        if ($team->rapportsAnnuels()->where('annee', $annee)->exists()) {
            throw ValidationException::withMessages(['annee' => "Le rapport {$annee} existe déjà."]);
        }

        return RapportAnnuel::create([
            'team_id' => $team->id,
            'annee' => $annee,
            'securite' => [],
            'demandes' => array_fill_keys(array_keys(config('rapport_annuel.demandes', [])), 0),
            'statut' => 'brouillon',
            'cree_par' => $user->id,
        ]);
    }

    /** Enregistre ce que l'organisation saisit : la check-list de sécurité, les demandes, le bilan. */
    public static function enregistrer(RapportAnnuel $rapport, array $donnees): void
    {
        self::verifierBrouillon($rapport);

        $securite = array_values(array_intersect(array_keys(config('rapport_annuel.securite', [])), (array) ($donnees['securite'] ?? [])));

        $demandes = [];
        foreach (array_keys(config('rapport_annuel.demandes', [])) as $cle) {
            $valeur = $donnees['demandes'][$cle] ?? 0;
            $demandes[$cle] = max(0, min(1000000, (int) $valeur));
        }

        $commentaire = trim((string) ($donnees['commentaire'] ?? ''));

        $rapport->update([
            'securite' => $securite,
            'demandes' => $demandes,
            'commentaire' => $commentaire === '' ? null : $commentaire,
        ]);
    }

    // ---------- Le contenu (§3.10 : généré à partir des données saisies) ----------

    /** Le contenu à afficher : la copie figée si le rapport est finalisé, sinon les chiffres du moment. */
    public static function contenu(RapportAnnuel $rapport): array
    {
        return $rapport->estFinalise() && $rapport->contenu_fige
            ? $rapport->contenu_fige
            : self::collecter($rapport);
    }

    /** Collecte les chiffres de l'année à partir des modules de Sitael. */
    public static function collecter(RapportAnnuel $rapport): array
    {
        $team = $rapport->team;
        $debut = $rapport->debut();
        $fin = $rapport->fin();
        $dansAnnee = fn (?CarbonInterface $date) => $date !== null && $date->between($debut, $fin);
        

        // 1. L'organisation et son DPO
        $dpos = $team->members()->wherePivot('role_conformite', RoleConformite::Dpo->value)->pluck('name')->all();

        // 2. Le registre
        $fiches = $team->traitements()->get();

        // 3. Les formalités
        $formalites = $team->formalites()->get();

        $contenu = [
            'annee' => $rapport->annee,
            'genere_le' => now()->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i'),
            'organisation' => [
                'nom' => $team->name,
                
                'dpo' => $dpos === [] ? null : implode(', ', $dpos),
                'membres' => $team->members()->count(),
            ],
            'registre' => [
                'total' => $fiches->count(),
                'validees' => $fiches->where('etape', EtapeFiche::Validee)->count(),
                'sensibles' => $fiches->where('donnees_sensibles', true)->count(),
                'transferts' => $fiches->where('transfert_hors_benin', true)->count(),
                'creees_dans_annee' => $fiches->filter(fn ($f) => $dansAnnee($f->created_at))->count(),
            ],
            'formalites' => [
                'deposees' => $formalites->filter(fn ($f) => $dansAnnee($f->depose_le))->count(),
                'accordees' => $formalites->filter(fn ($f) => $f->statut === 'accorde' && $dansAnnee($f->decision_le))->count(),
                'refusees' => $formalites->filter(fn ($f) => $f->statut === 'refuse' && $dansAnnee($f->decision_le))->count(),
                'en_attente' => $formalites->whereIn('statut', ['depose', 'accuse', 'proroge'])->count(),
            ],
            'demandes' => $rapport->demandes ?? [],
            'securite' => $rapport->securite ?? [],
            'commentaire' => $rapport->commentaire,
            'sensibilisation' => Sensibilisations::moduleActif($team)
                ? Sensibilisations::bilan($team, $rapport->debut(), $rapport->fin())
                : null,
        ];

        // 5. Les violations (module Pro)
        if (Violations::moduleActif($team)) {
            $violations = $team->violations()->get()->filter(fn ($v) => $dansAnnee($v->decouverte_le));

            $contenu['violations'] = [
                'total' => $violations->count(),
                'risque_eleve' => $violations->where('niveau_risque', 'risque_eleve')->count(),
                'notifiees_apdp' => $violations->whereNotNull('notifiee_apdp_le')->count(),
                'notifiees_72h' => $violations->filter(fn ($v) => $v->notifiee_apdp_le !== null
                    && $v->notifiee_apdp_le->lte($v->decouverte_le->copy()->addHours(Violations::HEURES_CIBLE)))->count(),
                'cloturees' => $violations->where('statut', 'cloturee')->count(),
            ];
        } else {
            $contenu['violations'] = null;
        }

        // 6. Les analyses d'impact (module Pro)
        if (AnalysesImpact::moduleActif($team)) {
            $aipds = $team->aipds()->get();

            $contenu['aipd'] = [
                'terminees' => $aipds->where('statut', 'terminee')->count(),
                'en_cours' => $aipds->where('statut', 'en_cours')->count(),
                'manquantes' => $fiches->filter(fn ($f) => AnalysesImpact::manquantePour($f))->count(),
            ];
        } else {
            $contenu['aipd'] = null;
        }

        // 7. Les contrôles et procédures (module Avancé et Pro)
        if (ProceduresApdp::moduleActif($team)) {
            $procedures = $team->proceduresApdp()->get()->filter(fn ($p) => $dansAnnee($p->recue_le));

            $contenu['procedures'] = [
                'total' => $procedures->count(),
                'par_type' => collect(ProceduresApdp::types())
                    ->map(fn ($r, $type) => ['label' => $r['label'], 'nombre' => $procedures->where('type', $type)->count()])
                    ->filter(fn ($l) => $l['nombre'] > 0)
                    ->values()
                    ->all(),
                'closes' => $procedures->where('statut', 'close')->count(),
            ];
        } else {
            $contenu['procedures'] = null;
        }

        return $contenu;
    }

    // ---------- Finaliser et transmettre ----------

    /** @return list<string> Ce qui manque avant de finaliser. */
    public static function manques(RapportAnnuel $rapport): array
    {
        $manques = [];

        if (empty($rapport->securite)) {
            $manques[] = 'la check-list de sécurité (au moins une mesure)';
        }

        if (empty($rapport->commentaire)) {
            $manques[] = 'le bilan et les actions prévues';
        }

        return $manques;
    }

    /** Finalise : la copie figée est enregistrée, le rapport ne change plus. */
    public static function finaliser(User $user, RapportAnnuel $rapport): void
    {
        self::verifierBrouillon($rapport);

        if (! self::peutFinaliser($user, $rapport->team)) {
            throw ValidationException::withMessages(['finaliser' => 'Seul le responsable du traitement peut finaliser le rapport.']);
        }

        $manques = self::manques($rapport);

        if ($manques !== []) {
            throw ValidationException::withMessages(['finaliser' => 'Avant de finaliser : '.implode(' ; ', $manques).'.']);
        }

        $rapport->update([
            'contenu_fige' => self::collecter($rapport),
            'statut' => 'finalise',
            'finalise_le' => now(),
            'finalise_par' => $user->id,
        ]);
    }

    /** Enregistre la date d'envoi à l'APDP (preuve). */
    public static function marquerTransmis(RapportAnnuel $rapport, mixed $date): void
    {
        if (! $rapport->estFinalise()) {
            throw ValidationException::withMessages(['date' => "Finalisez d'abord le rapport."]);
        }

        try {
            $le = Carbon::parse((string) $date)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['date' => 'Indiquez une date valide.']);
        }

        if ($date === null || $date === '' || $le->gt(today()) || $le->lt($rapport->finalise_le->copy()->startOfDay())) {
            throw ValidationException::withMessages(['date' => "La date d'envoi doit être entre la finalisation et aujourd'hui."]);
        }

        $rapport->update(['transmis_le' => $le]);
    }

    // ---------- Le rappel (tableau de bord) ----------

    /**
     * Le rapport de l'année passée est-il à préparer ? Entre le rappel (15 janvier) et l'échéance,
     * s'il n'existe pas ou n'est pas finalisé.
     *
     * @return array{annee: int, echeance: string, existe: bool}|null
     */
    public static function aPreparer(Team $team, ?CarbonInterface $aujourdhui = null): ?array
    {
        $aujourdhui = ($aujourdhui ?? today())->copy()->startOfDay();
        $annee = (int) $aujourdhui->year - 1;
        $rappel = config('rapport_annuel.rappel_a_partir_du', ['mois' => 1, 'jour' => 15]);
        $debutRappel = Carbon::create($aujourdhui->year, $rappel['mois'], $rappel['jour']);

        $rapport = $team->rapportsAnnuels()->where('annee', $annee)->first();
        $echeance = ($rapport ?? new RapportAnnuel(['annee' => $annee]))->echeance();

        if ($aujourdhui->lt($debutRappel) || $rapport?->estFinalise()) {
            return null;
        }

        return ['annee' => $annee, 'echeance' => $echeance->format('d/m/Y'), 'existe' => $rapport !== null];
    }

    private static function verifierBrouillon(RapportAnnuel $rapport): void
    {
        if ($rapport->estFinalise()) {
            throw ValidationException::withMessages(['statut' => 'Ce rapport est finalisé : il ne peut plus être modifié.']);
        }
    }
}