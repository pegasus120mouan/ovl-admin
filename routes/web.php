<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BilanController;
use App\Http\Controllers\BoutiqueController;
use App\Http\Controllers\CarteController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\CommercialController;
use App\Http\Controllers\CommuneController;
use App\Http\Controllers\ContratController;
use App\Http\Controllers\CoutLivraisonController;
use App\Http\Controllers\DettesInternesController;
use App\Http\Controllers\EnginController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\GestionnaireController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\LeasingDroitController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaieController;
use App\Http\Controllers\PointsClientController;
use App\Http\Controllers\PointsLivreurController;
use App\Http\Controllers\PrixController;
use App\Http\Controllers\SoldeSmsController;
use App\Http\Controllers\TypeEnginController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\ZoneController;
use Illuminate\Support\Facades\Route;

// Routes d'authentification
Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Dashboard (protégé)
Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
Route::get('/manager', [AuthController::class, 'manager'])->name('manager');

// Commandes
Route::resource('commandes', CommandeController::class);
Route::get('commandes-livrees', [CommandeController::class, 'livrees'])->name('commandes.livrees');
Route::get('commandes-non-livrees', [CommandeController::class, 'nonLivrees'])->name('commandes.non-livrees');
Route::get('commandes-non-livrees-print', [CommandeController::class, 'printNonLivrees'])->name('commandes.non-livrees.print');
Route::get('commandes-attribution', [CommandeController::class, 'attribution'])->name('commandes.attribution');
Route::post('commandes-attribution-masse', [CommandeController::class, 'attribuerMasse'])->name('commandes.attribuer-masse');
Route::post('commandes-changer-statut-masse', [CommandeController::class, 'changerStatutMasse'])->name('commandes.changer-statut-masse');
Route::delete('commandes-supprimer-masse', [CommandeController::class, 'supprimerMasse'])->name('commandes.supprimer-masse');
Route::get('commandes-print', [CommandeController::class, 'print'])->name('commandes.print');
Route::patch('commandes/{commande}/marquer-livre', [CommandeController::class, 'marquerLivre'])->name('commandes.marquer-livre');
Route::patch('commandes/{commande}/marquer-retour', [CommandeController::class, 'marquerRetour'])->name('commandes.marquer-retour');
Route::get('commandes-points-valides', [CommandeController::class, 'pointsValides'])->name('commandes.points-valides');
Route::post('commandes-effectuer-paiement', [CommandeController::class, 'effectuerPaiement'])->name('commandes.effectuer-paiement');
Route::delete('commandes-supprimer-point-valide', [CommandeController::class, 'supprimerPointValide'])->name('commandes.supprimer-point-valide');

// Réclamations
Route::get('reclamations', [CommandeController::class, 'reclamations'])->name('reclamations.index');
Route::patch('reclamations/{reclamation}/traiter', [CommandeController::class, 'traiterReclamation'])->name('reclamations.traiter');
Route::delete('reclamations/{reclamation}/supprimer', [CommandeController::class, 'supprimerReclamation'])->name('reclamations.supprimer');

// Bilans
Route::get('bilans', [BilanController::class, 'index'])->name('bilans.index');
Route::get('bilans/hier', [BilanController::class, 'hier'])->name('bilans.hier');
Route::get('bilans/{client}/colis', [BilanController::class, 'getClientPackages'])->name('bilans.client-packages');
Route::post('bilans/{client}/envoyer-sms', [BilanController::class, 'sendClientReportSms'])->name('bilans.send-client-sms');

// Points Livreurs
Route::get('points-livreurs', [PointsLivreurController::class, 'index'])->name('points-livreurs.index');
Route::get('points-livreurs/montant-livreurs', [PointsLivreurController::class, 'montantLivreurs'])->name('points-livreurs.montant-livreurs');
Route::get('points-livreurs/gain-journalier', [PointsLivreurController::class, 'gainJournalier'])->name('points-livreurs.gain-journalier');
Route::post('points-livreurs/gain-journalier/transferer', [PointsLivreurController::class, 'transfererGainJournalier'])->name('points-livreurs.gain-journalier.transferer');
Route::post('points-livreurs/gain-journalier/transferer-masse', [PointsLivreurController::class, 'transfererGainJournalierMasse'])->name('points-livreurs.gain-journalier.transferer-masse');
Route::get('points-livreurs/gain-journalier/{date}', [PointsLivreurController::class, 'gainJournalierDetail'])->name('points-livreurs.gain-journalier.detail')->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
Route::get('points-livreurs/{livreur}/situation-financiere', [PointsLivreurController::class, 'situationFinanciere'])->name('points-livreurs.situation-financiere');
Route::post('points-livreurs/{livreur}/situation-financiere/paiement', [PointsLivreurController::class, 'effectuerPaiementSituation'])->name('points-livreurs.situation-financiere.paiement');
Route::post('points-livreurs/{livreur}/situation-financiere/paiement-masse', [PointsLivreurController::class, 'effectuerPaiementSituationMasse'])->name('points-livreurs.situation-financiere.paiement-masse');
Route::post('points-livreurs/{livreur}/situation-financiere/annuler-paiement', [PointsLivreurController::class, 'annulerPaiementSituation'])->name('points-livreurs.situation-financiere.annuler-paiement');
Route::post('points-livreurs/{livreur}/paiements-declares/{paiement}/valider', [PointsLivreurController::class, 'validerPaiementDeclare'])->name('points-livreurs.paiements-declares.valider');
Route::post('points-livreurs/{livreur}/paiements-declares/{paiement}/rejeter', [PointsLivreurController::class, 'rejeterPaiementDeclare'])->name('points-livreurs.paiements-declares.rejeter');
Route::post('points-livreurs/{livreur}/dettes', [PointsLivreurController::class, 'storeDetteLivreur'])->name('points-livreurs.dettes.store');
Route::get('points-livreurs/liste-montants', [PointsLivreurController::class, 'listeMontants'])->name('points-livreurs.liste-montants');
Route::get('points-livreurs/print-depot', [PointsLivreurController::class, 'printDepot'])->name('points-livreurs.print-depot');
Route::post('points-livreurs', [PointsLivreurController::class, 'store'])->name('points-livreurs.store');
Route::put('points-livreurs/{pointsLivreur}', [PointsLivreurController::class, 'update'])->name('points-livreurs.update');
Route::delete('points-livreurs/{pointsLivreur}', [PointsLivreurController::class, 'destroy'])->name('points-livreurs.destroy');
Route::post('points-livreurs/sync-recettes', [PointsLivreurController::class, 'syncRecettes'])->name('points-livreurs.sync-recettes');

// Points Clients
Route::get('points-clients', [PointsClientController::class, 'index'])->name('points-clients.index');
Route::get('points-clients/montant-clients', [PointsClientController::class, 'montantClients'])->name('points-clients.montant-clients');
Route::get('points-clients/print', [PointsClientController::class, 'print'])->name('points-clients.print');
Route::get('points-clients/{boutique}/situation-financiere', [PointsClientController::class, 'situationFinanciere'])->name('points-clients.situation-financiere');
Route::post('points-clients/{boutique}/situation-financiere/paiement', [PointsClientController::class, 'effectuerPaiementSituation'])->name('points-clients.situation-financiere.paiement');
Route::post('points-clients/{boutique}/situation-financiere/paiement-masse', [PointsClientController::class, 'effectuerPaiementSituationMasse'])->name('points-clients.situation-financiere.paiement-masse');
Route::post('points-clients/{boutique}/situation-financiere/annuler-paiement', [PointsClientController::class, 'annulerPaiementSituation'])->name('points-clients.situation-financiere.annuler-paiement');

// Engins
Route::get('engins', [EnginController::class, 'indexWeb'])->name('engins.index');
Route::get('engins/{engin}', [EnginController::class, 'showWeb'])->whereNumber('engin')->name('engins.show');
Route::post('engins', [EnginController::class, 'storeWeb'])->name('engins.store');
Route::put('engins/{engin}', [EnginController::class, 'updateWeb'])->whereNumber('engin')->name('engins.update');
Route::put('engins/{engin}/images', [EnginController::class, 'updateImagesWeb'])->whereNumber('engin')->name('engins.images.update');
Route::delete('engins/{engin}', [EnginController::class, 'destroyWeb'])->whereNumber('engin')->name('engins.destroy');
Route::get('engins/contrats', [ContratController::class, 'indexWeb'])->name('engins.contrats_engins');
Route::post('engins/contrats', [ContratController::class, 'storeWeb'])->name('engins.contrats_engins.store');
Route::get('engins/type-engins', [TypeEnginController::class, 'indexWeb'])->name('engins.type_engins');
Route::post('engins/type-engins', [TypeEnginController::class, 'storeWeb'])->name('engins.type_engins.store');
Route::put('engins/type-engins/{typeEngin}', [TypeEnginController::class, 'updateWeb'])->name('engins.type_engins.update');
Route::delete('engins/type-engins/{typeEngin}', [TypeEnginController::class, 'destroyWeb'])->name('engins.type_engins.destroy');

Route::get('cartes', [CarteController::class, 'index'])->name('cartes.index');
Route::post('cartes/import', [CarteController::class, 'import'])->name('cartes.import');
Route::post('cartes/regions', [CarteController::class, 'storeRegion'])->name('cartes.regions.store');
Route::post('cartes/points', [CarteController::class, 'storePoint'])->name('cartes.points.store');
Route::delete('cartes/points/{point}', [CarteController::class, 'destroyPoint'])->name('cartes.points.destroy');

Route::get('cout-livraisons', [CoutLivraisonController::class, 'indexWeb'])->name('cout-livraisons.index');
Route::post('cout-livraisons', [CoutLivraisonController::class, 'storeWeb'])->name('cout-livraisons.store');
Route::put('cout-livraisons/{coutLivraison}', [CoutLivraisonController::class, 'updateWeb'])->name('cout-livraisons.update');
Route::delete('cout-livraisons/{coutLivraison}', [CoutLivraisonController::class, 'destroyWeb'])->name('cout-livraisons.destroy');

// Communes
Route::get('communes', [CommuneController::class, 'indexWeb'])->name('communes.index');
Route::post('communes', [CommuneController::class, 'storeWeb'])->name('communes.store');
Route::put('communes/{commune}', [CommuneController::class, 'updateWeb'])->name('communes.update');
Route::delete('communes/{commune}', [CommuneController::class, 'destroyWeb'])->name('communes.destroy');

// Prix par commune
Route::get('communes/{commune}/prix', [PrixController::class, 'indexWeb'])->name('communes.prix.index');
Route::get('communes/{commune}/prix/print', [PrixController::class, 'printWeb'])->name('communes.prix.print');
Route::post('communes/{commune}/prix', [PrixController::class, 'storeWeb'])->name('communes.prix.store');
Route::put('communes/{commune}/prix/{prix}', [PrixController::class, 'updateWeb'])->name('communes.prix.update');
Route::delete('communes/{commune}/prix/{prix}', [PrixController::class, 'destroyWeb'])->name('communes.prix.destroy');

// Zones
Route::get('communes/zones', [ZoneController::class, 'indexWeb'])->name('communes.zones');
Route::post('communes/zones', [ZoneController::class, 'storeWeb'])->name('communes.zones.store');
Route::put('communes/zones/{zone}', [ZoneController::class, 'updateWeb'])->name('communes.zones.update');
Route::delete('communes/zones/{zone}', [ZoneController::class, 'destroyWeb'])->name('communes.zones.destroy');

Route::get('communes/zones/{zone}/prix', [ZoneController::class, 'prixIndexWeb'])->name('communes.zones.prix.index');
Route::post('communes/zones/{zone}/prix/attach', [ZoneController::class, 'attachCommuneWeb'])->name('communes.zones.prix.attach');
Route::delete('communes/zones/{zone}/prix/detach/{commune}', [ZoneController::class, 'detachCommuneWeb'])->name('communes.zones.prix.detach');
Route::post('communes/zones/{zone}/prix', [ZoneController::class, 'prixStoreWeb'])->name('communes.zones.prix.store');
Route::put('communes/zones/{zone}/prix/{prix}', [ZoneController::class, 'prixUpdateWeb'])->name('communes.zones.prix.update');
Route::delete('communes/zones/{zone}/prix/{prix}', [ZoneController::class, 'prixDestroyWeb'])->name('communes.zones.prix.destroy');

// Clients
Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
Route::get('clients/statistiques', [ClientController::class, 'statistiques'])->name('clients.statistiques');
Route::get('clients/statistiques-print', [ClientController::class, 'printStatistiques'])->name('clients.statistiques.print');
Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update');
Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show');

Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
Route::post('clients/{client}/renvoyer-sms', [ClientController::class, 'resendSms'])->name('clients.resend-sms');

Route::post('clients/verify-pin', [UtilisateurController::class, 'verifyPin'])->name('clients.verify-pin');
Route::post('clients/resend-pin', [UtilisateurController::class, 'resendPin'])->name('clients.resend-pin');

Route::get('boutiques', [BoutiqueController::class, 'index'])->name('boutiques.index');
Route::post('boutiques', [BoutiqueController::class, 'store'])->name('boutiques.store');
Route::get('boutiques/{boutique}', [BoutiqueController::class, 'show'])->name('boutiques.show');
Route::put('boutiques/{boutique}', [BoutiqueController::class, 'update'])->name('boutiques.update');
Route::delete('boutiques/{boutique}', [BoutiqueController::class, 'destroy'])->name('boutiques.destroy');
Route::patch('boutiques/{boutique}/toggle-statut', [BoutiqueController::class, 'toggleStatut'])->name('boutiques.toggle-statut');

Route::get('users/administrateurs', [UtilisateurController::class, 'administrateurs'])->name('users.administrateurs');
Route::get('users/livreurs', [UtilisateurController::class, 'livreurs'])->name('users.livreurs');
Route::get('users/commerciaux', [UtilisateurController::class, 'commerciaux'])->name('users.commerciaux');
Route::get('montant-commerciaux', [CommercialController::class, 'montant'])->name('montant-commerciaux.index');
Route::put('montant-commerciaux/taux', [CommercialController::class, 'updateCommission'])->name('montant-commerciaux.taux');
Route::put('montant-commerciaux/objectif', [CommercialController::class, 'updateObjectif'])->name('montant-commerciaux.objectif');
Route::get('montant-commerciaux/{commercial}', [CommercialController::class, 'situation'])->name('montant-commerciaux.show');
Route::post('montant-commerciaux/{commercial}/bordereaux', [CommercialController::class, 'genererBordereau'])->name('montant-commerciaux.bordereaux.store');
Route::post('montant-commerciaux/{commercial}/bordereaux/{bordereau}/paiement', [CommercialController::class, 'payerBordereau'])->name('montant-commerciaux.bordereaux.paiement');
Route::get('montant-commerciaux/{commercial}/bordereaux/{bordereau}/print', [CommercialController::class, 'imprimerBordereau'])->name('montant-commerciaux.bordereaux.print');
Route::delete('montant-commerciaux/{commercial}/paiements/{paiement}', [CommercialController::class, 'annulerPaiementBordereau'])->name('montant-commerciaux.paiements.destroy');

Route::post('users/administrateurs', [UtilisateurController::class, 'storeAdministrateurWeb'])->name('users.administrateurs.store');
Route::post('users/livreurs', [UtilisateurController::class, 'storeLivreurWeb'])->name('users.livreurs.store');
Route::post('users/commerciaux', [UtilisateurController::class, 'storeCommercialWeb'])->name('users.commerciaux.store');

Route::get('users/administrateurs/{admin}', [UtilisateurController::class, 'showAdministrateurWeb'])->name('users.administrateurs.show');

Route::get('users/livreurs/{livreur}', [UtilisateurController::class, 'showLivreurWeb'])->name('users.livreurs.show');
Route::get('users/commerciaux/{commercial}', [CommercialController::class, 'show'])->name('users.commerciaux.show');
Route::post('users/commerciaux/{commercial}/commissions/paiement', [CommercialController::class, 'payerCommission'])->name('users.commerciaux.commissions.payer');
Route::delete('users/commerciaux/{commercial}/commissions/paiement', [CommercialController::class, 'annulerPaiement'])->name('users.commerciaux.commissions.annuler');

Route::get('users/livreurs/{livreur}/commandes', [UtilisateurController::class, 'commandesLivreurWeb'])->name('users.livreurs.commandes');

Route::put('users/administrateurs/{admin}', [UtilisateurController::class, 'updateAdministrateurWeb'])->name('users.administrateurs.update');
Route::put('users/livreurs/{livreur}', [UtilisateurController::class, 'updateLivreurWeb'])->name('users.livreurs.update');
Route::put('users/commerciaux/{commercial}', [UtilisateurController::class, 'updateCommercialWeb'])->name('users.commerciaux.update');
Route::delete('users/administrateurs/{admin}', [UtilisateurController::class, 'destroyAdministrateurWeb'])->name('users.administrateurs.destroy');
Route::delete('users/livreurs/{livreur}', [UtilisateurController::class, 'destroyLivreurWeb'])->name('users.livreurs.destroy');
Route::delete('users/commerciaux/{commercial}', [UtilisateurController::class, 'destroyCommercialWeb'])->name('users.commerciaux.destroy');

Route::patch('users/administrateurs/{admin}/toggle-statut', [UtilisateurController::class, 'toggleAdministrateurStatutWeb'])->name('users.administrateurs.toggle-statut');
Route::patch('users/livreurs/{livreur}/toggle-statut', [UtilisateurController::class, 'toggleLivreurStatutWeb'])->name('users.livreurs.toggle-statut');
Route::patch('users/commerciaux/{commercial}/toggle-statut', [UtilisateurController::class, 'toggleCommercialStatutWeb'])->name('users.commerciaux.toggle-statut');

Route::get('users/managers', [UtilisateurController::class, 'managers'])->name('users.managers');
Route::post('users/managers', [UtilisateurController::class, 'storeManagerWeb'])->name('users.managers.store');
Route::get('users/managers/{manager}', [UtilisateurController::class, 'showManagerWeb'])->name('users.managers.show');
Route::put('users/managers/{manager}', [UtilisateurController::class, 'updateManagerWeb'])->name('users.managers.update');
Route::post('users/managers/{manager}/regenerate-pin', [UtilisateurController::class, 'regenerateManagerPinWeb'])->name('users.managers.regenerate-pin');
Route::delete('users/managers/{manager}', [UtilisateurController::class, 'destroyManagerWeb'])->name('users.managers.destroy');
Route::patch('users/managers/{manager}/toggle-statut', [UtilisateurController::class, 'toggleManagerStatutWeb'])->name('users.managers.toggle-statut');

Route::get('users/gestion-statuts', [UtilisateurController::class, 'gestionStatutsWeb'])->name('users.gestion-statuts');
Route::patch('users/{utilisateur}/toggle-statut', [UtilisateurController::class, 'toggleStatutWeb'])->name('users.toggle-statut');

Route::get('leasing/droits', [LeasingDroitController::class, 'index'])->name('leasing.droits.index');
Route::get('leasing/droits/{manager}', [LeasingDroitController::class, 'edit'])->name('leasing.droits.edit');
Route::put('leasing/droits/{manager}', [LeasingDroitController::class, 'update'])->name('leasing.droits.update');

// Factures
Route::get('factures', [FactureController::class, 'index'])->name('factures.index');
Route::get('factures/payees', [FactureController::class, 'payees'])->name('factures.payees');
Route::post('factures', [FactureController::class, 'store'])->name('factures.store');
Route::get('factures/{facture}', [FactureController::class, 'show'])->name('factures.show');
Route::patch('factures/{facture}/statut', [FactureController::class, 'updateStatut'])->name('factures.statut.update');
Route::get('factures/{facture}/print', [FactureController::class, 'print'])->name('factures.print');
Route::get('factures/{facture}/download', [FactureController::class, 'download'])->name('factures.download');
Route::post('factures/{facture}/lignes', [FactureController::class, 'storeLigne'])->name('factures.lignes.store');
Route::put('factures/{facture}/lignes/{ligne}', [FactureController::class, 'updateLigne'])->name('factures.lignes.update');
Route::delete('factures/{facture}/lignes/{ligne}', [FactureController::class, 'destroyLigne'])->name('factures.lignes.destroy');

// Notifications
Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('notifications', [NotificationController::class, 'store'])->name('notifications.store');
Route::delete('notifications/{notificationNumero}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

// Intégrations API (clients externes)
Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');
Route::post('integrations', [IntegrationController::class, 'store'])->name('integrations.store');
Route::put('integrations/{integration}', [IntegrationController::class, 'update'])->name('integrations.update');
Route::post('integrations/{integration}/regenerate-token', [IntegrationController::class, 'regenerateToken'])->name('integrations.regenerate');
Route::delete('integrations/{integration}', [IntegrationController::class, 'destroy'])->name('integrations.destroy');

// Solde SMS
Route::get('solde-sms', [SoldeSmsController::class, 'index'])->name('solde-sms.index');

// Dettes internes
Route::get('dettes-internes', [DettesInternesController::class, 'index'])->name('dettes-internes.index');
Route::post('dettes-internes', [DettesInternesController::class, 'store'])->name('dettes-internes.store');
Route::put('dettes-internes/{dette}', [DettesInternesController::class, 'update'])->name('dettes-internes.update');
Route::delete('dettes-internes/{dette}', [DettesInternesController::class, 'destroy'])->name('dettes-internes.destroy');
Route::post('dettes-internes/{dette}/versements', [DettesInternesController::class, 'storeVersement'])->name('dettes-internes.versements.store');

// Paie Livreurs
Route::get('paies', [PaieController::class, 'index'])->name('paies.periodes.index');
Route::post('paies', [PaieController::class, 'storePeriode'])->name('paies.periodes.store');
Route::get('paies/fiches/{fiche}', [PaieController::class, 'showFiche'])->name('paies.fiches.show');
Route::post('paies/fiches/{fiche}/ajustements', [PaieController::class, 'storeAjustement'])->name('paies.fiches.ajustements.store');
Route::patch('paies/fiches/{fiche}/valider', [PaieController::class, 'validerFiche'])->name('paies.fiches.valider');
Route::post('paies/fiches/{fiche}/payer', [PaieController::class, 'payerFiche'])->name('paies.fiches.payer');

Route::patch('paies/ajustements/{ajustement}/approuver', [PaieController::class, 'approuverAjustement'])->name('paies.ajustements.approuver');
Route::patch('paies/ajustements/{ajustement}/refuser', [PaieController::class, 'refuserAjustement'])->name('paies.ajustements.refuser');

Route::get('paies/{periode}', [PaieController::class, 'showPeriode'])->name('paies.periodes.show');
Route::post('paies/{periode}/generer-fiches', [PaieController::class, 'genererFiches'])->name('paies.periodes.generer-fiches');
Route::delete('paies/{periode}', [PaieController::class, 'destroyPeriode'])->name('paies.periodes.destroy');

// Gestionnaires de commandes
Route::get('gestionnaires', [GestionnaireController::class, 'index'])->name('gestionnaires.index');
Route::get('gestionnaires/create', [GestionnaireController::class, 'create'])->name('gestionnaires.create');
Route::post('gestionnaires', [GestionnaireController::class, 'store'])->name('gestionnaires.store');
Route::get('gestionnaires/{gestionnaire}', [GestionnaireController::class, 'show'])->name('gestionnaires.show');
Route::put('gestionnaires/{gestionnaire}', [GestionnaireController::class, 'update'])->name('gestionnaires.update');
Route::delete('gestionnaires/{gestionnaire}', [GestionnaireController::class, 'destroy'])->name('gestionnaires.destroy');
Route::patch('gestionnaires/{gestionnaire}/toggle-status', [GestionnaireController::class, 'toggleStatus'])->name('gestionnaires.toggle-status');
Route::post('gestionnaires/{gestionnaire}/regenerate-pin', [GestionnaireController::class, 'regeneratePin'])->name('gestionnaires.regenerate-pin');
