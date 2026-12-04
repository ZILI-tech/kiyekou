<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\Agent\MarchandController as AgentMarchandController;
use App\Http\Controllers\Agent\MarchandiseController as AgentMarchandiseController;
use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\Auth\InscriptionClientController;
use App\Http\Controllers\Auth\InscriptionMarchandController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\CompteClientController;
use App\Http\Controllers\Direction;
use App\Http\Controllers\Marchand;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\RechercheController;
use App\Http\Controllers\SuiviController;
use App\Http\Controllers\VitrineController;
use App\Models\Marche;
use Illuminate\Support\Facades\Route;

/*
| Espace public : présentation du marché, catégories, vitrines, recherche, plan,
| commande et suivi par QR code.
*/
Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::get('/categories', [CategorieController::class, 'index'])->name('categories.index');
Route::get('/categories/{categorie}', [CategorieController::class, 'show'])->name('categories.show');
Route::get('/recherche', [RechercheController::class, 'index'])->name('recherche');
Route::get('/plan', [PlanController::class, 'index'])->name('plan');
Route::get('/plan/donnees', [PlanController::class, 'donnees'])->name('plan.donnees');
Route::get('/marchands/{marchand}', [VitrineController::class, 'show'])->name('vitrine');
Route::get('/marchands/{marchand}/commander', [CommandeController::class, 'create'])->name('commande.creer');
Route::post('/marchands/{marchand}/commander', [CommandeController::class, 'store'])
    ->middleware('throttle:10,1')->name('commande.enregistrer');

Route::get('/suivi', [SuiviController::class, 'create'])->name('suivi');
Route::post('/suivi', [SuiviController::class, 'store'])->name('suivi.chercher');
Route::get('/c/{code}', [CommandeController::class, 'show'])->name('commande.suivi');
Route::get('/c/{code}/qr.svg', [CommandeController::class, 'qr'])->name('commande.qr');
Route::get('/c/{code}/statut', [CommandeController::class, 'statut'])->name('commande.statut');
Route::post('/c/{code}/annuler', [CommandeController::class, 'annuler'])->middleware('throttle:10,1')->name('commande.annuler');

/*
| Comptes
*/
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
    Route::post('/connexion', [ConnexionController::class, 'store'])->middleware('throttle:20,1')->name('connexion.envoyer');
    Route::get('/inscription', [InscriptionClientController::class, 'create'])->name('inscription');
    Route::post('/inscription', [InscriptionClientController::class, 'store'])->name('inscription.envoyer');
    Route::get('/inscription-marchand', [InscriptionMarchandController::class, 'create'])->name('inscription.marchand');
    Route::post('/inscription-marchand', [InscriptionMarchandController::class, 'store'])
        ->middleware('throttle:10,1')->name('inscription.marchand.envoyer');
});
Route::get('/code-oublie', fn () => view('auth.code-oublie', ['marche' => Marche::courant()]))->name('code.oublie');
Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->middleware('auth')->name('deconnexion');

Route::middleware('auth')->group(function () {
    Route::get('/mon-compte', [CompteClientController::class, 'index'])->name('client.compte');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/compte', [NotificationController::class, 'compte'])->name('notifications.compte');
    Route::post('/notifications/lues', [NotificationController::class, 'toutLire'])->name('notifications.lues');
});

/*
| Espace marchand
*/
Route::middleware(['auth', 'role:marchand'])->prefix('marchand')->name('marchand.')->group(function () {
    Route::get('/', [Marchand\TableauController::class, 'index'])->name('tableau');

    Route::get('/commandes', [Marchand\CommandeController::class, 'index'])->name('commandes.index');
    Route::get('/commandes/{commande}', [Marchand\CommandeController::class, 'show'])->name('commandes.show');
    Route::post('/commandes/{commande}/accepter', [Marchand\CommandeController::class, 'accepter'])->name('commandes.accepter');
    Route::post('/commandes/{commande}/lignes', [Marchand\CommandeController::class, 'enregistrer'])->name('commandes.enregistrer');
    Route::post('/commandes/{commande}/prete', [Marchand\CommandeController::class, 'prete'])->name('commandes.prete');
    Route::post('/commandes/{commande}/remettre', [Marchand\CommandeController::class, 'remettre'])->name('commandes.remettre');
    Route::post('/commandes/{commande}/annuler', [Marchand\CommandeController::class, 'annuler'])->name('commandes.annuler');

    Route::get('/scanner', [Marchand\ScannerController::class, 'index'])->name('scanner');
    Route::post('/scanner', [Marchand\ScannerController::class, 'store'])->name('scanner.chercher');

    Route::post('/marchandises/rapide', [Marchand\MarchandiseController::class, 'rapide'])->name('marchandises.rapide');
    Route::post('/marchandises/{marchandise}/basculer', [Marchand\MarchandiseController::class, 'basculer'])->name('marchandises.basculer');
    Route::resource('marchandises', Marchand\MarchandiseController::class)->except('show')
        ->parameters(['marchandises' => 'marchandise']);

    Route::get('/ventes', [Marchand\VenteController::class, 'index'])->name('ventes.index');
    Route::post('/ventes', [Marchand\VenteController::class, 'store'])->name('ventes.store');
    Route::delete('/ventes/{vente}', [Marchand\VenteController::class, 'destroy'])->name('ventes.destroy');

    Route::get('/statistiques', [Marchand\StatistiqueController::class, 'index'])->name('statistiques');
    Route::get('/fiche', [Marchand\FicheController::class, 'edit'])->name('fiche');
    Route::put('/fiche', [Marchand\FicheController::class, 'update'])->name('fiche.update');
});

/*
| Recensement sur le terrain : agents recenseurs et direction
*/
Route::middleware(['auth', 'role:agent,direction'])->prefix('agent')->name('agent.')->group(function () {
    Route::get('/', [AgentMarchandController::class, 'index'])->name('index');
    Route::get('/marchands/nouveau', [AgentMarchandController::class, 'create'])->name('marchands.create');
    Route::post('/marchands', [AgentMarchandController::class, 'store'])->name('marchands.store');
    Route::get('/marchands/{marchand}/modifier', [AgentMarchandController::class, 'edit'])->name('marchands.edit');
    Route::put('/marchands/{marchand}', [AgentMarchandController::class, 'update'])->name('marchands.update');
    Route::get('/marchands/{marchand}/identifiants', [AgentMarchandController::class, 'identifiants'])->name('identifiants');
    Route::get('/marchands/{marchand}/marchandises', [AgentMarchandiseController::class, 'index'])->name('marchandises.index');
    Route::post('/marchands/{marchand}/marchandises', [AgentMarchandiseController::class, 'store'])->name('marchandises.store');
    Route::delete('/marchands/{marchand}/marchandises/{marchandise}', [AgentMarchandiseController::class, 'destroy'])->name('marchandises.destroy');
});

/*
| Espace direction du marché
*/
Route::middleware(['auth', 'role:direction'])->prefix('direction')->name('direction.')->group(function () {
    Route::get('/', [Direction\TableauController::class, 'index'])->name('tableau');

    Route::get('/marchands', [Direction\MarchandController::class, 'index'])->name('marchands.index');
    Route::get('/marchands/export', [Direction\MarchandController::class, 'export'])->name('marchands.export');
    Route::get('/marchands/{marchand}', [Direction\MarchandController::class, 'show'])->name('marchands.show');
    Route::post('/marchands/{marchand}/valider', [Direction\MarchandController::class, 'valider'])->name('marchands.valider');
    Route::post('/marchands/{marchand}/refuser', [Direction\MarchandController::class, 'refuser'])->name('marchands.refuser');
    Route::post('/marchands/{marchand}/suspendre', [Direction\MarchandController::class, 'suspendre'])->name('marchands.suspendre');
    Route::post('/marchands/{marchand}/reactiver', [Direction\MarchandController::class, 'reactiver'])->name('marchands.reactiver');
    Route::post('/marchands/{marchand}/emplacement', [Direction\MarchandController::class, 'validerEmplacement'])->name('marchands.emplacement');
    Route::post('/marchands/{marchand}/code', [Direction\MarchandController::class, 'reinitialiserCode'])->name('marchands.code');

    Route::get('/validations', [Direction\ValidationController::class, 'index'])->name('validations');
    Route::get('/carte', [Direction\CarteController::class, 'index'])->name('carte');
    Route::get('/carte/donnees', [Direction\CarteController::class, 'donnees'])->name('carte.donnees');

    Route::get('/listes/{liste}', [Direction\ReferentielController::class, 'index'])->name('listes.index');
    Route::get('/listes/{liste}/nouveau', [Direction\ReferentielController::class, 'create'])->name('listes.create');
    Route::post('/listes/{liste}', [Direction\ReferentielController::class, 'store'])->name('listes.store');
    Route::get('/listes/{liste}/{id}/modifier', [Direction\ReferentielController::class, 'edit'])->whereNumber('id')->name('listes.edit');
    Route::put('/listes/{liste}/{id}', [Direction\ReferentielController::class, 'update'])->whereNumber('id')->name('listes.update');
    Route::post('/listes/{liste}/{id}/basculer', [Direction\ReferentielController::class, 'basculer'])->whereNumber('id')->name('listes.basculer');

    Route::get('/comptes', [Direction\CompteController::class, 'index'])->name('comptes.index');
    Route::get('/comptes/nouveau', [Direction\CompteController::class, 'create'])->name('comptes.create');
    Route::post('/comptes', [Direction\CompteController::class, 'store'])->name('comptes.store');
    Route::post('/comptes/{compte}/code', [Direction\CompteController::class, 'reinitialiser'])->name('comptes.reinitialiser');
    Route::post('/comptes/{compte}/basculer', [Direction\CompteController::class, 'basculer'])->name('comptes.basculer');

    Route::get('/parametres', [Direction\ParametreController::class, 'edit'])->name('parametres');
    Route::put('/parametres', [Direction\ParametreController::class, 'update'])->name('parametres.update');

    Route::get('/exports', [Direction\ExportController::class, 'index'])->name('exports');
    Route::get('/exports/commandes', [Direction\ExportController::class, 'commandes'])->name('exports.commandes');
    Route::get('/exports/ventes', [Direction\ExportController::class, 'ventes'])->name('exports.ventes');

    Route::get('/journal', [Direction\JournalController::class, 'index'])->name('journal');
});
