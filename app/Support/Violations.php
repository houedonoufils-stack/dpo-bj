<?php

namespace App\Support;

use App\Enums\PermissionConformite;
use App\Models\Team;
use App\Models\User;
use App\Models\Violation;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use App\Notifications\AlerteSitael;
use Illuminate\Support\Facades\Notification;

/**
 * Les règles du registre des violations (cahier §3.9, art. 427).
 * Les listes et la cible de 72 h sont des propositions, à valider par le juriste.
 */
class Violations
{
    /** La nature de la violation (classification habituelle, proposition). */
    public const NATURES = [
        'confidentialite' => 'Confidentialité : des données ont été vues ou divulguées',
        'integrite' => 'Intégrité : des données ont été modifiées',
        'disponibilite' => 'Disponibilité : des données ont été perdues ou bloquées',
    ];

    /** Le niveau de risque pour les personnes (proposition). */
    public const NIVEAUX_RISQUE = [
        'aucun' => 'Aucun risque pour les personnes',
        'risque' => 'Risque pour les personnes',
        'risque_eleve' => 'Risque élevé pour les personnes',
    ];

    /** Les cas de dispense de notification individuelle cités au §3.9 (art. 427). */
    public const DISPENSES = [
        'donnees_chiffrees' => 'Les données étaient chiffrées',
        'risque_ecarte' => 'Le risque a été écarté par des mesures prises ensuite',
        'communication_publique' => 'Effort disproportionné : communication publique à la place',
    ];

    /** Les lignes de la chronologie. */
    public const EVENEMENTS = [
        'decouverte' => 'Violation découverte et déclarée',
        'qualification' => 'Violation qualifiée',
        'mesure' => 'Mesure corrective',
        'notification_apdp' => "Notifiée à l'APDP",
        'notification_personnes' => 'Personnes concernées informées',
        'dispense' => 'Dispense de notification aux personnes',
        'cloture' => 'Violation clôturée',
        'note' => 'Note',
    ];

    /** Cible interne : notifier l'APDP dans les 72 h suivant la découverte (§3.9, à valider par le juriste). */
    public const HEURES_CIBLE = 72;

    /** Moins de 24 h avant la cible : alerte. */
    public const HEURES_ALERTE = 24;

    // ---------- Les droits ----------

    /** Le module est-il dans l'offre ? (page Tarifs : « Gestion des incidents de violation de données », Pro) */
    public static function moduleActif(Team $team): bool
    {
        return $team->aModule('violations');
    }

    /** Voir et déclarer : tout membre qui consulte la conformité, pour déclarer vite depuis le terrain (proposition). */
    public static function peutDeclarer(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::Consulter);
    }

    /** Qualifier, notifier, clôturer : le DPO et le responsable (proposition). */
    public static function peutGerer(User $user, Team $team): bool
    {
        return $user->aPermissionConformite($team, PermissionConformite::GererConformite)
            || $user->aPermissionConformite($team, PermissionConformite::ValiderDossiers);
    }

    // ---------- Les actions ----------

    /** Déclare une violation : un titre et la date de découverte suffisent (déclaration rapide). */
    public static function declarer(User $user, Team $team, string $titre, mixed $decouverteLe, ?string $description, array $ficheIds = []): Violation
    {
        $decouverte = self::dateHeure($decouverteLe, 'decouverte_le');

                $violation = DB::transaction(function () use ($user, $team, $titre, $decouverte, $description, $ficheIds) {
            $violation = Violation::create([
                'team_id' => $team->id,
                'titre' => $titre,
                'description' => $description,
                'decouverte_le' => $decouverte,
                'statut' => 'ouverte',
                'declaree_par' => $user->id,
            ]);

            // Seulement des fiches de cette organisation
            $fiches = $team->traitements()->whereIn('id', $ficheIds)->pluck('id');
            $violation->traitements()->sync($fiches);

            self::journal($violation, $user, 'decouverte', $decouverte, $description);

            return $violation;
        });

        // L'alerte du DPO, tout de suite (cahier : moins d'une minute)
        $violation->setRelation('team', $team);
        self::alerterDpo($violation, $user);

        return $violation;
    }


        /**
     * Alerte immédiatement le DPO et le responsable, sans passer par la file d'attente.
     * Le message ne contient aucune donnée personnelle : seulement l'organisation et l'échéance.
     */
    public static function alerterDpo(Violation $violation, User $declarant): void
    {
        $team = $violation->team;

        $destinataires = $team->members()->get()
            ->filter(fn (User $membre) => self::peutGerer($membre, $team) && $membre->id !== $declarant->id);

        if ($destinataires->isEmpty()) {
            return;
        }

        $echeance = self::compteARebours($violation)['echeance'];

        Notification::sendNow($destinataires, new AlerteSitael(
            'Violation de données déclarée',
            "Une violation de données a été déclarée dans {$team->name}. Qualifiez-la et notifiez l'APDP avant le {$echeance} (cible de 72 h).",
            "/{$team->slug}/violations/{$violation->id}",
        ));
    }

    /** Complète la qualification : nature, risque, données et personnes touchées, conséquences. */
    public static function qualifier(User $user, Violation $violation, array $donnees): void
    {
        self::verifierOuverte($violation);

        $violation->update([
            'nature' => self::choix($donnees['nature'] ?? null, self::NATURES, 'nature', 'Choisissez la nature de la violation.'),
            'niveau_risque' => self::choix($donnees['niveau_risque'] ?? null, self::NIVEAUX_RISQUE, 'niveau_risque', 'Choisissez le niveau de risque.'),
            'survenue_le' => empty($donnees['survenue_le']) ? null : self::pasApres(self::dateHeure($donnees['survenue_le'], 'survenue_le'), $violation->decouverte_le, 'survenue_le', "L'incident ne peut pas être survenu après sa découverte."),
            'categories_donnees' => self::texteLibre($donnees['categories_donnees'] ?? null),
            'donnees_sensibles' => (bool) ($donnees['donnees_sensibles'] ?? false),
            'categories_personnes' => self::texteLibre($donnees['categories_personnes'] ?? null),
            'nb_personnes' => isset($donnees['nb_personnes']) && $donnees['nb_personnes'] !== '' ? max(0, (int) $donnees['nb_personnes']) : null,
            'consequences' => self::texteLibre($donnees['consequences'] ?? null),
        ]);

        self::journal($violation, $user, 'qualification', now(), self::NIVEAUX_RISQUE[$violation->niveau_risque]);
    }

    /** Ajoute une mesure corrective, gardée dans la fiche et dans la chronologie. */
    public static function ajouterMesure(User $user, Violation $violation, string $texte): void
    {
        self::verifierOuverte($violation);
        $texte = self::obligatoire($texte, 'mesure', 'Décrivez la mesure prise.');

        $violation->update([
            'mesures_correctives' => trim(($violation->mesures_correctives ? $violation->mesures_correctives."\n" : '').'- '.$texte),
        ]);

        self::journal($violation, $user, 'mesure', now(), $texte);
    }

    /** Enregistre la notification à l'APDP (art. 427). */
    public static function notifierApdp(User $user, Violation $violation, mixed $date, ?string $reference): void
    {
        self::verifierOuverte($violation);

        if ($violation->notifiee_apdp_le !== null) {
            throw ValidationException::withMessages(['date' => "La notification à l'APDP est déjà enregistrée."]);
        }

        $le = self::pasAvant(self::dateHeure($date, 'date'), $violation->decouverte_le, 'date', 'La notification ne peut pas précéder la découverte.');

        $violation->update(['notifiee_apdp_le' => $le, 'reference_apdp' => self::texteLibre($reference)]);

        self::journal($violation, $user, 'notification_apdp', $le, $reference ? "Référence : {$reference}" : null);
    }

    /** Enregistre l'information des personnes concernées (art. 427). */
    public static function notifierPersonnes(User $user, Violation $violation, mixed $date): void
    {
        self::verifierOuverte($violation);
        self::verifierPersonnesPasEncoreTraitees($violation);

        $le = self::pasAvant(self::dateHeure($date, 'date'), $violation->decouverte_le, 'date', "L'information ne peut pas précéder la découverte.");

        $violation->update(['notifiee_personnes_le' => $le]);

        self::journal($violation, $user, 'notification_personnes', $le, null);
    }

    /** Dispense de notification individuelle, avec sa justification archivée (§3.9). */
    public static function dispenser(User $user, Violation $violation, mixed $motif, mixed $justification): void
    {
        self::verifierOuverte($violation);
        self::verifierPersonnesPasEncoreTraitees($violation);

        $motif = self::choix($motif, self::DISPENSES, 'dispense_personnes', 'Choisissez le cas de dispense.');
        $justification = self::obligatoire($justification, 'justification_dispense', 'La justification est obligatoire : elle est archivée comme preuve.');

        $violation->update(['dispense_personnes' => $motif, 'justification_dispense' => $justification]);

        self::journal($violation, $user, 'dispense', now(), self::DISPENSES[$motif].' : '.$justification);
    }

    /** Clôture : qualification faite, APDP notifiée (sauf « aucun risque »), personnes traitées si risque élevé, retour d'expérience écrit. */
    public static function cloturer(User $user, Violation $violation, mixed $retourExperience): void
    {
        self::verifierOuverte($violation);

        $manques = self::manquesAvantCloture($violation);

        if ($manques !== []) {
            throw ValidationException::withMessages(['cloture' => 'Avant de clôturer : '.implode(' ; ', $manques).'.']);
        }

        $retour = self::obligatoire($retourExperience, 'retour_experience', "Écrivez le retour d'expérience : ce qu'on change pour éviter que ça recommence.");

        $violation->update(['retour_experience' => $retour, 'statut' => 'cloturee', 'cloturee_le' => now()]);

        self::journal($violation, $user, 'cloture', now(), $retour);
    }

    // ---------- Les calculs ----------

    /**
     * Le compte à rebours de 72 h depuis la découverte (§3.9).
     *
     * @return array{etat: string, heures: int, echeance: string}
     */
    public static function compteARebours(Violation $violation, ?CarbonInterface $maintenant = null): array
    {
        $echeance = $violation->decouverte_le->copy()->addHours(self::HEURES_CIBLE);
        $echeanceTexte = $echeance->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i');

        if ($violation->notifiee_apdp_le !== null) {
            return ['etat' => 'notifiee', 'heures' => 0, 'echeance' => $echeanceTexte];
        }

        $maintenant ??= now();
        $heures = (int) floor($maintenant->diffInMinutes($echeance, false) / 60);

        $etat = match (true) {
            $maintenant->gt($echeance) => 'depasse',
            $heures < self::HEURES_ALERTE => 'alerte',
            default => 'en_cours',
        };

        return ['etat' => $etat, 'heures' => $heures, 'echeance' => $echeanceTexte];
    }

    /** Faut-il encore informer les personnes ? Oui si le risque est élevé, sans information ni dispense enregistrée (proposition). */
    public static function personnesAInformer(Violation $violation): bool
    {
        return $violation->niveau_risque === 'risque_eleve'
            && $violation->notifiee_personnes_le === null
            && $violation->dispense_personnes === null;
    }

    /** @return list<string> Ce qui manque avant de pouvoir clôturer. */
    public static function manquesAvantCloture(Violation $violation): array
    {
        $manques = [];

        if ($violation->niveau_risque === null) {
            $manques[] = 'qualifier la violation';
        }

        if ($violation->niveau_risque !== 'aucun' && $violation->notifiee_apdp_le === null) {
            $manques[] = "enregistrer la notification à l'APDP";
        }

        if (self::personnesAInformer($violation)) {
            $manques[] = 'informer les personnes concernées ou justifier la dispense';
        }

        return $manques;
    }

        // ---------- Les modèles de notification (art. 427, à valider par le juriste) ----------

    /** Le texte de notification à l'APDP, pré-rempli à partir de la violation. */
    public static function modeleApdp(Violation $violation): string
    {
        $v = $violation;
        $date = fn ($d) => $d?->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i') ?? '[à compléter]';
        $texte = fn (?string $t) => $t !== null && trim($t) !== '' ? trim($t) : '[à compléter]';
        $fiches = $v->traitements->pluck('nom')->implode(', ') ?: '[à compléter]';
        $retard = Violations::compteARebours($v)['etat'] === 'depasse' && $v->notifiee_apdp_le === null;

        $lignes = [
            'MODÈLE PROVISOIRE – à valider par le juriste avant envoi',
            '',
            "Objet : notification d'une violation de données personnelles (art. 427)",
            '',
            "1. Organisme : {$v->team->name}",
            '',
            '2. La violation',
            '   Nature : '.($v->nature ? self::NATURES[$v->nature] : '[à compléter]'),
            '   Description : '.$texte($v->description ?? $v->titre),
            '   Survenue le : '.$date($v->survenue_le),
            '   Découverte le : '.$date($v->decouverte_le),
            '',
            '3. Les personnes et les données concernées',
            '   Personnes : '.$texte($v->categories_personnes).($v->nb_personnes ? " (environ {$v->nb_personnes})" : ''),
            '   Données : '.$texte($v->categories_donnees),
            '   Données sensibles : '.($v->donnees_sensibles ? 'oui' : 'non'),
            "   Traitements concernés : {$fiches}",
            '',
            '4. Les conséquences probables pour les personnes',
            '   '.$texte($v->consequences),
            '',
            '5. Les mesures prises ou envisagées',
            '   '.$texte($v->mesures_correctives),
            '',
            '6. Information des personnes concernées',
            '   '.match (true) {
                $v->notifiee_personnes_le !== null => 'Informées le '.$date($v->notifiee_personnes_le),
                $v->dispense_personnes !== null => 'Non informées individuellement : '.self::DISPENSES[$v->dispense_personnes],
                default => '[à compléter : informées, à informer, ou cas de dispense]',
            },
            '',
            '7. Contact : le délégué à la protection des données (DPO)',
            '   [Nom, téléphone et e-mail du DPO]',
        ];

        if ($retard) {
            $lignes[] = '';
            $lignes[] = '8. Raison du délai de notification';
            $lignes[] = '   [à compléter : la notification intervient plus de 72 h après la découverte]';
        }

        return implode("\n", $lignes);
    }

    /** Le texte d'information des personnes concernées, en langage simple. */
    public static function modelePersonnes(Violation $violation): string
    {
        $v = $violation;
        $texte = fn (?string $t) => $t !== null && trim($t) !== '' ? trim($t) : '[à compléter]';

        return implode("\n", [
            'MODÈLE PROVISOIRE – à valider par le juriste avant envoi',
            '',
            'Madame, Monsieur,',
            '',
            "Nous vous informons qu'un incident a touché des données personnelles vous concernant, détenues par {$v->team->name}.",
            '',
            "Ce qui s'est passé : ".$texte($v->description ?? $v->titre),
            '',
            'Les données concernées : '.$texte($v->categories_donnees),
            '',
            'Les conséquences possibles pour vous : '.$texte($v->consequences),
            '',
            'Ce que nous avons fait : '.$texte($v->mesures_correctives),
            '',
            'Ce que nous vous conseillons de faire : [à compléter, par exemple changer votre mot de passe, surveiller vos comptes]',
            '',
            'Pour toute question, vous pouvez contacter notre délégué à la protection des données : [nom, téléphone, e-mail].',
            '',
            "Vous pouvez aussi saisir l'Autorité de protection des données personnelles (APDP).",
        ]);
    }

    // ---------- Petites aides ----------

    private static function journal(Violation $violation, User $user, string $type, CarbonInterface $le, ?string $texte): void
    {
        $violation->evenements()->create(['user_id' => $user->id, 'type' => $type, 'survenu_le' => $le, 'texte' => $texte]);
    }

    private static function verifierOuverte(Violation $violation): void
    {
        if (! $violation->estOuverte()) {
            throw ValidationException::withMessages(['statut' => 'Cette violation est clôturée.']);
        }
    }

    private static function verifierPersonnesPasEncoreTraitees(Violation $violation): void
    {
        if ($violation->notifiee_personnes_le !== null || $violation->dispense_personnes !== null) {
            throw ValidationException::withMessages(['date' => "L'information des personnes est déjà réglée pour cette violation."]);
        }
    }

    /** Une date et heure valide, pas dans le futur. */
    private static function dateHeure(mixed $valeur, string $champ): Carbon
    {
        try {
            $date = Carbon::parse((string) $valeur, 'Africa/Porto-Novo');
        } catch (\Throwable) {
            throw ValidationException::withMessages([$champ => 'Indiquez une date et une heure valides.']);
        }

        if ($valeur === null || $valeur === '' || $date->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages([$champ => 'Indiquez la date et l\'heure (pas dans le futur).']);
        }

        return $date->utc();
    }

    private static function pasAvant(Carbon $date, CarbonInterface $reference, string $champ, string $message): Carbon
    {
        if ($date->lt($reference)) {
            throw ValidationException::withMessages([$champ => $message]);
        }

        return $date;
    }

    private static function pasApres(Carbon $date, CarbonInterface $reference, string $champ, string $message): Carbon
    {
        if ($date->gt($reference)) {
            throw ValidationException::withMessages([$champ => $message]);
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

    private static function obligatoire(mixed $valeur, string $champ, string $message): string
    {
        $texte = trim((string) $valeur);

        if ($texte === '') {
            throw ValidationException::withMessages([$champ => $message]);
        }

        return $texte;
    }

    private static function texteLibre(mixed $valeur): ?string
    {
        $texte = trim((string) $valeur);

        return $texte === '' ? null : $texte;
    }
}