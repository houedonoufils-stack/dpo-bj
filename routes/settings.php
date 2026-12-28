<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Teams\TeamController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\Teams\TeamMemberController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\ExigerAccesOrganisation;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AbonnementController;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

        // Les organisations ne sont plus dans les Paramètres : elles ont leurs propres pages
    Route::get('organisations', [TeamController::class, 'index'])->name('teams.index');
    Route::post('settings/teams', [TeamController::class, 'store'])->name('teams.store');

    Route::middleware(EnsureTeamMembership::class)->group(function () {
        // Une organisation pas encore acceptée par l'équipe dpo.bj : seulement la page d'attente
        Route::get('organisations/{team}', [TeamController::class, 'edit'])
            ->middleware(ExigerAccesOrganisation::class.':validation')
            ->name('teams.edit');
        Route::patch('settings/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
        Route::delete('settings/teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');
        Route::post('settings/teams/{team}/switch', [TeamController::class, 'switch'])->name('teams.switch');
        Route::delete('settings/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');

        Route::patch('settings/teams/{team}/members/{user}', [TeamMemberController::class, 'update'])->name('teams.members.update');
        Route::delete('settings/teams/{team}/members/{user}', [TeamMemberController::class, 'destroy'])->name('teams.members.destroy');

        Route::post('settings/teams/{team}/invitations', [TeamInvitationController::class, 'store'])
            ->middleware(ExigerAccesOrganisation::class.':validation')
            ->name('teams.invitations.store');
        Route::delete('settings/teams/{team}/invitations/{invitation}', [TeamInvitationController::class, 'destroy'])->name('teams.invitations.destroy');
        
        // Abonnement de l'organisation (cahier des charges, section 4.2) : après l'accord de l'équipe dpo.bj
        Route::middleware(ExigerAccesOrganisation::class.':validation')->group(function () {
            Route::get('organisations/{team}/abonnement', [AbonnementController::class, 'show'])->name('abonnement.show');
            Route::post('organisations/{team}/abonnement', [AbonnementController::class, 'choisir'])->name('abonnement.choisir');
            Route::get('organisations/{team}/abonnement/paiement', [AbonnementController::class, 'paiement'])->name('abonnement.paiement');

            Route::post('organisations/{team}/abonnement/payer', [AbonnementController::class, 'payer'])
                ->middleware('throttle:10,1')
                ->name('abonnement.payer');
            Route::get('organisations/{team}/abonnement/retour', [AbonnementController::class, 'retour'])
                ->name('abonnement.retour');
            Route::get('organisations/{team}/abonnement/recus/{paiement}', [AbonnementController::class, 'recu'])
                ->whereNumber('paiement')
                ->name('abonnement.recu');
        });
    });

    
// Anciennes adresses des organisations (avant le 03/12/2026) : on redirige vers les nouvelles
Route::middleware(['auth'])->group(function () {
    Route::get('settings/teams', fn () => redirect('/organisations', 301));
    Route::get('settings/teams/{team}', fn (string $team) => redirect("/organisations/{$team}", 301));
});

});
