<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\Agent\MarchandController as AgentMarchandController;
use App\Http\Controllers\Agent\MarchandiseController as AgentMarchandiseController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\Auth\InscriptionClientController;
use App\Http\Controllers\Auth\InscriptionMarchandController;
use App\Http\Controllers\CarteMarchandController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\CompteClientController;
use App\Http\Controllers\Direction;
use App\Http\Controllers\LangueController;
use App\Http\Controllers\Livreur;
use App\Http\Controllers\Marchand;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\PanierController;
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
Route::get('/recherche/suggestions', [RechercheController::class, 'suggestions'])->middleware('throttle:120,1')->name('recherche.suggestions');
Route::get('/plan', [PlanController::class, 'index'])->name('plan');
Route::get('/plan/donnees', [PlanController::class, 'donnees'])->name('plan.donnees');
Route::get('/marchands/{marchand}', [VitrineController::class, 'show'])->name('vitrine');
Route::get('/marchands/{marchand}/commander', [CommandeController::class, 'create'])->name('commande.creer');
Route::post('/marchands/{marchand}/commander', [CommandeController::class, 'store'])
    ->middleware('throttle:10,1')->name('commande.enregistrer');

// Assistant budget et panier chez plusieurs marchands (lot 2)
Route::get('/assistant', [AssistantController::class, 'index'])->name('assistant');
Route::post('/assistant/panier', [AssistantController::class, 'commander'])->middleware('throttle:20,1')->name('assistant.commander');
Route::get('/panier', [PanierController::class, 'show'])->name('panier');
Route::post('/panier', [PanierController::class, 'modifier'])->name('panier.modifier');
Route::post('/panier/commander', [PanierController::class, 'commander'])->middleware('throttle:10,1')->name('panier.commander');
Route::post('/marchands/{marchand}/panier', [PanierController::class, 'ajouter'])->name('panier.ajouter');

Route::get('/suivi', [SuiviController::class, 'create'])->name('suivi');
// Page affichée sans réseau par le service worker (public/sw.js), qui l'enregistre à l'installation.
Route::view('/hors-connexion', 'hors-connexion')->name('hors-connexion');
Route::post('/langue', [LangueController::class, 'choisir'])->middleware('throttle:30,1')->name('langue');
Route::post('/suivi', [SuiviController::class, 'store'])->name('suivi.chercher');
Route::get('/c/{code}', [CommandeController::class, 'show'])->name('commande.suivi');
Route::get('/c/{code}/qr.svg', [CommandeController::class, 'qr'])->name('commande.qr');
Route::get('/c/{code}/statut', [CommandeController::class, 'statut'])->name('commande.statut');
Route::post('/c/{code}/annuler', [CommandeController::class, 'annuler'])->middleware('throttle:10,1')->name('commande.annuler');

// Paiement Mixx by Yas et Flooz d'une commande ou d'un panier (lot 3)
Route::post('/c/{code}/payer', [PaiementController::class, 'payer'])->middleware('throttle:10,1')->name('commande.payer');
Route::get('/paiement/{paiement}', [PaiementController::class, 'attente'])->name('paiement.attente');
Route::get('/paiement/{paiement}/etat', [PaiementController::class, 'etat'])->middleware('throttle:60,1')->name('paiement.etat');
Route::post('/paiement/{paiement}/simuler', [PaiementController::class, 'simuler'])->middleware('throttle:20,1')->name('paiement.simuler');
Route::post('/paiement/notification/{pilote}', [PaiementController::class, 'notification'])->middleware('throttle:120,1')->name('paiement.notification');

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
    Route::post('/commandes/{commande}/signaler', [Marchand\CommandeController::class, 'signaler'])->name('commandes.signaler');

    Route::get('/scanner', [Marchand\ScannerController::class, 'index'])->name('scanner');
    Route::post('/scanner', [Marchand\ScannerController::class, 'store'])->name('scanner.chercher');

    Route::post('/marchandises/rapide', [Marchand\MarchandiseController::class, 'rapide'])->name('marchandises.rapide');
    Route::post('/marchandises/{marchandise}/basculer', [Marchand\MarchandiseController::class, 'basculer'])->name('marchandises.basculer');
    Route::resource('marchandises', Marchand\MarchandiseController::class)->except('show')
        ->parameters(['marchandises' => 'marchandise']);

    Route::get('/ventes', [Marchand\VenteController::class, 'index'])->name('ventes.index');
    Route::get('/ventes/export', [Marchand\VenteController::class, 'export'])->name('ventes.export');
    Route::post('/ventes', [Marchand\VenteController::class, 'store'])->name('ventes.store');
    Route::delete('/ventes/{vente}', [Marchand\VenteController::class, 'destroy'])->name('ventes.destroy');

    Route::get('/statistiques', [Marchand\StatistiqueController::class, 'index'])->name('statistiques');
    Route::get('/argent', [Marchand\ArgentController::class, 'index'])->name('argent');
    Route::put('/argent/numero', [Marchand\ArgentController::class, 'numero'])->name('argent.numero');

    Route::get('/annonces', [Marchand\AnnonceController::class, 'index'])->name('annonces');
    Route::post('/annonces/{annonce}/lue', [Marchand\AnnonceController::class, 'lue'])->name('annonces.lue');

    Route::get('/fiche', [Marchand\FicheController::class, 'edit'])->name('fiche');
    Route::get('/carte', [CarteMarchandController::class, 'mienne'])->name('carte');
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
    Route::get('/marchands/{marchand}/carte', [CarteMarchandController::class, 'show'])->name('carte');
    Route::get('/marchands/{marchand}/marchandises', [AgentMarchandiseController::class, 'index'])->name('marchandises.index');
    Route::post('/marchands/{marchand}/marchandises', [AgentMarchandiseController::class, 'store'])->name('marchandises.store');
    Route::delete('/marchands/{marchand}/marchandises/{marchandise}', [AgentMarchandiseController::class, 'destroy'])->name('marchandises.destroy');
});

/*
| Livreurs : livraisons à domicile (lot 3)
*/
Route::middleware(['auth', 'role:livreur'])->prefix('livreur')->name('livreur.')->group(function () {
    Route::get('/', [Livreur\LivraisonController::class, 'index'])->name('index');
    Route::get('/livraisons/{livraison}', [Livreur\LivraisonController::class, 'show'])->name('show');
    Route::post('/livraisons/{livraison}/prendre', [Livreur\LivraisonController::class, 'prendre'])->name('prendre');
    Route::post('/livraisons/{livraison}/rendre', [Livreur\LivraisonController::class, 'liberer'])->name('liberer');
    Route::post('/livraisons/{livraison}/livrer', [Livreur\LivraisonController::class, 'livrer'])->middleware('throttle:10,1')->name('livrer');
    Route::post('/livraisons/{livraison}/note', [Livreur\LivraisonController::class, 'note'])->name('note');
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

    // Lot 2 : assistant budget, synonymes, signalements et SMS.
    Route::get('/plats', [Direction\PlatController::class, 'index'])->name('plats.index');
    Route::get('/plats/nouveau', [Direction\PlatController::class, 'create'])->name('plats.create');
    Route::post('/plats', [Direction\PlatController::class, 'store'])->name('plats.store');
    Route::get('/plats/{plat}', [Direction\PlatController::class, 'edit'])->name('plats.edit');
    Route::put('/plats/{plat}', [Direction\PlatController::class, 'update'])->name('plats.update');
    Route::post('/plats/{plat}/basculer', [Direction\PlatController::class, 'basculer'])->name('plats.basculer');
    Route::delete('/plats/{plat}', [Direction\PlatController::class, 'destroy'])->name('plats.destroy');

    Route::get('/synonymes', [Direction\SynonymeController::class, 'index'])->name('synonymes.index');
    Route::post('/synonymes', [Direction\SynonymeController::class, 'store'])->name('synonymes.store');
    Route::put('/synonymes/{synonyme}', [Direction\SynonymeController::class, 'update'])->name('synonymes.update');
    Route::post('/synonymes/{synonyme}/basculer', [Direction\SynonymeController::class, 'basculer'])->name('synonymes.basculer');
    Route::delete('/synonymes/{synonyme}', [Direction\SynonymeController::class, 'destroy'])->name('synonymes.destroy');

    Route::get('/signalements', [Direction\SignalementController::class, 'index'])->name('signalements.index');
    Route::post('/signalements/{signalement}/bloquer', [Direction\SignalementController::class, 'bloquer'])->name('signalements.bloquer');
    Route::post('/signalements/{signalement}/classer', [Direction\SignalementController::class, 'classer'])->name('signalements.classer');
    Route::post('/numeros-bloques', [Direction\SignalementController::class, 'bloquerDirect'])->name('numeros.bloquer');
    Route::delete('/numeros-bloques/{numero}', [Direction\SignalementController::class, 'debloquer'])->name('numeros.debloquer');

    Route::get('/sms', [Direction\SmsController::class, 'index'])->name('sms.index');
    Route::post('/sms/test', [Direction\SmsController::class, 'test'])->middleware('throttle:10,1')->name('sms.test');

    // Lot 3 : annonces aux marchands (DIR-13) et suivi des prix de première nécessité (DIR-12).
    Route::get('/annonces', [Direction\AnnonceController::class, 'index'])->name('annonces.index');
    Route::get('/annonces/nouvelle', [Direction\AnnonceController::class, 'create'])->name('annonces.create');
    Route::post('/annonces', [Direction\AnnonceController::class, 'store'])->name('annonces.store');
    Route::get('/annonces/{annonce}', [Direction\AnnonceController::class, 'edit'])->name('annonces.edit');
    Route::put('/annonces/{annonce}', [Direction\AnnonceController::class, 'update'])->name('annonces.update');
    Route::delete('/annonces/{annonce}', [Direction\AnnonceController::class, 'destroy'])->name('annonces.destroy');

    Route::get('/prix', [Direction\PrixController::class, 'index'])->name('prix.index');
    Route::get('/prix/export', [Direction\PrixController::class, 'export'])->name('prix.export');
    Route::post('/prix', [Direction\PrixController::class, 'store'])->name('prix.store');
    Route::put('/prix/{produit}', [Direction\PrixController::class, 'update'])->name('prix.update');
    Route::post('/prix/{produit}/basculer', [Direction\PrixController::class, 'basculer'])->name('prix.basculer');

    // Lot 3 : paiements Mixx by Yas et Flooz, reversements aux marchands, remboursements aux clients.
    Route::get('/paiements', [Direction\PaiementController::class, 'index'])->name('paiements.index');
    Route::get('/paiements/export', [Direction\PaiementController::class, 'export'])->name('paiements.export');
    Route::get('/reversements', [Direction\ReversementController::class, 'index'])->name('reversements.index');
    Route::get('/reversements/export', [Direction\ReversementController::class, 'export'])->name('reversements.export');
    Route::post('/reversements', [Direction\ReversementController::class, 'store'])->name('reversements.store');
    Route::get('/remboursements', [Direction\RemboursementController::class, 'index'])->name('remboursements.index');
    Route::post('/remboursements/{remboursement}', [Direction\RemboursementController::class, 'effectuer'])->name('remboursements.effectuer');

    // Lot 3 : livraisons à domicile.
    Route::get('/livraisons', [Direction\LivraisonController::class, 'index'])->name('livraisons.index');
    Route::post('/livraisons/{livraison}/attribuer', [Direction\LivraisonController::class, 'attribuer'])->name('livraisons.attribuer');
    Route::post('/livraisons/{livraison}/annuler', [Direction\LivraisonController::class, 'annuler'])->name('livraisons.annuler');

    // Lot 3 : langues locales, traductions saisies ou importées par la direction.
    Route::get('/langues', [Direction\LangueController::class, 'index'])->name('langues.index');
    Route::post('/langues', [Direction\LangueController::class, 'store'])->name('langues.store');
    Route::put('/langues/{langue}', [Direction\LangueController::class, 'update'])->name('langues.update');
    Route::delete('/langues/{langue}', [Direction\LangueController::class, 'destroy'])->name('langues.destroy');
    Route::get('/langues/{langue}/textes', [Direction\LangueController::class, 'textes'])->name('langues.textes');
    Route::post('/langues/{langue}/textes', [Direction\LangueController::class, 'enregistrer'])->name('langues.enregistrer');
    Route::get('/langues/{langue}/export', [Direction\LangueController::class, 'export'])->name('langues.export');
    Route::post('/langues/{langue}/import', [Direction\LangueController::class, 'import'])->name('langues.import');
    Route::post('/langues/{langue}/apercu', [Direction\LangueController::class, 'apercu'])->name('langues.apercu');
});
