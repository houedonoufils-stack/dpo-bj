<?php



use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\ExigerAccesOrganisation;
use App\Http\Controllers\AttenteOrganisationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Site\AccueilController;
use App\Http\Controllers\Site\DiagnosticController;
use App\Http\Controllers\Site\LogicielController;
use App\Http\Controllers\Site\SolutionsController;
use App\Http\Controllers\Site\LivreVController;
use App\Http\Controllers\Site\FormulairesController;
use App\Http\Controllers\Site\TarifsController;
use App\Http\Controllers\Site\ApprendreController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\LegalController;

use App\Http\Controllers\ValiderCodePresenceController;
use App\Http\Controllers\LienInvitationController;

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RegistreController;
use App\Http\Controllers\FormaliteController;
use App\Http\Controllers\ViolationController;

use App\Http\Controllers\AipdController;

use App\Http\Controllers\ProcedureApdpController;

use App\Http\Controllers\RapportAnnuelController;

use App\Http\Controllers\SensibilisationController;

use App\Http\Controllers\BackOffice\RecuPaiementController;
/*
|--------------------------------------------------------------------------
| Site public dpo.bj (Blade, section 4.1 du cahier des charges)
|--------------------------------------------------------------------------
*/
Route::get('/', AccueilController::class)->name('home');

Route::name('site.')->group(function () {
    Route::get('/diagnostic', [DiagnosticController::class, 'show'])->name('diagnostic');
    Route::post('/diagnostic', [DiagnosticController::class, 'evaluer'])->name('diagnostic.evaluer');
    Route::get('/outil', [LogicielController::class, 'outil'])->name('outil');
    Route::permanentRedirect('/logiciel', '/outil');
    Route::permanentRedirect('/logiciel/mobile', '/outil');
    Route::view('/quiz', 'site.quiz')->name('quiz');
    Route::get('/solutions/secteurs', [SolutionsController::class, 'secteurs'])->name('secteurs');
    Route::get('/services', [SolutionsController::class, 'services'])->name('services');
    Route::get('/livre-v', LivreVController::class)->name('livre-v');
    Route::get('/formulaires', FormulairesController::class)->name('formulaires');
    Route::get('/academie', [ApprendreController::class, 'academie'])->name('academie');
    Route::get('/ressources', [ApprendreController::class, 'ressources'])->name('ressources');
    Route::get('/tarifs', TarifsController::class)->name('tarifs');
    Route::get('/contact', [ContactController::class, 'show'])->name('contact');
    Route::post('/contact', [ContactController::class, 'envoyer'])
    ->middleware('throttle:5,1')
    ->name('contact.envoyer');
    Route::view('/scanner', 'site.page', ['titre' => 'Scanner de site'])->name('scanner');
    Route::get('/mentions-legales', [LegalController::class, 'mentions'])->name('mentions');
    Route::get('/confidentialite', [LegalController::class, 'confidentialite'])->name('confidentialite');
});

// La page d'attente : organisation pas encore vérifiée, refusée, ou sans offre payée (décision du boss, 22/12)
Route::get('{current_team}/en-attente', AttenteOrganisationController::class)
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->name('organisation.attente');

// Travailler dans une organisation : elle doit être acceptée par l'équipe dpo.bj ET avoir une offre payée
Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, ExigerAccesOrganisation::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        // Onboarding de l'organisation (cahier des charges, section 4.3)
        Route::get('demarrage', [OnboardingController::class, 'questions'])->name('onboarding.questions');
        Route::post('demarrage', [OnboardingController::class, 'enregistrerQuestions'])->name('onboarding.questions.enregistrer');
        Route::get('demarrage/traitements', [OnboardingController::class, 'traitements'])->name('onboarding.traitements');
        Route::post('demarrage/traitements', [OnboardingController::class, 'enregistrerTraitements'])->name('onboarding.traitements.enregistrer');
        
        // Registre des traitements (cahier des charges, section 3.1)
        Route::get('registre', [RegistreController::class, 'index'])->name('registre.index');
        Route::post('registre', [RegistreController::class, 'store'])->name('registre.store');
        Route::get('registre/{traitement}', [RegistreController::class, 'show'])->whereNumber('traitement')->name('registre.fiche');
        Route::patch('registre/{traitement}', [RegistreController::class, 'update'])->whereNumber('traitement')->name('registre.update');

        Route::post('registre/{traitement}/circuit', \App\Http\Controllers\CircuitController::class)
            ->whereNumber('traitement')
            ->name('registre.circuit');

        Route::get('registre/{traitement}/versions', \App\Http\Controllers\VersionsController::class)
            ->whereNumber('traitement')
            ->name('registre.versions');
        
        Route::get('registre/export/pdf', [\App\Http\Controllers\ExportRegistreController::class, 'pdf'])
            ->name('registre.export.pdf');
        Route::get('registre/export/excel', [\App\Http\Controllers\ExportRegistreController::class, 'excel'])
            ->name('registre.export.excel');
        
                // Formalités APDP (cahier §3.2)
        Route::get('formalites', [FormaliteController::class, 'index'])->name('formalites.index');
        Route::get('formalites/nouveau', [FormaliteController::class, 'create'])->name('formalites.create');
        Route::post('formalites', [FormaliteController::class, 'store'])->name('formalites.store');
        Route::get('formalites/{formalite}', [FormaliteController::class, 'show'])
            ->whereNumber('formalite')->name('formalites.show');
        Route::post('formalites/{formalite}/etape', [FormaliteController::class, 'etape'])
            ->whereNumber('formalite')->name('formalites.etape');
        
                // Violations de données (cahier §3.9, offre Pro)
        Route::get('violations', [ViolationController::class, 'index'])->name('violations.index');
        Route::post('violations', [ViolationController::class, 'store'])->name('violations.store');
        Route::get('violations/{violation}', [ViolationController::class, 'show'])
            ->whereNumber('violation')->name('violations.show');
        Route::post('violations/{violation}/action', [ViolationController::class, 'action'])
            ->whereNumber('violation')->name('violations.action');
        

                // Audit et analyse d'impact (cahier §3.8, offre Pro)
        Route::get('analyses-impact', [AipdController::class, 'index'])->name('aipd.index');
        Route::post('analyses-impact', [AipdController::class, 'store'])->name('aipd.store');
        Route::get('analyses-impact/{aipd}', [AipdController::class, 'show'])
            ->whereNumber('aipd')->name('aipd.show');
        Route::post('analyses-impact/{aipd}/action', [AipdController::class, 'action'])
            ->whereNumber('aipd')->name('aipd.action');
        
        Route::get('controles-apdp', [ProcedureApdpController::class, 'index'])->name('procedures-apdp.index');
        Route::post('controles-apdp', [ProcedureApdpController::class, 'store'])->name('procedures-apdp.store');
        Route::post('controles-apdp/accueil', [ProcedureApdpController::class, 'accueil'])->name('procedures-apdp.accueil');
        Route::get('controles-apdp/{procedure}', [ProcedureApdpController::class, 'show'])
            ->whereNumber('procedure')->name('procedures-apdp.show');
        Route::post('controles-apdp/{procedure}/action', [ProcedureApdpController::class, 'action'])
            ->whereNumber('procedure')->name('procedures-apdp.action');

        
                // Rapport annuel à l'APDP (cahier §3.10, offres Avancé et Pro)
        Route::get('rapports-annuels', [RapportAnnuelController::class, 'index'])->name('rapports-annuels.index');
        Route::post('rapports-annuels', [RapportAnnuelController::class, 'store'])->name('rapports-annuels.store');
        Route::get('rapports-annuels/{rapport}', [RapportAnnuelController::class, 'show'])
            ->whereNumber('rapport')->name('rapports-annuels.show');
        Route::post('rapports-annuels/{rapport}/action', [RapportAnnuelController::class, 'action'])
            ->whereNumber('rapport')->name('rapports-annuels.action');

        Route::get('rapports-annuels/{rapport}/pdf', [RapportAnnuelController::class, 'pdf'])
            ->whereNumber('rapport')->name('rapports-annuels.pdf');

        Route::get('formation-protection-donnees', [SensibilisationController::class, 'index'])->name('sensibilisation.index');
        Route::post('formation-protection-donnees/action', [SensibilisationController::class, 'action'])->name('sensibilisation.action');


        Route::get('taches', [\App\Http\Controllers\TacheController::class, 'index'])->name('taches.index');
        Route::patch('taches/{tache}/terminer', [\App\Http\Controllers\TacheController::class, 'terminer'])
            ->whereNumber('tache')
            ->name('taches.terminer');
        
                // Contrôles et injonctions de l'APDP (cahier §3.12, offres Avancé et Pro)
        
    });

// Lien reçu par e-mail : ouvert à tous, connecté ou non (il envoie chacun au bon endroit)
Route::get('invitations/{invitation}', [LienInvitationController::class, 'afficher'])->name('invitations.afficher');

// FedaPay prévient le serveur d'un paiement : sans connexion, protégé par la signature
Route::post('webhooks/fedapay', \App\Http\Controllers\WebhookFedapayController::class)
    ->middleware('throttle:60,1')
    ->name('webhooks.fedapay');

// « Me déconnecter et continuer », quand un autre compte est connecté
Route::post('invitations/{invitation}/changer-de-compte', [LienInvitationController::class, 'changerDeCompte'])
    ->middleware('auth')
    ->name('invitations.changer-de-compte');

Route::middleware(['auth'])->group(function () {
    // Notifications de la cloche 🔔 (chacun ne touche qu'aux siennes)
    Route::post('notifications/tout-lu', [NotificationController::class, 'toutLu'])->name('notifications.tout-lu');
    Route::post('notifications/{id}/ouvrir', [NotificationController::class, 'ouvrir'])->name('notifications.ouvrir');
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
        // Saisie du code de présence par l'apprenant : 10 essais par minute au plus
    Route::post('presence', ValiderCodePresenceController::class)
        ->middleware(['verified', 'throttle:10,1'])
        ->name('presence.valider');
    
});

// Back-office : reçu d'un paiement pour l'admin (hors de /admin, réservé à l'admin).
Route::middleware('auth')->group(function () {
    Route::get('back-office/recus/{paiement}', RecuPaiementController::class)
        ->whereNumber('paiement')
        ->name('backoffice.recu');
});

require __DIR__.'/settings.php';



