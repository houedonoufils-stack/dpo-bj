<?php

namespace App\Support;

use App\Enums\EtapeFiche;
use App\Enums\PermissionConformite;
use App\Models\EngagementConformite;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\TraitementVersion;
use App\Models\User;
use App\Notifications\AlerteSitael;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Le circuit de validation d'une fiche du registre :
 * Brouillon → À vérifier (DPO) → À valider (responsable) → Validée,
 * avec possibilité de renvoyer la fiche avec un commentaire.
 */
class CircuitValidation
{
    /** Le texte de chaque bouton. */
    public const BOUTONS = [
        'envoyer' => 'Envoyer au DPO',
        'verifier' => 'Vérifier',
        'valider' => 'Valider et signer',
        'renvoyer' => 'Renvoyer avec commentaire',
        'rouvrir' => 'Modifier (nouvelle version)',
    ];

    /**
     * Les boutons que cette personne peut utiliser sur cette fiche, maintenant.
     *
     * @return list<string>
     */
    public static function actionsPossibles(User $user, Traitement $fiche): array
    {
        $team = $fiche->team;
        $peut = fn (PermissionConformite $p) => $user->aPermissionConformite($team, $p);
        $actions = [];

        if (in_array($fiche->etape, [EtapeFiche::Brouillon, EtapeFiche::Renvoyee], true)
            && Registre::peutModifier($user, $fiche)) {
            $actions[] = 'envoyer';
        }

        if ($fiche->etape === EtapeFiche::AVerifier && $peut(PermissionConformite::GererConformite)) {
            $actions[] = 'verifier';
            $actions[] = 'renvoyer';
        }

        if ($fiche->etape === EtapeFiche::AValider && $peut(PermissionConformite::ValiderDossiers)) {
            $actions[] = 'valider';
            $actions[] = 'renvoyer';
        }

        if ($fiche->etape === EtapeFiche::Validee
            && ($peut(PermissionConformite::GererConformite) || $peut(PermissionConformite::ValiderDossiers))) {
            $actions[] = 'rouvrir';
        }

        return $actions;
    }

    /**
     * Exécute une action du circuit. Refuse si la personne n'a pas le droit
     * ou si la fiche n'est pas prête.
     */
    public static function executer(
        User $user,
        Traitement $fiche,
        string $action,
        ?string $commentaire = null,
        ?string $typeModification = null,
    ): void {
        if (! in_array($action, self::actionsPossibles($user, $fiche), true)) {
            throw ValidationException::withMessages([
                'action' => "Cette action n'est pas possible sur cette fiche pour le moment.",
            ]);
        }

        $commentaire = trim((string) $commentaire) ?: null;

        if ($action === 'renvoyer' && $commentaire === null) {
            throw ValidationException::withMessages([
                'commentaire' => 'Expliquez ce qui doit être corrigé avant de renvoyer la fiche.',
            ]);
        }

        // Cahier §3.1 : une nouvelle version dit quel type de modification on fait, et pourquoi.
        if ($action === 'rouvrir') {
            if (! array_key_exists((string) $typeModification, EngagementConformite::TYPES)) {
                throw ValidationException::withMessages([
                    'type_modification' => 'Choisissez le type : extension, réduction, modification ou renouvellement.',
                ]);
            }

            if ($commentaire === null) {
                throw ValidationException::withMessages([
                    'commentaire' => 'Indiquez en quelques mots le motif de la modification.',
                ]);
            }
        }

        if ($action === 'envoyer' && ($manquants = self::champsManquants($fiche)) !== []) {
            throw ValidationException::withMessages([
                'action' => 'Complétez d\'abord les champs obligatoires : '.implode(', ', $manquants).'.',
            ]);
        }

        $team = $fiche->team;
        $avant = $fiche->etape;

        [$apres, $journal] = match ($action) {
            'envoyer' => [self::aUnDpo($team) ? EtapeFiche::AVerifier : EtapeFiche::AValider, 'envoyee'],
            'verifier' => [EtapeFiche::AValider, 'verifiee'],
            'valider' => [EtapeFiche::Validee, 'validee'],
            'renvoyer' => [EtapeFiche::Renvoyee, 'renvoyee'],
            'rouvrir' => [EtapeFiche::Brouillon, 'reouverte'],
        };

        DB::transaction(function () use ($user, $fiche, $action, $apres, $avant, $journal, $commentaire, $typeModification) {
            $note = $commentaire;

            $fiche->etape = $apres;

            if ($action === 'valider') {
                $fiche->valide_par = $user->id;
                $fiche->valide_le = now();
            }

            if ($action === 'rouvrir') {
                $fiche->version = ($fiche->version ?? 1) + 1;
                $fiche->valide_par = null;
                $fiche->valide_le = null;
                $fiche->type_modification = $typeModification;
                $fiche->motif_modification = $commentaire;
                $note = EngagementConformite::TYPES[$typeModification].' : '.$commentaire;
            }

            $fiche->save();

            if ($action === 'valider') {
                // Copie figée de la version signée (cahier §3.1, historique des versions).
                $fiche->versions()->updateOrCreate(
                    ['version' => $fiche->version ?? 1],
                    [
                        'contenu' => TraitementVersion::contenuDe($fiche),
                        'valide_par' => $user->id,
                        'valide_le' => $fiche->valide_le,
                    ],
                );

                // Modification substantielle → tâche + brouillon d'engagement (cahier §3.1).
                if (($fiche->version ?? 1) > 1) {
                    $engagement = ModificationSubstantielle::apresSignature($fiche, $user);
                    $note = $engagement
                        ? "Modification substantielle : brouillon d'engagement de conformité préparé et tâche créée."
                        : "Modification non substantielle : pas d'engagement de conformité à déposer.";
                }
            }

            $fiche->evenements()->create([
                'user_id' => $user->id,
                'action' => $journal,
                'etape_avant' => $avant->value,
                'etape_apres' => $apres->value,
                'commentaire' => $note,
                'version' => $fiche->version ?? 1,
            ]);
        });

        self::notifier($user, $fiche, $action);
    }

    /**
     * Les champs obligatoires (art. 409) encore vides.
     *
     * @return list<string>
     */
    public static function champsManquants(Traitement $fiche): array
    {
        $champs = array_is_list(Registre::CHAMPS_409) ? Registre::CHAMPS_409 : array_keys(Registre::CHAMPS_409);

        return array_values(array_filter($champs, function (string $champ) use ($fiche) {
            $valeur = $fiche->{$champ};

            return $valeur === null || $valeur === '' || $valeur === [];
        }));
    }

    /** L'organisation a-t-elle au moins un DPO parmi ses membres ? */
    public static function aUnDpo(Team $team): bool
    {
        return $team->members()->wherePivot('role_conformite', 'dpo')->exists();
    }

    /** Prévient la ou les personnes qui doivent agir ensuite (jamais celle qui a cliqué). */
    private static function notifier(User $auteur, Traitement $fiche, string $action): void
    {
        $team = $fiche->team;
        $nom = $fiche->nom;
        $lien = "/{$team->slug}/registre/{$fiche->id}";

        [$destinataires, $titre, $texte] = match ($action) {
            'envoyer' => $fiche->etape === EtapeFiche::AVerifier
                ? [self::membresAvecRole($team, 'dpo'), 'Fiche à vérifier', "La fiche « {$nom} » de {$team->name} attend votre vérification."]
                : [self::membresAvecRole($team, 'responsable'), 'Fiche à valider', "La fiche « {$nom} » de {$team->name} attend votre validation."],
            'verifier' => [self::membresAvecRole($team, 'responsable'), 'Fiche à valider', "La fiche « {$nom} » de {$team->name} a été vérifiée et attend votre validation."],
            'valider' => [self::auteursDeLaFiche($fiche), 'Fiche validée', "La fiche « {$nom} » de {$team->name} est validée."],
            'renvoyer' => [self::auteursDeLaFiche($fiche), 'Fiche à corriger', "La fiche « {$nom} » de {$team->name} vous est renvoyée avec un commentaire."],
            default => [collect(), '', ''],
        };

        $destinataires = $destinataires->reject(fn (User $u) => $u->is($auteur))->unique('id');

        if ($destinataires->isNotEmpty()) {
            Notification::send($destinataires, new AlerteSitael($titre, $texte, $lien));
        }
    }

    /** @return Collection<int, User> */
    private static function membresAvecRole(Team $team, string $role): Collection
    {
        return $team->members()->wherePivot('role_conformite', $role)->get();
    }

    /** Le référent à qui la fiche est confiée, sinon la personne qui l'a créée. */
    private static function auteursDeLaFiche(Traitement $fiche): Collection
    {
        $id = $fiche->confie_a ?? $fiche->cree_par;

        return $id ? User::whereKey($id)->get() : collect();
    }
}