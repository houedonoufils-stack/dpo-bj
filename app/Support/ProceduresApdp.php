<?php

namespace App\Support;

use App\Enums\PermissionConformite;
use App\Models\ProcedureApdp;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Les règles des procédures de l'APDP : contrôles, mises en demeure, injonctions,
 * observations et sanctions (cahier §3.12, art. 452, 456, 457 à 459, 486 à 489).
 * Module « Prise en compte des injonctions de l'APDP » des offres Avancé et Pro (page Tarifs).
 */
class ProceduresApdp
{
    public const STATUTS = [
        'en_cours' => 'En cours',
        'repondue' => 'Réponse envoyée',
        'close' => 'Close',
    ];

    public const EVENEMENTS = [
        'recue' => "Reçue de l'APDP",
        'reponse' => 'Réponse envoyée',
        'note' => 'Note',
        'close' => 'Procédure close',
    ];

    // ---------- Les droits ----------

    public static function moduleActif(Team $team): bool
    {
        return $team->aModule('injonctions');
    }

    /** Voir : tout membre qui consulte la conformité (le lecteur peut préparer un contrôle). */
    public static function peutVoir(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::Consulter);
    }

    /** Enregistrer et suivre une procédure : le DPO et le responsable (proposition). */
    public static function peutGerer(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    /** @return array<string, array<string, mixed>> Les types (config/procedures_apdp.php). */
    public static function types(): array
    {
        return config('procedures_apdp.types', []);
    }

    // ---------- La procédure d'accueil d'un contrôle (§3.12) ----------

    /** Le texte de l'organisation, ou le modèle proposé s'il n'est pas encore rédigé. */
    public static function procedureAccueil(Team $team): string
    {
        return $team->procedure_accueil_controle ?: config('procedures_apdp.modele_accueil', '');
    }

    public static function enregistrerAccueil(Team $team, mixed $texte): void
    {
        $texte = trim((string) $texte);

        if ($texte === '' || mb_strlen($texte) > 10000) {
            throw ValidationException::withMessages(['procedure_accueil' => "Écrivez la procédure d'accueil (10 000 caractères au plus)."]);
        }

        $team->forceFill(['procedure_accueil_controle' => $texte])->save();
    }

    // ---------- Enregistrer une procédure ----------

    public static function enregistrer(User $user, Team $team, array $donnees): ProcedureApdp
    {
        $type = (string) ($donnees['type'] ?? '');
        $reglage = self::types()[$type] ?? null;

        if ($reglage === null) {
            throw ValidationException::withMessages(['type' => 'Choisissez le type de procédure.']);
        }

        $objet = trim((string) ($donnees['objet'] ?? ''));

        if ($objet === '' || mb_strlen($objet) > 200) {
            throw ValidationException::withMessages(['objet' => "Résumez ce que demande l'APDP (200 caractères au plus)."]);
        }

        $recue = self::date($donnees['recue_le'] ?? null, 'recue_le');
        $delai = self::delai($reglage, $donnees['delai_jours'] ?? null);

        return DB::transaction(function () use ($user, $team, $type, $objet, $donnees, $recue, $delai) {
            $procedure = ProcedureApdp::create([
                'team_id' => $team->id,
                'type' => $type,
                'objet' => $objet,
                'reference_apdp' => self::texte($donnees['reference_apdp'] ?? null),
                'recue_le' => $recue,
                'delai_jours' => $delai,
                'echeance' => $delai === null ? null : $recue->copy()->addDays($delai),
                'statut' => 'en_cours',
                'cree_par' => $user->id,
            ]);

            self::journal($procedure, $user, 'recue', $recue, $procedure->reference_apdp ? "Référence : {$procedure->reference_apdp}" : null);

            return $procedure;
        });
    }

    /** Le délai selon le type : fixe (15 jours), plafonné (8 jours au plus), obligatoire ou facultatif. */
    private static function delai(array $reglage, mixed $saisi): ?int
    {
        if ($reglage['delai_fixe'] !== null) {
            return (int) $reglage['delai_fixe'];
        }

        $jours = $saisi === null || $saisi === '' ? null : (int) $saisi;

        if ($jours === null) {
            if ($reglage['delai_requis']) {
                throw ValidationException::withMessages(['delai_jours' => "Indiquez le délai fixé par l'APDP dans son courrier."]);
            }

            return null;
        }

        if ($jours < 1) {
            throw ValidationException::withMessages(['delai_jours' => 'Le délai doit être d\'au moins 1 jour.']);
        }

        if ($reglage['delai_max'] !== null && $jours > $reglage['delai_max']) {
            throw ValidationException::withMessages([
                'delai_jours' => "Ce délai est de {$reglage['delai_max']} jours au plus ({$reglage['article']}). Vérifiez le courrier de l'APDP.",
            ]);
        }

        return $jours;
    }

    // ---------- Suivre une procédure ----------

    /** Enregistre la réponse de l'organisation : mise en conformité, observations, exécution… */
    public static function repondre(User $user, ProcedureApdp $procedure, mixed $date, mixed $reponse): void
    {
        if (! $procedure->estEnCours()) {
            throw ValidationException::withMessages(['reponse' => 'La réponse est déjà enregistrée, ou la procédure est close.']);
        }

        $le = self::date($date, 'date');

        if ($le->lt($procedure->recue_le)) {
            throw ValidationException::withMessages(['date' => 'La réponse ne peut pas précéder la réception.']);
        }

        $texte = self::texte($reponse);

        if ($texte === null) {
            throw ValidationException::withMessages(['reponse' => 'Résumez la réponse envoyée à l\'APDP.']);
        }

        DB::transaction(function () use ($user, $procedure, $le, $texte) {
            $procedure->update(['repondue_le' => $le, 'reponse' => $texte, 'statut' => 'repondue']);
            self::journal($procedure, $user, 'reponse', $le, $texte);
        });
    }

    /** Ajoute une note à la chronologie (appel de l'APDP, pièce envoyée…). */
    public static function noter(User $user, ProcedureApdp $procedure, mixed $texte): void
    {
        $texte = self::texte($texte);

        if ($texte === null) {
            throw ValidationException::withMessages(['note' => 'Écrivez la note.']);
        }

        self::journal($procedure, $user, 'note', today(), $texte);
    }

    /** Clôt la procédure avec son issue : mise en demeure levée, décision, suites du contrôle… */
    public static function clore(User $user, ProcedureApdp $procedure, mixed $issue): void
    {
        if ($procedure->statut === 'close') {
            throw ValidationException::withMessages(['issue' => 'Cette procédure est déjà close.']);
        }

        $texte = self::texte($issue);

        if ($texte === null) {
            throw ValidationException::withMessages(['issue' => "Indiquez l'issue : mise en demeure levée, décision de l'APDP, suites du contrôle…"]);
        }

        DB::transaction(function () use ($user, $procedure, $texte) {
            $procedure->update(['issue' => $texte, 'statut' => 'close']);
            self::journal($procedure, $user, 'close', today(), $texte);
        });
    }

    // ---------- Le compte à rebours (§3.12) ----------

    /**
     * Le compte à rebours jusqu'à l'échéance, pour une procédure en attente de réponse.
     *
     * @return array{etat: string, jours: int, echeance: string}|null
     */
    public static function compteARebours(ProcedureApdp $procedure, ?CarbonInterface $aujourdhui = null): ?array
    {
        if ($procedure->echeance === null || ! $procedure->estEnCours()) {
            return null;
        }

        $aujourdhui = ($aujourdhui ?? today())->copy()->startOfDay();
        $jours = (int) $aujourdhui->diffInDays($procedure->echeance, false);

        $etat = match (true) {
            $aujourdhui->gt($procedure->echeance) => 'depasse',
            $jours <= (int) config('procedures_apdp.jours_alerte_avant', 3) => 'alerte',
            default => 'en_cours',
        };

        return ['etat' => $etat, 'jours' => $jours, 'echeance' => $procedure->echeance->format('d/m/Y')];
    }

    // ---------- Petites aides ----------

    private static function journal(ProcedureApdp $procedure, User $user, string $type, CarbonInterface $le, ?string $texte): void
    {
        $procedure->evenements()->create(['user_id' => $user->id, 'type' => $type, 'survenu_le' => $le, 'texte' => $texte]);
    }

    private static function date(mixed $valeur, string $champ): Carbon
    {
        try {
            $date = Carbon::parse((string) $valeur)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([$champ => 'Indiquez une date valide.']);
        }

        if ($valeur === null || $valeur === '' || $date->gt(today())) {
            throw ValidationException::withMessages([$champ => 'Indiquez une date (pas dans le futur).']);
        }

        return $date;
    }

    private static function texte(mixed $valeur): ?string
    {
        $texte = trim((string) $valeur);

        return $texte === '' ? null : $texte;
    }
}