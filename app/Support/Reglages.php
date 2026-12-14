<?php

namespace App\Support;

use App\Enums\EvenementSecurite;
use App\Models\Reglage;
use App\Models\ReglageHistorique;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Support\Arr;

/**
 * Les réglages de la plateforme, modifiables par l'admin sans toucher au code.
 * Un réglage jamais changé garde sa valeur par défaut (définie ici ou dans config/).
 * Jamais de secret ici : clés, mots de passe et mode recette restent dans le .env.
 */
class Reglages
{
    private const CACHE = 'reglages.valeurs';

    /**
     * La liste fermée des réglages : rien d'autre ne peut être enregistré.
     *
     * @return array<string, array{groupe: string, libelle: string, type: string, min?: int, max?: int, aide?: string}>
     */
    public static function definitions(): array
    {
        return [
            // 1. Objectifs du tableau de bord (cahier des charges)
            'objectifs.organisations_actives' => ['groupe' => 'objectifs', 'libelle' => 'Organisations actives', 'type' => 'entier', 'min' => 0, 'max' => 100000],
            'objectifs.conversion_essai' => ['groupe' => 'objectifs', 'libelle' => 'Conversion des essais (%)', 'type' => 'entier', 'min' => 0, 'max' => 100],
            'objectifs.delai_premier_plan_jours' => ['groupe' => 'objectifs', 'libelle' => 'Délai jusqu\'au 1er plan (jours)', 'type' => 'entier', 'min' => 0, 'max' => 365],
            'objectifs.dossiers_apdp' => ['groupe' => 'objectifs', 'libelle' => 'Dossiers APDP déposés', 'type' => 'entier', 'min' => 0, 'max' => 100000],
            'objectifs.violations_72h' => ['groupe' => 'objectifs', 'libelle' => 'Violations notifiées sous 72 h (%)', 'type' => 'entier', 'min' => 0, 'max' => 100],
            'objectifs.resiliation_mensuelle' => ['groupe' => 'objectifs', 'libelle' => 'Résiliation mensuelle max. (%)', 'type' => 'entier', 'min' => 0, 'max' => 100],

            // 2. Seuils d'alerte du back-office
            'alertes.demande_contact_jours' => ['groupe' => 'alertes', 'libelle' => 'Demande de contact sans réponse (jours)', 'type' => 'entier', 'min' => 1, 'max' => 14, 'aide' => 'Le site promet une réponse « sous 48 h ».'],
            'alertes.essai_relance_jours' => ['groupe' => 'alertes', 'libelle' => 'Essais à relancer (jours avant la fin)', 'type' => 'entier', 'min' => 1, 'max' => 14],
            'alertes.paiement_bloque_heures' => ['groupe' => 'alertes', 'libelle' => 'Paiement bloqué « en attente » (heures)', 'type' => 'entier', 'min' => 1, 'max' => 48],

            // 3. Adresse qui reçoit l'alerte « nouvelle demande de contact »
            'emails.contact' => ['groupe' => 'emails', 'libelle' => 'Adresse des nouvelles demandes de contact', 'type' => 'email'],
        ];
    }

    /** La valeur par défaut, quand l'admin n'a rien changé. */
    public static function defaut(string $cle): int|string
    {
        self::definition($cle);

        return match ($cle) {
            'alertes.demande_contact_jours' => 2,
            'alertes.essai_relance_jours' => 3,
            'alertes.paiement_bloque_heures' => 1,
            'emails.contact' => (string) config('dpo.emails.contact'),
            // Les objectifs : ceux de config/objectifs.php
            default => (int) config($cle),
        };
    }

    /** La valeur à utiliser : celle de l'admin si elle existe, sinon la valeur par défaut. */
    public static function get(string $cle): int|string
    {
        $definition = self::definition($cle);
        $stockees = Cache::rememberForever(self::CACHE, fn () => Reglage::query()->pluck('valeur', 'cle')->all());
        $valeur = $stockees[$cle] ?? null;

        if ($valeur === null) {
            return self::defaut($cle);
        }

        return $definition['type'] === 'entier' ? (int) $valeur : (string) $valeur;
    }

        /**
     * Les 6 objectifs sous la même forme que config('objectifs') :
     * ['organisations_actives' => 80, 'conversion_essai' => 20, …].
     *
     * @return array<string, int>
     */
    public static function objectifs(): array
    {
        $objectifs = [];

        foreach (self::definitions() as $cle => $definition) {
            if ($definition['groupe'] === 'objectifs') {
                $objectifs[str_replace('objectifs.', '', $cle)] = (int) self::get($cle);
            }
        }

        return $objectifs;
    }

    /** Une valeur a-t-elle été changée par l'admin ? */
    public static function estModifie(string $cle): bool
    {
        return Reglage::query()->where('cle', $cle)->exists();
    }

    /**
     * Enregistre les valeurs reçues. Vérifie chaque valeur, n'écrit que ce qui change,
     * et ajoute une ligne d'historique par changement. Renvoie le nombre de changements.
     *
     * @param  array<string, mixed>  $valeurs
     */
        /**
     * Enregistre les valeurs reçues. Vérifie chaque valeur, n'écrit que ce qui change,
     * et ajoute une ligne d'historique par changement. Renvoie le nombre de changements.
     *
     * @param  array<string, mixed>  $valeurs
     */
    public static function enregistrer(array $valeurs, User $par): int
    {
        $valeurs = array_intersect_key($valeurs, self::definitions()); // jamais une clé inconnue

        // On vérifie seulement les réglages envoyés (on peut n'en changer qu'un).
        // Arr::undot : « objectifs.x » devient ['objectifs' => ['x' => …]], la forme que le validateur comprend.
        Validator::make(Arr::undot($valeurs), array_intersect_key(self::regles(), $valeurs))->validate();

        $changements = 0;

        DB::transaction(function () use ($valeurs, $par, &$changements) {
            foreach ($valeurs as $cle => $nouvelle) {
                $nouvelle = (string) (self::definition($cle)['type'] === 'entier' ? (int) $nouvelle : trim((string) $nouvelle));
                $actuelle = (string) self::get($cle);

                if ($nouvelle === $actuelle) {
                    continue;
                }

                // Pas de remplissage « en masse » : on cherche, puis forceFill
                $reglage = Reglage::query()->where('cle', $cle)->first() ?? new Reglage;
                $reglage->forceFill(['cle' => $cle, 'valeur' => $nouvelle, 'modifie_par' => $par->id])->save();

                (new ReglageHistorique)->forceFill([
                    'cle' => $cle,
                    'avant' => $actuelle,
                    'apres' => $nouvelle,
                    'modifie_par' => $par->id,
                ])->save();

                $changements++;
            }
        });

        Cache::forget(self::CACHE);

        if ($changements > 0) {
            // Le nom des réglages seulement, jamais leurs valeurs
            JournalSecurite::noter(EvenementSecurite::ReglagesModifies, details: [
                'reglages' => array_keys($valeurs),
            ], auteurId: $par->id);
        }

        return $changements;
    }

    /** Remet toutes les valeurs par défaut (avec une ligne d'historique pour chacune). */
    public static function remettreParDefaut(User $par): int
    {
        $changements = 0;

        DB::transaction(function () use ($par, &$changements) {
            foreach (Reglage::query()->get() as $reglage) {
                (new ReglageHistorique)->forceFill([
                    'cle' => $reglage->cle,
                    'avant' => $reglage->valeur,
                    'apres' => array_key_exists($reglage->cle, self::definitions()) ? (string) self::defaut($reglage->cle) : null,
                    'modifie_par' => $par->id,
                ])->save();

                $reglage->delete();
                $changements++;
            }
        });

        Cache::forget(self::CACHE);

        if ($changements > 0) {
            JournalSecurite::noter(EvenementSecurite::ReglagesModifies, details: ['remis_par_defaut' => $changements], auteurId: $par->id);
        }

        return $changements;
    }

    /** Les règles de validation, construites à partir des définitions. */
    public static function regles(): array
    {
        $regles = [];

        foreach (self::definitions() as $cle => $definition) {
            $regles[$cle] = $definition['type'] === 'email'
                ? ['required', 'email', 'max:190']
                : ['required', 'integer', 'min:'.$definition['min'], 'max:'.$definition['max']];
        }

        return $regles;
    }

    /** @return array{groupe: string, libelle: string, type: string, min?: int, max?: int, aide?: string} */
    private static function definition(string $cle): array
    {
        return self::definitions()[$cle] ?? throw new InvalidArgumentException("Réglage inconnu : {$cle}");
    }
}