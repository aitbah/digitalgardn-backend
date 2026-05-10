<?php

#------------------------------
# Routes de gestion du compte
#------------------------------

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\CommandeController;
use App\Http\Controllers\Account\AvisController;
use App\Http\Controllers\Account\PortefeuilleController;
use App\Constants\TableStates\UserRoleState;

/**
 * Routes de gestion du compte utilisateur connecte
 */
Route::controller(AccountController::class)
    ->group(function () {
        // Recupere les informations du compte utilisateur connecte
        Route::get('', 'show');
        // Active le compte utilisateur s'il est inactif (autorise sans middleware status)
        Route::patch('activate-account', 'activateAccount')->middleware('role:' . UserRoleState::CLIENT . ',' . UserRoleState::FREELANCE);
        // Deconnecte l'utilisateur, meme si son compte est inactif ou banni
        Route::post('logout', 'logout');
        // Actions personnelles autorisees pour admin, client et freelance actifs
        Route::middleware(['role:' . UserRoleState::ADMIN . ',' . UserRoleState::CLIENT . ',' . UserRoleState::FREELANCE, 'status'])->group(function () {
            // Modifie les informations du compte utilisateur connecte
            Route::patch('', 'updateInfo');
            // Televerser l'avatar de l'utilisateur
            Route::post('upload-avatar', 'uploadAvatar');
            // Change le mot de passe du compte utilisateur connecte
            Route::post('change-password', 'changePassword');
        });
        // Operations reservees aux comptes client/freelance actifs uniquement
        Route::middleware(['role:' . UserRoleState::CLIENT . ',' . UserRoleState::FREELANCE, 'status'])->group(function () {
            // Finalise l'onboarding de l'utilisateur
            Route::patch('complete-onboarding', 'completeOnboarding');
            // Change le role de l'utilisateur vers freelance s'il n'a pas fini l'onboarding
            Route::patch('switch-to-freelance', 'switchToFreelance');
            // Synchronise les competences de l'utilisateur connecte (freelance uniquement)
            Route::put('competences', 'syncCompetences')->middleware('role:' . UserRoleState::FREELANCE);
            // Synchronise les langues de l'utilisateur connecte (freelance uniquement)
            Route::put('langues', 'syncLangues')->middleware('role:' . UserRoleState::FREELANCE);
            // Desactive le compte utilisateur s'il est actif
            Route::patch('deactivate-account', 'deactivateAccount');
            // Supprime le compte utilisateur connecte
            Route::delete('', 'destroy');
        });
    });

/**
 * Routes liees au portefeuille de l'utilisateur connecte
 * Reservees aux clients/freelances actifs, interdites aux admins
 */
Route::prefix('portefeuille')
    ->controller(PortefeuilleController::class)
    ->middleware(['role:' . UserRoleState::CLIENT . ',' . UserRoleState::FREELANCE, 'status'])
    ->group(function () {
        // Recupere les informations du portefeuille
        Route::get('', 'show');
        // Recupere l'historique des transactions du portefeuille
        Route::get('transactions', 'transactions');
        // Recharge le portefeuille d'un montant donne (simulation)
        Route::post('recharge', 'recharge');
    });

/**
 * Routes liees aux avis recus par le freelance connecte
 */
Route::prefix('avis')
    ->middleware(['role:' . UserRoleState::FREELANCE, 'status'])
    ->controller(AvisController::class)
    ->group(function () {
        // Liste les avis recus par le freelance connecte
        Route::get('/', 'index');
        // Supprime un avis recu par le freelance connecte
        Route::delete('{avis}', 'destroy');
    });

/**
 * Routes liees aux commandes de l'utilisateur connecte
 * Reservees aux clients/freelances actifs, interdites aux admins
 */
Route::prefix('commandes')
    ->middleware(['role:' . UserRoleState::CLIENT . ',' . UserRoleState::FREELANCE, 'status'])
    ->group(function () {
        // Routes gerees par CommandeController
        Route::controller(CommandeController::class)
            ->group(function () {
            // Liste les commandes ou l'utilisateur est implique
            Route::get('', 'index');
            // Cree une nouvelle commande pour un service
            Route::post('', 'store');
            // Met a jour le statut d'une commande
            Route::patch('{commande}/status', 'updateStatus');
            // Affiche une commande precise
            Route::get('{commande}', 'show');
        });
        // Routes gerees par AvisController
        Route::controller(AvisController::class)
            ->group(function () {
            // Cree un avis pour une commande
            Route::post('{commande}/avis', 'store');
        });
    });
