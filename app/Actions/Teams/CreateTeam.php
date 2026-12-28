<?php

namespace App\Actions\Teams;

use App\Enums\RoleConformite;
use App\Enums\StatutValidation;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\ValidationOrganisations;
use Illuminate\Support\Facades\DB;

class CreateTeam
{
    /**
     * Create a new team and add the user as owner.
     *
     * Une organisation (équipe non personnelle) attend d'être acceptée par l'équipe dpo.bj
     * (plus d'essai gratuit, décision du boss du 22/12). Son créateur en devient le titulaire
     * et le responsable du traitement (modifiable ensuite). Les administrateurs sont prévenus.
     */
    public function handle(User $user, string $name, bool $isPersonal = false): Team
    {
        $team = DB::transaction(function () use ($user, $name, $isPersonal) {
            $team = Team::create([
                'name' => $name,
                'is_personal' => $isPersonal,
            ]);

            // Le statut n'est pas « fillable » : seul le back-office l'accepte ou le refuse
            $team->forceFill([
                'validation' => $isPersonal ? StatutValidation::Acceptee : StatutValidation::EnAttente,
                'validee_le' => $isPersonal ? now() : null,
            ])->save();

            $team->memberships()->create([
                'user_id' => $user->id,
                'role' => TeamRole::Owner,
                'role_conformite' => $isPersonal ? null : RoleConformite::Responsable,
            ]);

            $user->switchTeam($team);

            return $team;
        });

        // Après l'enregistrement : un e-mail qui ne part pas n'annule jamais la création
        if (! $isPersonal) {
            ValidationOrganisations::prevenirLesAdministrateurs($team);
        }

        return $team;
    }
}
