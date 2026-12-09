<?php

namespace App\Support;

use App\Models\Sensibilisation;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Le suivi des personnes sensibilisées (cahier §3.12 « Formation »), offres Avancé et Pro.
 */
class Sensibilisations
{
    public const MODULE = 'formation';

    /** Le module est-il compris dans l'offre de l'organisation ? */
    public static function moduleActif(Team $team): bool
    {
        return $team->aModule(self::MODULE);
    }

    /** Peut voir la page : mêmes règles que le rapport annuel (permission Consulter). */
    public static function peutVoir(User $user, Team $team): bool
    {
        return RapportsAnnuels::peutVoir($user, $team);
    }

    /** Peut ajouter, supprimer et saisir l'effectif (GererConformite ou ValiderDossiers). */
    public static function peutGerer(User $user, Team $team): bool
    {
        return RapportsAnnuels::peutGerer($user, $team);
    }

    /**
     * Enregistre une personne sensibilisée.
     *
     * @param  array<string, mixed>  $donnees
     */
    public static function enregistrer(Team $team, User $auteur, array $donnees): Sensibilisation
    {
        $valides = Validator::make($donnees, [
            'personne' => ['required', 'string', 'max:150'],
            'service' => ['nullable', 'string', 'max:150'],
            'theme' => ['required', Rule::in(array_keys(config('formation.themes')))],
            'mode' => ['required', Rule::in(array_keys(config('formation.modes')))],
            'le' => ['required', 'date', 'before_or_equal:today'],
            'duree_heures' => ['nullable', 'numeric', 'min:0.5', 'max:999'],
            'preuve' => ['nullable', 'string', 'max:150'],
        ], [
            'le.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ], [
            'personne' => 'nom de la personne',
            'le' => 'date',
            'duree_heures' => 'durée',
        ])->validate();

        $sensibilisation = new Sensibilisation($valides);
        $sensibilisation->team_id = $team->id;
        $sensibilisation->cree_par = $auteur->id;
        $sensibilisation->save();

        return $sensibilisation;
    }

    /** Supprime une ligne (erreur de saisie). */
    public static function supprimer(Sensibilisation $sensibilisation): void
    {
        $sensibilisation->delete();
    }

    /** Enregistre le nombre de personnes à sensibiliser dans l'organisation. */
    public static function enregistrerEffectif(Team $team, mixed $effectif): void
    {
        $valides = Validator::make(['effectif' => $effectif], [
            'effectif' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ], [], ['effectif' => 'effectif'])->validate();

        $team->forceFill(['effectif_a_sensibiliser' => $valides['effectif']])->save();
    }

    /** La date à partir de laquelle une sensibilisation compte encore (null = toutes). */
    public static function valableDepuis(?CarbonInterface $aujourdhui = null): ?CarbonInterface
    {
        $mois = config('formation.validite_mois');

        if ($mois === null) {
            return null;
        }

        return ($aujourdhui ?? Date::today())->copy()->subMonths((int) $mois);
    }

    /**
     * L'indicateur « X % du personnel sensibilisé ».
     *
     * @return array{effectif: int|null, sensibilisees: int, taux: int|null, validite_mois: int|null}
     */
    public static function indicateur(Team $team): array
    {
        $requete = $team->sensibilisations()->select(['personne', 'service']);

        if ($depuis = self::valableDepuis()) {
            $requete->where('le', '>=', $depuis->toDateString());
        }

        // Une personne sensibilisée 2 fois ne compte qu'une fois
        $sensibilisees = $requete->get()
            ->map(fn (Sensibilisation $s) => self::cle($s->personne, $s->service))
            ->unique()
            ->count();

        $effectif = $team->effectif_a_sensibiliser;

        return [
            'effectif' => $effectif,
            'sensibilisees' => $sensibilisees,
            'taux' => $effectif ? min(100, (int) round($sensibilisees * 100 / $effectif)) : null,
            'validite_mois' => config('formation.validite_mois'),
        ];
    }

    /**
     * Le bilan d'une période, pour le rapport annuel.
     *
     * @return array{sessions: int, personnes: int, heures: float}
     */
    public static function bilan(Team $team, CarbonInterface $debut, CarbonInterface $fin): array
    {
        $lignes = $team->sensibilisations()
            ->whereBetween('le', [$debut->toDateString(), $fin->toDateString()])
            ->get(['personne', 'service', 'duree_heures']);

        return [
            'sessions' => $lignes->count(),
            'personnes' => $lignes->map(fn (Sensibilisation $s) => self::cle($s->personne, $s->service))->unique()->count(),
            'heures' => (float) $lignes->sum(fn (Sensibilisation $s) => (float) $s->duree_heures),
        ];
    }

    /** « Mme  Adjovi » et « mme adjovi » du même service sont la même personne. */
    private static function cle(string $personne, ?string $service): string
    {
        return Str::lower(Str::squish($personne)).'|'.Str::lower(Str::squish((string) $service));
    }
}