<?php

use App\Http\Controllers\AccesController;
use App\Http\Controllers\ActiviteController;
use App\Http\Controllers\BudgetAnnuelController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CalendrierEditorialController;
use App\Http\Controllers\CampagneController;
use App\Http\Controllers\Crm\CandidateController as CrmCandidateController;
use App\Http\Controllers\Crm\DashboardController as CrmDashboardController;
use App\Http\Controllers\Crm\ExportController as CrmExportController;
use App\Http\Controllers\Crm\ImportController as CrmImportController;
use App\Http\Controllers\Crm\OnlineTestController as CrmOnlineTestController;
use App\Http\Controllers\Crm\OnlineTestLinkController as CrmOnlineTestLinkController;
use App\Http\Controllers\Crm\OnlineTestQuestionController as CrmOnlineTestQuestionController;
use App\Http\Controllers\Crm\OnlineTestResultController as CrmOnlineTestResultController;
use App\Http\Controllers\Crm\PipelineController as CrmPipelineController;
use App\Http\Controllers\Crm\SettingsController as CrmSettingsController;
use App\Http\Controllers\OnlineTestTakeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\EcoleController;
use App\Http\Controllers\DepartementController;
use App\Http\Controllers\DepenseController;
use App\Http\Controllers\EvenementController;
use App\Http\Controllers\EnseignantController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\LinkRedirectController;
use App\Http\Controllers\NavbarMenuController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjetController;
use App\Http\Controllers\StatistiqueController;
use App\Http\Controllers\ItTicketController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockMouvementController;
use App\Http\Controllers\TrackedLinkController;
use App\Http\Controllers\UserController;
use App\Support\ResourceRoutes;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->to(auth()->user()->homeUrl())
        : redirect()->route('login');
});

Route::get('/l/{slug}', LinkRedirectController::class)
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('liens.redirect');

Route::prefix('t')->name('online-tests.take.')->where(['token' => '[A-Za-z0-9]+'])->group(function () {
    Route::get('/{token}', [OnlineTestTakeController::class, 'show'])->name('show');
    Route::post('/{token}/start', [OnlineTestTakeController::class, 'start'])->name('start');
    Route::get('/{token}/examen', [OnlineTestTakeController::class, 'exam'])->name('exam');
    Route::get('/{token}/time', [OnlineTestTakeController::class, 'time'])->name('time');
    Route::post('/{token}/cancel', [OnlineTestTakeController::class, 'cancel'])->name('cancel');
    Route::post('/{token}/submit', [OnlineTestTakeController::class, 'submit'])->name('submit');
});

Route::middleware(['auth', 'departement.menu', 'compte.ecole'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::middleware('permission:discussions.view')->group(function () {
        Route::get('/discussions/poll', [DiscussionController::class, 'poll'])->name('discussions.poll');
        Route::get('/discussions/fichiers/{file}', [DiscussionController::class, 'showFile'])->name('discussions.files.show');
        Route::get('/discussions', [DiscussionController::class, 'index'])->name('discussions.index');
        Route::post('/discussions', [DiscussionController::class, 'store'])->name('discussions.store');
        Route::get('/discussions/{group}/messages', [DiscussionController::class, 'messages'])->name('discussions.messages');
        Route::post('/discussions/{group}/messages', [DiscussionController::class, 'storeMessage'])->name('discussions.messages.store');
        Route::post('/discussions/{group}/membres', [DiscussionController::class, 'storeMembers'])->name('discussions.members.store');
        Route::delete('/discussions/{group}/membres/{user}', [DiscussionController::class, 'destroyMember'])->name('discussions.members.destroy');
        Route::delete('/discussions/{group}', [DiscussionController::class, 'destroy'])->name('discussions.destroy');
    });
    Route::post('/notifications/mark-read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::delete('/notifications', [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
    Route::get('/notes', [NoteController::class, 'show'])->name('notes.show');
    Route::put('/notes', [NoteController::class, 'update'])->name('notes.update');
    Route::post('/notes/image', [NoteController::class, 'uploadImage'])->name('notes.image');
    Route::get('/activite', [ActiviteController::class, 'index'])
        ->middleware('permission:activite.view')
        ->name('activite.index');

    Route::middleware('permission:ecole.view')->prefix('ecole')->name('ecole.')->group(function () {
        Route::get('/', [EcoleController::class, 'dashboard'])->name('dashboard');
        Route::get('/etudiants/crm', [EcoleController::class, 'searchCrm'])->name('etudiants.crm');
        Route::get('/etudiants', [EcoleController::class, 'etudiants'])->name('etudiants.index');
        Route::post('/etudiants', [EcoleController::class, 'storeEtudiant'])->name('etudiants.store');
        Route::get('/etudiants/{etudiant}', [EcoleController::class, 'showEtudiant'])->name('etudiants.show');
        Route::get('/etudiants/{etudiant}/modifier', [EcoleController::class, 'editEtudiant'])->name('etudiants.edit');
        Route::put('/etudiants/{etudiant}', [EcoleController::class, 'updateEtudiant'])->name('etudiants.update');
        Route::delete('/etudiants/{etudiant}', [EcoleController::class, 'destroyEtudiant'])->name('etudiants.destroy');
        Route::get('/classes', [EcoleController::class, 'classes'])->name('classes.index');
        Route::get('/groupes', [EcoleController::class, 'groupes'])->name('groupes.index');
        Route::post('/groupes', [EcoleController::class, 'storeGroupe'])->name('groupes.store');
        Route::get('/groupes/{groupe}', [EcoleController::class, 'showGroupe'])->name('groupes.show');
        Route::get('/groupes/{groupe}/export', [EcoleController::class, 'exportGroupe'])->name('groupes.export');
        Route::post('/groupes/{groupe}/presence', [EcoleController::class, 'storePresenceGroupe'])->name('groupes.presence');
        Route::delete('/groupes/{groupe}', [EcoleController::class, 'destroyGroupe'])->name('groupes.destroy');
        Route::get('/matieres', [EcoleController::class, 'matieres'])->name('matieres.index');
        Route::post('/matieres', [EcoleController::class, 'storeMatiere'])->name('matieres.store');
        Route::delete('/matieres/{matiere}', [EcoleController::class, 'destroyMatiere'])->name('matieres.destroy');
        Route::get('/compte-enseignant', [EcoleController::class, 'compteEnseignant'])->name('compte-enseignant');
        Route::post('/compte-enseignant/{enseignant}/mot-de-passe', [EcoleController::class, 'reinitialiserMotDePasseEnseignant'])->name('compte-enseignant.password');
        Route::get('/compte-parents', [EcoleController::class, 'compteParents'])->name('compte-parents');
        Route::put('/compte-parents/{parent}', [EcoleController::class, 'updateCompteParent'])->name('compte-parents.update');
        Route::delete('/compte-parents/{parent}', [EcoleController::class, 'destroyCompteParent'])->name('compte-parents.destroy');
        Route::get('/enseignants', [EcoleController::class, 'enseignants'])->name('enseignants.index');
        Route::post('/enseignants', [EcoleController::class, 'storeEnseignant'])->name('enseignants.store');
        Route::delete('/enseignants/{enseignant}', [EcoleController::class, 'destroyEnseignant'])->name('enseignants.destroy');
        Route::post('/annee-universitaire', [EcoleController::class, 'annee'])->name('annee');
        Route::get('/presence', [EcoleController::class, 'presence'])->name('presence.index');
        Route::post('/presence', [EcoleController::class, 'storePresence'])->name('presence.store');
        Route::get('/emplois-du-temps', [EcoleController::class, 'emplois'])->name('emplois.index');
        Route::post('/emplois-du-temps', [EcoleController::class, 'storeSeance'])->name('emplois.store');
        Route::delete('/emplois-du-temps/{seance}', [EcoleController::class, 'destroySeance'])->name('emplois.destroy');
        Route::get('/retards-absences', [EcoleController::class, 'absences'])->name('absences.index');
        Route::post('/retards-absences', [EcoleController::class, 'storeAbsence'])->name('absences.store');
        Route::delete('/retards-absences/{assiduite}', [EcoleController::class, 'destroyAbsence'])->name('absences.destroy');
        Route::get('/bulletins', [EcoleController::class, 'bulletins'])->name('bulletins.index');
        Route::get('/parametres', [EcoleController::class, 'parametres'])->name('parametres.index');
        Route::post('/parametres/salles', [EcoleController::class, 'storeSalle'])->name('parametres.salles.store');
        Route::delete('/parametres/salles/{salle}', [EcoleController::class, 'destroySalle'])->name('parametres.salles.destroy');
    });

    ResourceRoutes::register('budget-annuels', BudgetAnnuelController::class, 'budget_annuel');
    Route::post('budget-annuels/categories', [BudgetAnnuelController::class, 'storeCategorie'])
        ->middleware('permission:budget_annuel.update')
        ->name('budget-annuels.categories.store');
    Route::delete('budget-annuels/categories/{categorie}', [BudgetAnnuelController::class, 'destroyCategorie'])
        ->middleware('permission:budget_annuel.update')
        ->name('budget-annuels.categories.destroy');
    Route::get('budget-annuels/{budget_annuel}', [BudgetAnnuelController::class, 'show'])
        ->middleware('permission:budget_annuel.view')
        ->name('budget-annuels.show');
    ResourceRoutes::register('budgets', BudgetController::class, 'budget_mensuel');
    ResourceRoutes::register('depenses', DepenseController::class, 'depenses');
    ResourceRoutes::register('fournisseurs', FournisseurController::class, 'fournisseurs');
    ResourceRoutes::register('campagnes', CampagneController::class, 'campagnes');
    Route::middleware('permission:suivi_liens.view')->group(function () {
        Route::get('suivi-liens', [TrackedLinkController::class, 'index'])->name('suivi-liens.index');
        Route::get('suivi-liens/create', [TrackedLinkController::class, 'create'])
            ->middleware('permission:suivi_liens.create')
            ->name('suivi-liens.create');
        Route::post('suivi-liens', [TrackedLinkController::class, 'store'])
            ->middleware('permission:suivi_liens.create')
            ->name('suivi-liens.store');
        Route::get('suivi-liens/{suivi_lien}', [TrackedLinkController::class, 'show'])->name('suivi-liens.show');
        Route::get('suivi-liens/{suivi_lien}/qr', [TrackedLinkController::class, 'qr'])
            ->name('suivi-liens.qr');
        Route::get('suivi-liens/{suivi_lien}/qr/download', [TrackedLinkController::class, 'downloadQr'])
            ->name('suivi-liens.qr.download');
        Route::get('suivi-liens/{suivi_lien}/edit', [TrackedLinkController::class, 'edit'])
            ->middleware('permission:suivi_liens.update')
            ->name('suivi-liens.edit');
        Route::put('suivi-liens/{suivi_lien}', [TrackedLinkController::class, 'update'])
            ->middleware('permission:suivi_liens.update')
            ->name('suivi-liens.update');
        Route::delete('suivi-liens/{suivi_lien}', [TrackedLinkController::class, 'destroy'])
            ->middleware('permission:suivi_liens.delete')
            ->name('suivi-liens.destroy');
    });

    Route::middleware('permission:crm.view')->prefix('crm')->name('crm.')->group(function () {
        Route::get('/', CrmDashboardController::class)->name('dashboard');
        Route::get('/pipeline', CrmPipelineController::class)->name('pipeline');
        Route::get('/export', [CrmExportController::class, 'index'])->name('export');
        Route::post('/export', [CrmExportController::class, 'download'])->name('export.download');
        Route::get('/parametres', [CrmSettingsController::class, 'index'])->name('settings');
        Route::post('/parametres/rentrees', [CrmSettingsController::class, 'storeIntake'])
            ->middleware('permission:crm.update')
            ->name('settings.intakes.store');
        Route::patch('/parametres/rentrees/{intake}', [CrmSettingsController::class, 'updateIntake'])
            ->middleware('permission:crm.update')
            ->name('settings.intakes.update');
        Route::patch('/parametres/rentrees/{intake}/toggle', [CrmSettingsController::class, 'toggleIntake'])
            ->middleware('permission:crm.update')
            ->name('settings.intakes.toggle');
        Route::delete('/parametres/rentrees/{intake}', [CrmSettingsController::class, 'destroyIntake'])
            ->middleware('permission:crm.update')
            ->name('settings.intakes.destroy');
        Route::post('/parametres/programmes', [CrmSettingsController::class, 'storeProgramme'])
            ->middleware('permission:crm.update')
            ->name('settings.programmes.store');
        Route::patch('/parametres/programmes/{programme}/toggle', [CrmSettingsController::class, 'toggleProgramme'])
            ->middleware('permission:crm.update')
            ->name('settings.programmes.toggle');
        Route::delete('/parametres/programmes/{programme}', [CrmSettingsController::class, 'destroyProgramme'])
            ->middleware('permission:crm.update')
            ->name('settings.programmes.destroy');
        Route::post('/parametres/documents', [CrmSettingsController::class, 'storeDocumentType'])
            ->middleware('permission:crm.update')
            ->name('settings.document-types.store');
        Route::patch('/parametres/documents/{documentType}/required', [CrmSettingsController::class, 'toggleDocumentTypeRequired'])
            ->middleware('permission:crm.update')
            ->name('settings.document-types.toggle-required');
        Route::patch('/parametres/documents/{documentType}/toggle', [CrmSettingsController::class, 'toggleDocumentType'])
            ->middleware('permission:crm.update')
            ->name('settings.document-types.toggle');
        Route::delete('/parametres/documents/{documentType}', [CrmSettingsController::class, 'destroyDocumentType'])
            ->middleware('permission:crm.update')
            ->name('settings.document-types.destroy');
        Route::post('/parametres/import', [CrmImportController::class, 'store'])
            ->middleware('permission:crm.update')
            ->name('settings.import');
        Route::post('/parametres/import-documents', [CrmImportController::class, 'storeDocuments'])
            ->middleware('permission:crm.update')
            ->name('settings.documents.import');
        Route::delete('/parametres/donnees', [CrmImportController::class, 'destroyAll'])
            ->middleware('permission:crm.update')
            ->name('settings.destroy-all');

        Route::get('/candidats', [CrmCandidateController::class, 'index'])->name('candidats.index');
        Route::get('/abandons', [CrmCandidateController::class, 'index'])->name('abandons');
        Route::get('/tasks/due', [CrmCandidateController::class, 'dueTasks'])->name('tasks.due');
        Route::get('/candidats/create', [CrmCandidateController::class, 'create'])
            ->middleware('permission:crm.create')
            ->name('candidats.create');
        Route::post('/candidats', [CrmCandidateController::class, 'store'])
            ->middleware('permission:crm.create')
            ->name('candidats.store');
        Route::get('/candidats/{candidat}', [CrmCandidateController::class, 'show'])->name('candidats.show');
        Route::get('/candidats/{candidat}/documents/{document}/fichier', [CrmCandidateController::class, 'downloadDocument'])->name('candidats.documents.download');
        Route::get('/candidats/{candidat}/documents/{document}/apercu', [CrmCandidateController::class, 'previewDocument'])->name('candidats.documents.preview');
        Route::get('/candidats/{candidat}/edit', [CrmCandidateController::class, 'edit'])
            ->middleware('permission:crm.update')
            ->name('candidats.edit');
        Route::put('/candidats/{candidat}', [CrmCandidateController::class, 'update'])
            ->middleware('permission:crm.update')
            ->name('candidats.update');
        Route::delete('/candidats/{candidat}', [CrmCandidateController::class, 'destroy'])
            ->middleware('permission:crm.delete')
            ->name('candidats.destroy');
        Route::post('/candidats/{candidat}/abandon', [CrmCandidateController::class, 'abandon'])
            ->middleware('permission:crm.update')
            ->name('candidats.abandon');
        Route::post('/candidats/{candidat}/notes', [CrmCandidateController::class, 'storeNote'])
            ->middleware('permission:crm.update')
            ->name('candidats.notes.store');
        Route::post('/candidats/{candidat}/interactions', [CrmCandidateController::class, 'storeInteraction'])
            ->middleware('permission:crm.update')
            ->name('candidats.interactions.store');
        Route::delete('/candidats/{candidat}/interactions/{interaction}', [CrmCandidateController::class, 'destroyInteraction'])
            ->middleware('permission:crm.update')
            ->name('candidats.interactions.destroy');
        Route::post('/candidats/{candidat}/tasks', [CrmCandidateController::class, 'storeTask'])
            ->middleware('permission:crm.update')
            ->name('candidats.tasks.store');
        Route::patch('/candidats/{candidat}/tasks/{task}/complete', [CrmCandidateController::class, 'completeTask'])
            ->middleware('permission:crm.update')
            ->name('candidats.tasks.complete');
        Route::delete('/candidats/{candidat}/tasks/{task}', [CrmCandidateController::class, 'destroyTask'])
            ->middleware('permission:crm.update')
            ->name('candidats.tasks.destroy');
        Route::delete('/candidats/{candidat}/documents/{document}', [CrmCandidateController::class, 'destroyDocument'])
            ->middleware('permission:crm.update')
            ->name('candidats.documents.destroy');
        Route::post('/candidats/{candidat}/documents', [CrmCandidateController::class, 'storeDocuments'])
            ->middleware('permission:crm.update')
            ->name('candidats.documents.store');
    });

    Route::middleware('permission:online_tests.view')->prefix('crm/tests')->name('crm.online-tests.')->group(function () {
        Route::get('/', [CrmOnlineTestController::class, 'index'])->name('index');
        Route::get('/create', [CrmOnlineTestController::class, 'create'])
            ->middleware('permission:online_tests.create')
            ->name('create');
        Route::post('/', [CrmOnlineTestController::class, 'store'])
            ->middleware('permission:online_tests.create')
            ->name('store');

        Route::get('/liens', [CrmOnlineTestLinkController::class, 'index'])->name('links.index');
        Route::get('/liens/create', [CrmOnlineTestLinkController::class, 'create'])
            ->middleware('permission:online_tests.create')
            ->name('links.create');
        Route::post('/liens', [CrmOnlineTestLinkController::class, 'store'])
            ->middleware('permission:online_tests.create')
            ->name('links.store');
        Route::delete('/liens/{invitation}', [CrmOnlineTestLinkController::class, 'destroy'])
            ->middleware('permission:online_tests.delete')
            ->name('links.destroy');

        Route::get('/resultats', [CrmOnlineTestResultController::class, 'index'])->name('results.index');
        Route::get('/resultats/{invitation}', [CrmOnlineTestResultController::class, 'show'])->name('results.show');
        Route::post('/resultats/{invitation}/noter', [CrmOnlineTestResultController::class, 'grade'])
            ->middleware('permission:online_tests.update')
            ->name('results.grade');

        Route::get('/{onlineTest}', [CrmOnlineTestController::class, 'show'])->name('show');
        Route::get('/{onlineTest}/edit', [CrmOnlineTestController::class, 'edit'])
            ->middleware('permission:online_tests.update')
            ->name('edit');
        Route::put('/{onlineTest}', [CrmOnlineTestController::class, 'update'])
            ->middleware('permission:online_tests.update')
            ->name('update');
        Route::delete('/{onlineTest}', [CrmOnlineTestController::class, 'destroy'])
            ->middleware('permission:online_tests.delete')
            ->name('destroy');

        Route::get('/{onlineTest}/questions', [CrmOnlineTestQuestionController::class, 'index'])->name('questions.index');
        Route::post('/{onlineTest}/questions', [CrmOnlineTestQuestionController::class, 'store'])
            ->middleware('permission:online_tests.update')
            ->name('questions.store');
        Route::put('/{onlineTest}/questions/{question}', [CrmOnlineTestQuestionController::class, 'update'])
            ->middleware('permission:online_tests.update')
            ->name('questions.update');
        Route::delete('/{onlineTest}/questions/{question}', [CrmOnlineTestQuestionController::class, 'destroy'])
            ->middleware('permission:online_tests.update')
            ->name('questions.destroy');
    });

    Route::prefix('stocks')->name('stocks.')->group(function () {
        ResourceRoutes::register('mouvements', StockMouvementController::class, 'stocks_mouvements', [
            'parameters' => ['mouvements' => 'mouvement'],
        ]);
    });
    ResourceRoutes::register('stocks', StockController::class, 'stocks');

    Route::prefix('it-tickets')->name('it-tickets.')->group(function () {
        Route::get('/', [ItTicketController::class, 'index'])
            ->middleware('permission:it_ticketing.view')
            ->name('index');
        Route::get('/create', [ItTicketController::class, 'create'])
            ->middleware('permission:it_ticketing.create')
            ->name('create');
        Route::post('/', [ItTicketController::class, 'store'])
            ->middleware('permission:it_ticketing.create')
            ->name('store');
        Route::get('/{ticket}', [ItTicketController::class, 'show'])
            ->middleware('permission:it_ticketing.view')
            ->name('show');
        Route::patch('/{ticket}/statut', [ItTicketController::class, 'updateStatus'])
            ->name('status');
        Route::delete('/{ticket}', [ItTicketController::class, 'destroy'])
            ->name('destroy');
    });

    Route::middleware('permission:gestion_projet.view')->prefix('gestion-projet')->name('gestion-projet.')->group(function () {
        Route::get('/', [ProjetController::class, 'index'])->name('index');
        Route::get('/cartes/{projet}', [ProjetController::class, 'show'])->name('cartes.show');
        Route::get('/pieces-jointes/{piece}/apercu', [ProjetController::class, 'previewPieceJointe'])->name('pieces.preview');
        Route::get('/pieces-jointes/{piece}/fichier', [ProjetController::class, 'downloadPieceJointe'])->name('pieces.download');

        Route::middleware('permission:gestion_projet.create')->group(function () {
            Route::post('/listes', [ProjetController::class, 'storeListe'])->name('listes.store');
            Route::post('/cartes', [ProjetController::class, 'store'])->name('cartes.store');
            Route::post('/etiquettes', [ProjetController::class, 'storeEtiquette'])->name('etiquettes.store');
            Route::post('/cartes/{projet}/checklists', [ProjetController::class, 'storeChecklist'])->name('cartes.checklists');
            Route::post('/checklists/{checklist}/items', [ProjetController::class, 'storeChecklistItem'])->name('checklists.items');
            Route::post('/cartes/{projet}/commentaires', [ProjetController::class, 'storeCommentaire'])->name('cartes.commentaires');
            Route::post('/cartes/{projet}/pieces-jointes', [ProjetController::class, 'storePieceJointe'])->name('cartes.pieces');
        });

        Route::middleware('permission:gestion_projet.update')->group(function () {
            Route::post('/listes/reorder', [ProjetController::class, 'reorderListes'])->name('listes.reorder');
            Route::patch('/listes/{liste}', [ProjetController::class, 'updateListe'])->name('listes.update');
            Route::post('/background', [ProjetController::class, 'updateBackground'])->name('background');
            Route::patch('/cartes/{projet}', [ProjetController::class, 'update'])->name('cartes.update');
            Route::post('/move', [ProjetController::class, 'move'])->name('cartes.move');
            Route::post('/cartes/{projet}/membres', [ProjetController::class, 'syncMembres'])->name('cartes.membres');
            Route::post('/cartes/{projet}/etiquettes', [ProjetController::class, 'syncEtiquettes'])->name('cartes.etiquettes');
            Route::patch('/checklist-items/{item}/toggle', [ProjetController::class, 'toggleChecklistItem'])->name('checklist-items.toggle');
            Route::patch('/commentaires/{commentaire}', [ProjetController::class, 'updateCommentaire'])->name('commentaires.update');
            Route::post('/commentaires/{commentaire}/reactions', [ProjetController::class, 'toggleCommentaireReaction'])->name('commentaires.reactions');
        });

        Route::middleware('permission:gestion_projet.delete')->group(function () {
            Route::delete('/listes/{liste}', [ProjetController::class, 'destroyListe'])->name('listes.destroy');
            Route::delete('/cartes/{projet}', [ProjetController::class, 'destroy'])->name('cartes.destroy');
            Route::delete('/checklists/{checklist}', [ProjetController::class, 'destroyChecklist'])->name('checklists.destroy');
            Route::delete('/checklist-items/{item}', [ProjetController::class, 'destroyChecklistItem'])->name('checklist-items.destroy');
            Route::delete('/commentaire-images/{image}', [ProjetController::class, 'destroyCommentaireImage'])->name('commentaire-images.destroy');
            Route::delete('/pieces-jointes/{piece}', [ProjetController::class, 'destroyPieceJointe'])->name('pieces.destroy');
        });
    });
    Route::get('/validation-achats', function () {
        return redirect()->route('gestion-projet.index');
    });

    ResourceRoutes::register('evenements', EvenementController::class, 'evenements');
    Route::middleware('permission:calendrier_editorial.view')->group(function () {
        Route::get('/calendrier-editorial', [CalendrierEditorialController::class, 'index'])->name('calendrier-editorial');
        Route::get('/calendrier-editorial/search', [CalendrierEditorialController::class, 'search'])->name('calendrier-editorial.search');
    });
    Route::post('/calendrier-editorial', [CalendrierEditorialController::class, 'store'])
        ->middleware('permission:calendrier_editorial.create')
        ->name('calendrier-editorial.store');
    Route::put('/calendrier-editorial/{editorialEvent}', [CalendrierEditorialController::class, 'update'])
        ->middleware('permission:calendrier_editorial.update')
        ->name('calendrier-editorial.update');
    Route::delete('/calendrier-editorial/{editorialEvent}', [CalendrierEditorialController::class, 'destroy'])
        ->middleware('permission:calendrier_editorial.delete')
        ->name('calendrier-editorial.destroy');

    Route::middleware('permission:calendrier_saan.view')->group(function () {
        Route::get('/calendrier-saan', [CalendrierEditorialController::class, 'index'])->name('calendrier-saan');
        Route::get('/calendrier-saan/search', [CalendrierEditorialController::class, 'search'])->name('calendrier-saan.search');
    });
    Route::post('/calendrier-saan', [CalendrierEditorialController::class, 'store'])
        ->middleware('permission:calendrier_saan.create')
        ->name('calendrier-saan.store');
    Route::put('/calendrier-saan/{editorialEvent}', [CalendrierEditorialController::class, 'update'])
        ->middleware('permission:calendrier_saan.update')
        ->name('calendrier-saan.update');
    Route::delete('/calendrier-saan/{editorialEvent}', [CalendrierEditorialController::class, 'destroy'])
        ->middleware('permission:calendrier_saan.delete')
        ->name('calendrier-saan.destroy');

    Route::middleware('permission:calendrier_krismasy.view')->group(function () {
        Route::get('/calendrier-krismasy', [CalendrierEditorialController::class, 'index'])->name('calendrier-krismasy');
        Route::get('/calendrier-krismasy/search', [CalendrierEditorialController::class, 'search'])->name('calendrier-krismasy.search');
    });
    Route::post('/calendrier-krismasy', [CalendrierEditorialController::class, 'store'])
        ->middleware('permission:calendrier_krismasy.create')
        ->name('calendrier-krismasy.store');
    Route::put('/calendrier-krismasy/{editorialEvent}', [CalendrierEditorialController::class, 'update'])
        ->middleware('permission:calendrier_krismasy.update')
        ->name('calendrier-krismasy.update');
    Route::delete('/calendrier-krismasy/{editorialEvent}', [CalendrierEditorialController::class, 'destroy'])
        ->middleware('permission:calendrier_krismasy.delete')
        ->name('calendrier-krismasy.destroy');
    Route::get('/statistiques', [StatistiqueController::class, 'index'])
        ->middleware('permission:statistiques.view')
        ->name('statistiques');

    Route::middleware('permission:enseignants.create')->group(function () {
        Route::get('enseignants/create', [EnseignantController::class, 'create'])->name('enseignants.create');
        Route::post('enseignants', [EnseignantController::class, 'store'])->name('enseignants.store');
    });
    Route::middleware('permission:enseignants.view')->group(function () {
        Route::get('enseignants', [EnseignantController::class, 'index'])->name('enseignants.index');
        Route::get('enseignants/{enseignant}', [EnseignantController::class, 'show'])->name('enseignants.show');
    });
    Route::middleware('permission:enseignants.update')->group(function () {
        Route::get('enseignants/{enseignant}/edit', [EnseignantController::class, 'edit'])->name('enseignants.edit');
        Route::put('enseignants/{enseignant}', [EnseignantController::class, 'update'])->name('enseignants.update');
    });
    Route::delete('enseignants/{enseignant}', [EnseignantController::class, 'destroy'])
        ->middleware('permission:enseignants.delete')
        ->name('enseignants.destroy');
    Route::get('/parametres/systeme', fn () => view('pages.placeholder', ['title' => 'Configuration système', 'subtitle' => 'Paramètres de l\'application']))
        ->middleware('permission:parametres.systeme')
        ->name('parametres.systeme');

    Route::prefix('navbar')->name('navbar.')->middleware('role:super_admin')->group(function () {
        Route::get('/', [NavbarMenuController::class, 'index'])->name('index');
        Route::put('/', [NavbarMenuController::class, 'update'])->name('update');
    });

    Route::prefix('acces')->name('acces.')->middleware('role:super_admin')->group(function () {
        Route::get('/', [AccesController::class, 'index'])->name('index');
        Route::post('/roles', [AccesController::class, 'storeRole'])->name('roles.store');
        Route::get('/roles/{role}', [AccesController::class, 'editRole'])->name('roles.edit');
        Route::put('/roles/{role}', [AccesController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [AccesController::class, 'destroyRole'])->name('roles.destroy');
        Route::get('/users/{user}', [AccesController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{user}', [AccesController::class, 'updateUser'])->name('users.update');
    });

    Route::post('/departement-actif', [DepartementController::class, 'switch'])->name('departement.switch');

    Route::middleware('permission:users.create')->group(function () {
        Route::post('/departements', [DepartementController::class, 'store'])->name('departements.store');
        Route::resource('users', UserController::class)->only(['create', 'store']);
    });
    Route::middleware('permission:users.view')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'show']);
    });
    Route::middleware('permission:users.update')->group(function () {
        Route::put('/departements/{departement}', [DepartementController::class, 'update'])->name('departements.update');
        Route::resource('users', UserController::class)->only(['edit', 'update']);
    });
    Route::middleware('permission:users.delete')->group(function () {
        Route::delete('/departements/{departement}', [DepartementController::class, 'destroy'])->name('departements.destroy');
        Route::resource('users', UserController::class)->only(['destroy']);
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
