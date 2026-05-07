<?php

use App\Http\Controllers\Admin\AdminStatsController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminCommandeController;
use App\Http\Controllers\Admin\AdminCategorieController;
use App\Http\Controllers\Admin\AdminCompetenceController;
use App\Http\Controllers\Admin\AdminLangueController;
use App\Http\Controllers\Admin\AdminPortefeuilleController;
use App\Http\Controllers\Admin\AdminTransactionController;
use App\Http\Controllers\Admin\AdminAvisController;
use Illuminate\Support\Facades\Route;

/**
 * Routes reservees a l'administrateur (/api/admin)
 * middleware auth:sanctum + role:admin appliques dans api.php
 */
Route::prefix('admin')->group(function () {
    // Statistiques globales
    Route::prefix('stats')->group(function () {
        Route::get('/', [AdminStatsController::class, 'stats']);
        Route::get('/activite', [AdminStatsController::class, 'activite']);
        Route::get('/tendances', [AdminStatsController::class, 'tendances']);
    });
    // Gestion des utilisateurs
    Route::prefix('users')->group(function () {
        Route::get('/', [AdminUserController::class, 'index']);
        Route::patch('/{user}/status', [AdminUserController::class, 'updateStatus']);
    });
    // Profils freelances
    Route::prefix('freelancers')->group(function () {
        Route::get('/{user:username}', [AdminUserController::class, 'showFreelancer']);
        Route::get('/{user:username}/avis', [AdminUserController::class, 'avisFreelancer']);
    });
    // Gestion des services
    Route::prefix('services')->group(function () {
        Route::get('/', [AdminServiceController::class, 'index']);
        Route::get('/{service:slug}', [AdminServiceController::class, 'show']);
        Route::get('/{service:slug}/avis', [AdminServiceController::class, 'avis']);
        Route::patch('/{service}/status', [AdminServiceController::class, 'updateStatus']);
    });
    // Gestion des commandes
    Route::get('/commandes', [AdminCommandeController::class, 'index']);
    // Gestion des categories
    Route::prefix('categories')->group(function () {
        Route::get('/', [AdminCategorieController::class, 'index']);
        Route::post('/', [AdminCategorieController::class, 'store']);
        Route::get('/{categorie:slug}', [AdminCategorieController::class, 'show']);
        Route::get('/{categorie:slug}/services', [AdminCategorieController::class, 'servicesParCategorie']);
        Route::post('/{categorie}', [AdminCategorieController::class, 'update']);
        Route::delete('/{categorie}', [AdminCategorieController::class, 'destroy']);
    });
    // Gestion des competences
    Route::prefix('competences')->group(function () {
        Route::get('/', [AdminCompetenceController::class, 'index']);
        Route::post('/', [AdminCompetenceController::class, 'store']);
        Route::get('/{competence:slug}', [AdminCompetenceController::class, 'show']);
        Route::get('/{competence:slug}/services', [AdminCompetenceController::class, 'servicesParCompetence']);
        Route::post('/{competence}', [AdminCompetenceController::class, 'update']);
        Route::delete('/{competence}', [AdminCompetenceController::class, 'destroy']);
    });
    // Gestion des langues
    Route::prefix('langues')->group(function () {
        Route::get('/', [AdminLangueController::class, 'index']);
        Route::post('/', [AdminLangueController::class, 'store']);
        Route::get('/{langue}', [AdminLangueController::class, 'show']);
        Route::post('/{langue}', [AdminLangueController::class, 'update']);
        Route::delete('/{langue}', [AdminLangueController::class, 'destroy']);
    });
    // Gestion des portefeuilles
    Route::get('/portefeuilles', [AdminPortefeuilleController::class, 'index']);
    // Gestion des transactions
    Route::get('/transactions', [AdminTransactionController::class, 'index']);
    // Gestion des avis
    Route::prefix('avis')->group(function () {
        Route::get('/', [AdminAvisController::class, 'index']);
        Route::delete('/{avis}', [AdminAvisController::class, 'destroy']);
    });
});
