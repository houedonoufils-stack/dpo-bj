<?php

namespace App\Console\Commands;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Notifications\AlerteSitael;
use Illuminate\Console\Command;

/**
 * Chaque jour : prévient le titulaire et les administrateurs quand l'essai gratuit
 * se termine dans 3 jours ou aujourd'hui, sans abonnement payé.
 */
class RappelsFinEssai extends Command
{
    protected $signature = 'sitael:rappels-essai';

    protected $description = "Prévient les organisations dont l'essai gratuit se termine bientôt";

    public function handle(): int
    {
        $envoyes = 0;

        foreach ([3, 0] as $joursRestants) {
            $organisations = Team::query()
                ->where('is_personal', false)
                ->whereDate('essai_jusqu_au', today()->addDays($joursRestants))
                ->get();

            foreach ($organisations as $team) {
                if ($team->abonnementActif()) {
                    continue;
                }

                $texte = $joursRestants === 0
                    ? "L'essai gratuit de « {$team->name} » se termine aujourd'hui : choisissez une offre pour continuer."
                    : "L'essai gratuit de « {$team->name} » se termine le {$team->essai_jusqu_au->format('d/m/Y')} : choisissez une offre.";

                $team->members()
                    ->wherePivotIn('role', [TeamRole::Owner->value, TeamRole::Admin->value])
                    ->get()
                    ->each(function (User $user) use ($team, $texte, &$envoyes) {
                        $user->notify(new AlerteSitael(
                            'Fin de l\'essai gratuit',
                            $texte,
                            "/organisations/{$team->slug}/abonnement",
                        ));
                        $envoyes++;
                    });
            }
        }

        $this->info("{$envoyes} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}