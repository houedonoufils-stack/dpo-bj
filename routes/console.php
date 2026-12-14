<?php

use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');

use App\Models\DemandeContact;

// Supprime chaque nuit les demandes de contact de plus de 3 ans (art. 383)
Schedule::command('model:prune', ['--model' => [DemandeContact::class]])->daily();

// Journal de sécurité : les lignes de plus de 12 mois partent chaque nuit
Schedule::command('model:prune', ['--model' => [\App\Models\JournalSecurite::class]])->dailyAt('03:00');


// Chaque matin : rappel aux organisations dont l'essai gratuit se termine bientôt
Schedule::command('sitael:rappels-essai')->dailyAt('08:00')->timezone('Africa/Porto-Novo');


// Hébergement partagé : la tâche cron traite la file d'attente des e-mails chaque minute
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();



// Formalités APDP : délais de l'art. 412, chaque matin à 7 h (heure du Bénin)
Schedule::command('formalites:delais')->dailyAt('07:00')->timezone('Africa/Porto-Novo');

// Contrôles et injonctions de l'APDP : échéances, chaque matin à 7 h (heure du Bénin)
Schedule::command('procedures-apdp:echeances')->dailyAt('07:00')->timezone('Africa/Porto-Novo');