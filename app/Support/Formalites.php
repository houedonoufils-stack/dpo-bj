<?php

namespace App\Support;

use App\Enums\EtapeFiche;
use App\Enums\PermissionConformite;
use App\Models\Formalite;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use Carbon\CarbonInterface;

/**
 * Les règles des formalités APDP (cahier §3.2) : régimes, types de dossiers,
 * étapes du suivi et délais de l'art. 412.
 */
class Formalites
{
    /** Les régimes qui donnent lieu à un dossier, avec leur article. */
    public const REGIMES = [
        'declaration' => ['label' => 'Déclaration préalable', 'article' => 'art. 405', 'decision' => 'Récépissé'],
        'norme_simplifiee' => ['label' => 'Norme simplifiée', 'article' => 'art. 406', 'decision' => 'Récépissé'],
        'autorisation' => ['label' => 'Autorisation préalable', 'article' => 'art. 407', 'decision' => 'Autorisation'],
        'acte_reglementaire' => ['label' => 'Acte réglementaire (avis de l\'APDP)', 'article' => 'art. 411', 'decision' => 'Avis'],
    ];

    /** Les 4 types de dossiers des présentations du boss. */
    public const CATEGORIES = [
        'declaration_simple' => 'Déclaration simple',
        'videosurveillance' => 'Déclaration de vidéosurveillance',
        'plateforme' => 'Plateforme ou application mobile',
        'autorisation' => 'Demande d\'autorisation',
    ];

    /** Les modes de dépôt (art. 413). */
    public const MODES_DEPOT = [
        'electronique' => 'Dépôt électronique',
        'postal' => 'Envoi postal',
        'guichet' => 'Dépôt au guichet',
    ];

    /** Les étapes du suivi, dans l'ordre (le « suivi façon colis »). */
    public const ETAPES = [
        'en_preparation' => 'Dossier en préparation',
        'depose' => 'Déposé à l\'APDP',
        'accuse' => 'Accusé de réception reçu',
        'proroge' => 'Délai prorogé de 30 jours',
        'accorde' => 'Décision favorable',
        'refuse' => 'Décision défavorable',
    ];

    /** Délais de l'art. 412, en jours après l'accusé de réception. */
    public const JOURS_ALERTE = 45;

    public const JOURS_ECHEANCE = 60;

    public const JOURS_PROROGATION = 30;

    /** Le DPO (point focal de l'APDP, art. 432) et le responsable gèrent les dossiers. PROPOSITION. */
    public static function peutGerer(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    /** Le régime proposé pour une fiche : celui de la fiche, ou l'autorisation si un critère de l'art. 407 apparaît. */
    public static function regimeSuggere(Traitement $fiche): string
    {
        if ($fiche->formalite === 'autorisation' || $fiche->donnees_sensibles || $fiche->transfert_hors_benin) {
            return 'autorisation';
        }

        return 'declaration';
    }

    /** Le type de dossier proposé pour une fiche. */
    public static function categorieSuggeree(Traitement $fiche, string $regime): string
    {
        return match (true) {
            $regime === 'autorisation' => 'autorisation',
            str_contains((string) $fiche->type_slug, 'videosurveillance') => 'videosurveillance',
            str_contains((string) $fiche->type_slug, 'site-web') => 'plateforme',
            default => 'declaration_simple',
        };
    }

    /** Les fiches validées qui ne sont dans aucun dossier en cours ou accordé : elles peuvent entrer dans un nouveau dossier. */
    public static function fichesDisponibles(Team $team): Collection
    {
        return Traitement::where('team_id', $team->id)
            ->where('etape', EtapeFiche::Validee->value)
            ->whereDoesntHave('formalites', fn ($q) => $q->where('statut', '!=', 'refuse'))
            ->orderBy('nom')
            ->get();
    }

    /** Crée un dossier à partir de fiches validées de l'organisation. */
    public static function creer(User $user, Team $team, array $ficheIds, string $objet, string $regime, string $categorie): Formalite
    {
                // La limite de formulaires APDP de l'offre (page Tarifs)
        if (! $team->peutCreerFormulaire()) {
            throw ValidationException::withMessages(['fiches' => $team->messageLimiteFormulaires()]);
        }
        $fiches = self::fichesDisponibles($team)->whereIn('id', $ficheIds);

        if ($fiches->isEmpty() || $fiches->count() !== count(array_unique($ficheIds))) {
            throw ValidationException::withMessages([
                'fiches' => 'Choisissez des fiches validées de votre registre, qui ne sont pas déjà dans un dossier.',
            ]);
        }

        return DB::transaction(function () use ($user, $team, $fiches, $objet, $regime, $categorie) {
            $formalite = Formalite::create([
                'team_id' => $team->id,
                'objet' => $objet,
                'regime' => $regime,
                'categorie' => $categorie,
                'statut' => 'en_preparation',
                'cree_par' => $user->id,
            ]);

            foreach ($fiches as $fiche) {
                $formalite->traitements()->attach($fiche->id, ['version' => $fiche->version ?? 1]);
            }

            $formalite->evenements()->create([
                'user_id' => $user->id,
                'etape' => 'en_preparation',
                'date_etape' => now()->toDateString(),
                'note' => $fiches->count().' fiche(s) du registre.',
            ]);

            return $formalite;
        });
    }

    /**
     * Les actions possibles sur un dossier, selon son étape.
     *
     * @return list<string>
     */
    public static function actionsPossibles(User $user, Formalite $formalite): array
    {
        if (! self::peutGerer($user, $formalite->team)) {
            return [];
        }

        return match ($formalite->statut) {
            'en_preparation' => ['deposer'],
            'depose' => ['accuser'],
            'accuse' => ['proroger', 'decider'],
            'proroge' => ['decider'],
            default => [],
        };
    }

    /** Fait avancer un dossier d'une étape, avec les contrôles de dates. */
    public static function appliquer(User $user, Formalite $formalite, string $action, array $donnees): void
    {
        if (! in_array($action, self::actionsPossibles($user, $formalite), true)) {
            throw ValidationException::withMessages(['action' => 'Cette étape n\'est pas possible pour ce dossier.']);
        }

        $date = self::date($donnees['date'] ?? null);

        [$statut, $champs] = match ($action) {
            'deposer' => ['depose', [
                'mode_depot' => self::choix($donnees['mode_depot'] ?? null, self::MODES_DEPOT, 'mode_depot', 'Choisissez le mode de dépôt.'),
                'depose_le' => $date->toDateString(),
            ]],
            'accuser' => ['accuse', [
                'accuse_le' => self::pasAvant($date, $formalite->depose_le, 'L\'accusé de réception ne peut pas précéder le dépôt.')->toDateString(),
                'reference_apdp' => self::texte($donnees['reference_apdp'] ?? null, 'reference_apdp', 'Indiquez la référence donnée par l\'APDP.'),
            ]],
            'proroger' => ['proroge', [
                'proroge_le' => self::pasAvant($date, $formalite->accuse_le, 'La prorogation ne peut pas précéder l\'accusé de réception.')->toDateString(),
            ]],
            'decider' => self::decision($formalite, $date, $donnees),
        };

        DB::transaction(function () use ($user, $formalite, $statut, $champs, $date, $donnees) {
            $formalite->update([...$champs, 'statut' => $statut]);

            $formalite->evenements()->create([
                'user_id' => $user->id,
                'etape' => $statut,
                'date_etape' => $date->toDateString(),
                'note' => trim((string) ($donnees['note'] ?? '')) ?: null,
            ]);
        });
    }

    /** L'échéance de l'art. 412 : J+60 après l'accusé, J+90 si le délai a été prorogé. */
    public static function echeance(Formalite $formalite): ?CarbonInterface
    {
        if ($formalite->accuse_le === null) {
            return null;
        }

        $jours = self::JOURS_ECHEANCE + ($formalite->proroge_le ? self::JOURS_PROROGATION : 0);

        return $formalite->accuse_le->copy()->addDays($jours);
    }

    /**
     * L'état du délai, pour un dossier qui attend la décision de l'APDP.
     *
     * @return array{etat: string, jours: int, echeance: string}|null
     */
    public static function etatDelai(Formalite $formalite, ?CarbonInterface $aujourdhui = null): ?array
    {
        $echeance = self::echeance($formalite);

        if ($echeance === null || ! in_array($formalite->statut, ['accuse', 'proroge'], true)) {
            return null;
        }

        $aujourdhui = ($aujourdhui ?? now())->copy()->startOfDay();
        $alerte = $formalite->accuse_le->copy()->addDays(self::JOURS_ALERTE);
        $jours = (int) $aujourdhui->diffInDays($echeance, false);

        $etat = match (true) {
            $aujourdhui->gt($echeance) => 'depasse',
            $aujourdhui->gte($alerte) => 'alerte',
            default => 'en_cours',
        };

        return ['etat' => $etat, 'jours' => $jours, 'echeance' => $echeance->format('d/m/Y')];
    }

    /**
     * Le statut d'une fiche face aux formalités (blocage visuel du §3.2).
     *
     * @return array{code: string, texte: string}|null
     */
    public static function statutFiche(Traitement $fiche): ?array
    {
        $dossier = $fiche->formalites()->where('statut', '!=', 'refuse')->first();
        if ($dossier?->statut === 'accorde') {
            return ['code' => 'en_regle', 'texte' => self::REGIMES[$dossier->regime]['decision'].' n° '.$dossier->numero_decision.' enregistré(e).'];
        }

        $regime = $dossier?->regime ?? match ($fiche->formalite) {
            'autorisation' => 'autorisation',
            'declaration', 'norme_simplifiee' => 'declaration',
            default => null,
        };

        return match ($regime) {
            'autorisation', 'acte_reglementaire' => ['code' => 'non_autorise', 'texte' => 'Non autorisé à démarrer tant que la décision de l\'APDP n\'est pas enregistrée.'],
            'declaration', 'norme_simplifiee' => ['code' => 'attente_recepisse', 'texte' => 'En attente de récépissé tant qu\'il n\'est pas enregistré.'],
            default => null,
        };
    }

    // ---------- Petites aides de contrôle ----------

    private static function decision(Formalite $formalite, Carbon $date, array $donnees): array
    {
        $decision = self::choix($donnees['decision'] ?? null, ['favorable' => 1, 'defavorable' => 1], 'decision', 'Choisissez la décision de l\'APDP.');
        $numero = trim((string) ($donnees['numero_decision'] ?? '')) ?: null;

        if ($decision === 'favorable' && $numero === null) {
            throw ValidationException::withMessages(['numero_decision' => 'Indiquez le numéro du récépissé ou de l\'autorisation.']);
        }

        return [$decision === 'favorable' ? 'accorde' : 'refuse', [
            'decision' => $decision,
            'decision_le' => self::pasAvant($date, $formalite->accuse_le, 'La décision ne peut pas précéder l\'accusé de réception.')->toDateString(),
            'numero_decision' => $numero,
        ]];
    }

    private static function date(mixed $valeur): Carbon
    {
        try {
            $date = Carbon::parse((string) $valeur)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['date' => 'Indiquez une date valide.']);
        }

        if ($valeur === null || $valeur === '' || $date->gt(now()->startOfDay())) {
            throw ValidationException::withMessages(['date' => 'Indiquez la date de l\'étape (pas dans le futur).']);
        }

        return $date;
    }

    private static function pasAvant(CarbonInterface $date, ?CarbonInterface $reference, string $message): CarbonInterface
    {
        if ($reference !== null && $date->lt($reference->copy()->startOfDay())) {
            throw ValidationException::withMessages(['date' => $message]);
        }

        return $date;
    }

    private static function choix(mixed $valeur, array $liste, string $champ, string $message): string
    {
        if (! is_string($valeur) || ! array_key_exists($valeur, $liste)) {
            throw ValidationException::withMessages([$champ => $message]);
        }

        return $valeur;
    }

    private static function texte(mixed $valeur, string $champ, string $message): string
    {
        $texte = trim((string) $valeur);

        if ($texte === '' || mb_strlen($texte) > 100) {
            throw ValidationException::withMessages([$champ => $message]);
        }

        return $texte;
    }
}