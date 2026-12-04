<?php

namespace App\Actions\Fortify;

use App\Actions\Teams\CreateTeam;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use App\Models\TeamInvitation;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private CreateTeam $createTeam)
    {
        //
    }

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $this->createTeam->handle($user, $user->name."'s Team", isPersonal: true);

            // Inscription depuis une invitation, avec l'adresse invitée : le code reçu par e-mail
            // prouve déjà l'adresse. On la confirme et on accepte l'invitation directement.
            $invitation = TeamInvitation::query()
                ->where('code', $input['invitation'] ?? '')
                ->whereNull('accepted_at')
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
                ->first();

            if ($invitation && strtolower($invitation->email) === strtolower($user->email)) {
                $user->forceFill(['email_verified_at' => now()])->save();

                $invitation->team->memberships()->firstOrCreate(
                    ['user_id' => $user->id],
                    ['role' => $invitation->role, 'role_conformite' => $invitation->role_conformite],
                );
                $invitation->update(['accepted_at' => now()]);

                $user->switchTeam($invitation->team);
            }

            return $user;
        });
    }
}
