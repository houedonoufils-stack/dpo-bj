<?php

namespace App\Support;

use App\Enums\PermissionConformite;
use App\Models\Aipd;
use App\Models\AipdAction;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Les règles de l'analyse d'impact (cahier §3.8, art. 424, 428 et 429).
 * Module « Audit et analyse d'impact » de l'offre Pro (page Tarifs).
 */
class AnalysesImpact
{
    // ---------- Les droits ----------

    public static function moduleActif(Team $team): bool
    {
        return $team->aModule('audit_analyse_impact');
    }

    /** Voir : tout membre qui consulte la conformité. */
    public static function peutVoir(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::Consulter);
    }

    /** Créer et remplir une AIPD : le DPO et le responsable (proposition). */
    public static function peutGerer(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    /** Donner l'avis du DPO (§3.8) : seulement le DPO. */
    public static function peutDonnerAvis(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite);
    }

    // ---------- Les listes (config/aipd.php) ----------

    /** @return array<string, string> Les déclencheurs de l'art. 428, avec ceux de l'APDP. */
    public static function declencheurs(): array
    {
        return config('aipd.declencheurs', []) + config('aipd.declencheurs_apdp', []);
    }

    /**
     * Les déclencheurs que la fiche laisse supposer (proposition, à confirmer par le DPO).
     *
     * @return list<string>
     */
    public static function declencheursSuggeres(Traitement $fiche): array
    {
        $suggeres = [];

        if ($fiche->donnees_sensibles) {
            $suggeres[] = 'sensibles_grande_echelle';
        }

        if (str_contains((string) $fiche->type_slug, 'videosurveillance')) {
            $suggeres[] = 'surveillance_lieux_publics';
        }

        return $suggeres;
    }

    // ---------- La création et le contenu ----------

    /** Ouvre une AIPD sur une fiche de l'organisation, pré-remplie à partir de la fiche. */
    public static function creer(User $user, Team $team, int $ficheId): Aipd
    {
        $fiche = $team->traitements()->whereKey($ficheId)->first();

        if ($fiche === null) {
            throw ValidationException::withMessages(['traitement_id' => 'Choisissez une fiche de votre registre.']);
        }

        if ($fiche->aipds()->where('statut', 'en_cours')->exists()) {
            throw ValidationException::withMessages(['traitement_id' => 'Une analyse d\'impact est déjà en cours pour cette fiche.']);
        }

        return Aipd::create([
            'team_id' => $team->id,
            'traitement_id' => $fiche->id,
            'version_fiche' => $fiche->version ?? 1,
            'declencheurs' => self::declencheursSuggeres($fiche),
            'conception' => [],
            'description' => $fiche->finalite,
            'statut' => 'en_cours',
            'cree_par' => $user->id,
        ]);
    }

    /** Enregistre les déclencheurs, la check-list et le contenu exigé (§3.8). */
    public static function enregistrer(Aipd $aipd, array $donnees): void
    {
        self::verifierEnCours($aipd);

        $aipd->update([
            'declencheurs' => self::cles($donnees['declencheurs'] ?? [], self::declencheurs()),
            'conception' => self::cles($donnees['conception'] ?? [], config('aipd.conception', [])),
            'description' => self::texte($donnees['description'] ?? null),
            'necessite' => self::texte($donnees['necessite'] ?? null),
            'consultation_personnes' => self::texte($donnees['consultation_personnes'] ?? null),
        ]);
    }

    // ---------- Les risques (grille gravité × vraisemblance) ----------

    public static function ajouterRisque(Aipd $aipd, array $donnees): void
    {
        self::verifierEnCours($aipd);

        $libelle = trim((string) ($donnees['libelle'] ?? ''));

        if ($libelle === '' || mb_strlen($libelle) > 300) {
            throw ValidationException::withMessages(['libelle' => 'Décrivez le risque (300 caractères au plus).']);
        }

        $aipd->risques()->create([
            'libelle' => $libelle,
            'gravite' => self::niveau($donnees['gravite'] ?? null, 'gravite'),
            'vraisemblance' => self::niveau($donnees['vraisemblance'] ?? null, 'vraisemblance'),
            'mesures' => self::texte($donnees['mesures'] ?? null),
            'gravite_residuelle' => self::niveauFacultatif($donnees['gravite_residuelle'] ?? null, 'gravite_residuelle'),
            'vraisemblance_residuelle' => self::niveauFacultatif($donnees['vraisemblance_residuelle'] ?? null, 'vraisemblance_residuelle'),
        ]);
    }

    public static function supprimerRisque(Aipd $aipd, int $risqueId): void
    {
        self::verifierEnCours($aipd);
        $aipd->risques()->whereKey($risqueId)->delete();
    }

    // ---------- Le plan d'action (§3.8) ----------

    public static function ajouterAction(Aipd $aipd, array $donnees): void
    {
        self::verifierEnCours($aipd);

        $libelle = trim((string) ($donnees['libelle'] ?? ''));

        if ($libelle === '' || mb_strlen($libelle) > 300) {
            throw ValidationException::withMessages(['libelle' => "Décrivez l'action (300 caractères au plus)."]);
        }

        $responsable = $donnees['responsable_id'] ?? null;

        if ($responsable && ! $aipd->team->members()->whereKey($responsable)->exists()) {
            throw ValidationException::withMessages(['responsable_id' => "Le responsable doit être membre de l'organisation."]);
        }

        $aipd->actions()->create([
            'libelle' => $libelle,
            'responsable_id' => $responsable ?: null,
            'echeance' => empty($donnees['echeance']) ? null : self::date($donnees['echeance'], 'echeance', futurPermis: true),
        ]);
    }

    public static function terminerAction(Aipd $aipd, int $actionId): void
    {
        /** @var AipdAction|null $action */
        $action = $aipd->actions()->whereKey($actionId)->first();

        if ($action === null || $action->faite_le !== null) {
            throw ValidationException::withMessages(['action' => 'Action introuvable ou déjà faite.']);
        }

        $action->update(['faite_le' => today()]);
    }

    // ---------- L'avis du DPO (§3.8) ----------

    public static function donnerAvis(User $user, Aipd $aipd, mixed $avis): void
    {
        self::verifierEnCours($aipd);

        if (! self::peutDonnerAvis($user, $aipd->team)) {
            throw ValidationException::withMessages(['avis_dpo' => "Seul le DPO peut donner l'avis du DPO."]);
        }

        $avis = self::texte($avis);

        if ($avis === null) {
            throw ValidationException::withMessages(['avis_dpo' => "Écrivez l'avis du DPO."]);
        }

        $aipd->update(['avis_dpo' => $avis, 'avis_dpo_le' => now(), 'avis_dpo_par' => $user->id]);
    }

    // ---------- La consultation préalable de l'APDP (art. 429) ----------

    /** Faut-il consulter l'APDP ? Oui si un risque résiduel reste élevé (art. 429). */
    public static function consultationRequise(Aipd $aipd): bool
    {
        return $aipd->risques->contains(fn ($risque) => $risque->residuelEleve());
    }

    public static function deposerConsultation(Aipd $aipd, mixed $date): void
    {
        self::verifierEnCours($aipd);

        if ($aipd->consultation_deposee_le !== null) {
            throw ValidationException::withMessages(['date' => 'Le dépôt de la consultation est déjà enregistré.']);
        }

        $aipd->update(['consultation_deposee_le' => self::date($date, 'date')]);
    }

    /** L'APDP proroge son délai de 6 semaines : une seule fois (art. 429). */
    public static function prorogerConsultation(Aipd $aipd): void
    {
        self::verifierEnCours($aipd);

        if ($aipd->consultation_deposee_le === null || $aipd->consultation_prorogee || $aipd->consultation_reponse_le !== null) {
            throw ValidationException::withMessages(['date' => 'La prorogation n\'est possible qu\'une fois, après le dépôt et avant la réponse.']);
        }

        $aipd->update(['consultation_prorogee' => true]);
    }

    public static function enregistrerReponse(Aipd $aipd, mixed $date, mixed $reponse): void
    {
        self::verifierEnCours($aipd);

        if ($aipd->consultation_deposee_le === null) {
            throw ValidationException::withMessages(['date' => "Enregistrez d'abord le dépôt de la consultation."]);
        }

        $le = self::date($date, 'date');

        if ($le->lt($aipd->consultation_deposee_le)) {
            throw ValidationException::withMessages(['date' => 'La réponse ne peut pas précéder le dépôt.']);
        }

        $texte = self::texte($reponse);

        if ($texte === null) {
            throw ValidationException::withMessages(['consultation_reponse' => "Résumez la réponse écrite de l'APDP."]);
        }

        $aipd->update(['consultation_reponse_le' => $le, 'consultation_reponse' => $texte]);
    }

    /** L'échéance de la réponse de l'APDP : dépôt + 8 semaines, + 6 si prorogée (art. 429). */
    public static function echeanceConsultation(Aipd $aipd): ?CarbonInterface
    {
        if ($aipd->consultation_deposee_le === null) {
            return null;
        }

        $semaines = (int) config('aipd.consultation.semaines_reponse', 8)
            + ($aipd->consultation_prorogee ? (int) config('aipd.consultation.semaines_prorogation', 6) : 0);

        return $aipd->consultation_deposee_le->copy()->addWeeks($semaines);
    }

    // ---------- La clôture et le réexamen ----------

    /** @return list<string> Ce qui manque avant de terminer l'AIPD (contenu exigé au §3.8). */
    public static function manques(Aipd $aipd): array
    {
        $manques = [];

        if (empty($aipd->description)) {
            $manques[] = 'la description du traitement';
        }

        if (empty($aipd->necessite)) {
            $manques[] = 'la nécessité et la proportionnalité';
        }

        if ($aipd->risques->isEmpty()) {
            $manques[] = 'au moins un risque évalué';
        }

        if (empty($aipd->avis_dpo)) {
            $manques[] = "l'avis du DPO";
        }

        if (self::consultationRequise($aipd) && $aipd->consultation_reponse_le === null) {
            $manques[] = "la réponse de l'APDP à la consultation préalable (un risque résiduel reste élevé)";
        }

        return $manques;
    }

    public static function terminer(Aipd $aipd): void
    {
        self::verifierEnCours($aipd);

        $manques = self::manques($aipd);

        if ($manques !== []) {
            throw ValidationException::withMessages(['terminer' => 'Avant de terminer : '.implode(' ; ', $manques).'.']);
        }

        $aipd->update([
            'statut' => 'terminee',
            'reexamen_le' => today()->addYears((int) config('aipd.reexamen_annees', 3)),
        ]);
    }

    /** À réexaminer : la date de réexamen est passée, ou la fiche a changé depuis l'analyse (§3.8). */
    public static function aReexaminer(Aipd $aipd): bool
    {
        if (! $aipd->estTerminee()) {
            return false;
        }

        $ficheChangee = ($aipd->traitement->version ?? 1) > $aipd->version_fiche;
        $dateDepassee = $aipd->reexamen_le !== null && $aipd->reexamen_le->lte(today());

        return $ficheChangee || $dateDepassee;
    }

    /** La fiche semble demander une AIPD, mais aucune n'est terminée (registre §3.1, indicateur §3.12). */
    public static function manquantePour(Traitement $fiche): bool
    {
        return self::declencheursSuggeres($fiche) !== []
            && ! $fiche->aipds()->where('statut', 'terminee')->exists();
    }

    // ---------- Petites aides ----------

    private static function verifierEnCours(Aipd $aipd): void
    {
        if ($aipd->estTerminee()) {
            throw ValidationException::withMessages(['statut' => 'Cette analyse d\'impact est terminée.']);
        }
    }

    /** @return list<string> Seulement les clés connues de la liste. */
    private static function cles(mixed $valeurs, array $liste): array
    {
        return array_values(array_intersect(array_keys($liste), (array) $valeurs));
    }

    private static function niveau(mixed $valeur, string $champ): int
    {
        $niveau = (int) $valeur;

        if ($niveau < 1 || $niveau > 4) {
            throw ValidationException::withMessages([$champ => 'Choisissez un niveau de 1 à 4.']);
        }

        return $niveau;
    }

    private static function niveauFacultatif(mixed $valeur, string $champ): ?int
    {
        return $valeur === null || $valeur === '' ? null : self::niveau($valeur, $champ);
    }

    private static function date(mixed $valeur, string $champ, bool $futurPermis = false): Carbon
    {
        try {
            $date = Carbon::parse((string) $valeur)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([$champ => 'Indiquez une date valide.']);
        }

        if ($valeur === null || $valeur === '' || (! $futurPermis && $date->gt(today()))) {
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