<?php

namespace App\Actions\Teams;

use App\Enums\RoleConformite;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTeam
{
    /**
     * Create a new team and add the user as owner.
     *
     * Une organisation (équipe non personnelle) démarre avec l'essai gratuit, et son créateur
     * en devient le titulaire et le responsable du traitement (modifiable ensuite).
     */
    public function handle(User $user, string $name, bool $isPersonal = false): Team
    {
        return DB::transaction(function () use ($user, $name, $isPersonal) {
            $team = Team::create([
                'name' => $name,
                'is_personal' => $isPersonal,
                'essai_jusqu_au' => $isPersonal ? null : now()->addDays((int) config('sitael.essai_jours', 15)),
            ]);

            $team->memberships()->create([
                'user_id' => $user->id,
                'role' => TeamRole::Owner,
                'role_conformite' => $isPersonal ? null : RoleConformite::Responsable,
            ]);

            $user->switchTeam($team);

            return $team;
        });
    }
}
