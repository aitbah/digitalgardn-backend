<?php

use App\Http\Controllers\Admin\AdminStatsController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminCommandeController;
use App\Http\Controllers\Admin\AdminCategorieController;
use App\Http\Controllers\Admin\AdminCompetenceController;
use Illuminate\Support\Facades\Route;

/**
 * Routes reservees a l'administrateur (/api/admin)
 * Protegees par : auth:sanctum + role:admin
 */
Route::prefix('admin')->middleware('role:admin')->group(function () {
    // Statistiques globales
    Route::get('/stats', [AdminStatsController::class, 'stats']);
    // Gestion des utilisateurs
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);
    // Gestion des services
    Route::get('/services', [AdminServiceController::class, 'index']);
    Route::patch('/services/{service}/status', [AdminServiceController::class, 'updateStatus']);
    // Gestion des commandes
    Route::get('/commandes', [AdminCommandeController::class, 'index']);
    // Gestion des categories
    Route::get('/categories', [AdminCategorieController::class, 'index']);
    Route::post('/categories', [AdminCategorieController::class, 'store']);
    Route::put('/categories/{categorie}', [AdminCategorieController::class, 'update']);
    Route::delete('/categories/{categorie}', [AdminCategorieController::class, 'destroy']);
    // Gestion des competences
    Route::get('/competences', [AdminCompetenceController::class, 'index']);
    Route::post('/competences', [AdminCompetenceController::class, 'store']);
    Route::put('/competences/{competence}', [AdminCompetenceController::class, 'update']);
    Route::delete('/competences/{competence}', [AdminCompetenceController::class, 'destroy']);
});
