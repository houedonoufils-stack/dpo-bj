<?php

namespace App\Support;

use App\Enums\AccesAdmin;
use App\Enums\EvenementSecurite;
use App\Enums\StatutValidation;
use App\Models\Team;
use App\Models\User;
use App\Notifications\DecisionOrganisation;
use App\Notifications\NouvelleOrganisationAVerifier;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * La vérification des organisations par l'équipe dpo.bj (décision du boss, 22/12) :
 * une organisation créée dans Sitael attend l'accord d'un administrateur.
 * Acceptée, elle peut choisir une offre et payer ; refusée, elle reçoit le motif.
 */
class ValidationOrganisations
{
    /** Le nombre d'organisations qui attendent une décision (badge du menu, tableau de bord). */
    public static function nombreEnAttente(): int
    {
        return Team::query()
            ->where('is_personal', false)
            ->where('validation', StatutValidation::EnAttente->value)
            ->count();
    }

    /**
     * Prévient les administrateurs qui voient les organisations : un e-mail sans nom ni donnée
     * personnelle (seulement le numéro de l'organisation), à ouvrir dans le back-office.
     */
    public static function prevenirLesAdministrateurs(Team $team): void
    {
        $administrateurs = User::query()
            ->where('role_plateforme', 'admin')
            ->whereNull('desactive_le')
            ->get()
            ->filter(fn (User $admin) => $admin->aAcces(AccesAdmin::Organisations));

        foreach ($administrateurs as $admin) {
            try {
                $admin->notify(new NouvelleOrganisationAVerifier($team->id));
            } catch (Throwable $e) {
                report($e); // un e-mail qui ne part pas ne bloque pas l'inscription du client
            }
        }
    }

    public static function accepter(Team $team, User $admin): void
    {
        self::decider($team, $admin, StatutValidation::Acceptee, null);
    }

    public static function refuser(Team $team, User $admin, string $motif): void
    {
        $motif = trim($motif);

        if ($motif === '') {
            throw new InvalidArgumentException('Le motif du refus est obligatoire.');
        }

        self::decider($team, $admin, StatutValidation::Refusee, $motif);
    }

    private static function decider(Team $team, User $admin, StatutValidation $statut, ?string $motif): void
    {
        if ($team->is_personal) {
            throw new InvalidArgumentException('Un espace personnel ne se vérifie pas.');
        }

        DB::transaction(function () use ($team, $admin, $statut, $motif) {
            $team->forceFill([
                'validation' => $statut,
                'validee_le' => now(),
                'validee_par' => $admin->id,
                'motif_refus' => $motif,
            ])->save();
        });

        // Le journal garde la décision et l'administrateur, jamais le texte du motif
        JournalSecurite::noter(
            $statut === StatutValidation::Acceptee ? EvenementSecurite::OrganisationAcceptee : EvenementSecurite::OrganisationRefusee,
            details: ['organisation' => $team->id],
            auteurId: $admin->id,
        );

        // Le titulaire est prévenu par e-mail (sans donnée personnelle)
        $titulaire = $team->owner();

        if ($titulaire instanceof User) {
            try {
                $titulaire->notify(new DecisionOrganisation($team->slug, $statut === StatutValidation::Acceptee));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
