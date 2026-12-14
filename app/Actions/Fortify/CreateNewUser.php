<?php

namespace App\Actions\Fortify;

use App\Actions\Teams\CreateTeam;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\EvenementSecurite;
use App\Models\User;
use App\Notifications\TentativeInscription;
use App\Support\JournalSecurite;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use App\Models\TeamInvitation;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Adresse déjà inscrite : on prévient son titulaire (au plus une fois par heure) et on le note au journal.
     * Le formulaire refuse ensuite l'inscription comme avant (règle « unique »).
     */
    private function prevenirSiAdresseDejaUtilisee(mixed $email): void
    {
        if (! is_string($email) || trim($email) === '') {
            return;
        }

        $existant = User::query()->where('email', Str::lower(trim($email)))->first();

        if ($existant === null) {
            return;
        }

        JournalSecurite::noter(EvenementSecurite::InscriptionAdresseExistante, (int) $existant->id);

        if (Cache::add('tentative-inscription|'.$existant->id, true, now()->addHour())) {
            $existant->notify(new TentativeInscription(now()->format('d/m/Y à H:i')));
        }
    }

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
        // Champ piège, invisible pour une personne : seul un robot le remplit
        if (filled($input['site_web'] ?? null)) {
            JournalSecurite::noter(EvenementSecurite::RobotBloque, details: ['formulaire' => 'inscription']);

            throw ValidationException::withMessages(['email' => 'Inscription impossible pour le moment. Réessayez plus tard.']);
        }

        $this->prevenirSiAdresseDejaUtilisee($input['email'] ?? null);

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], [
            'email.unique' => 'Impossible de créer un compte avec cette adresse. Si elle est à vous, connectez-vous ou utilisez « Mot de passe oublié ».',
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
