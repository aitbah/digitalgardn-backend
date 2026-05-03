<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminCategorieController;
use App\Http\Controllers\Admin\AdminCompetenceController;
use Illuminate\Support\Facades\Route;

/**
 * Routes reservees a l'administrateur (/api/admin)
 * Protegees par : auth:sanctum + role:admin
 */
Route::prefix('admin')->middleware('role:admin')->group(function () {
    // Statistiques globales
    Route::get('/stats', [AdminController::class, 'stats']);
    // Gestion des utilisateurs
    Route::get('/users', [AdminController::class, 'indexUsers']);
    Route::patch('/users/{user}/status', [AdminController::class, 'updateUserStatus']);
    // Gestion des services
    Route::get('/services', [AdminController::class, 'indexServices']);
    Route::patch('/services/{service}/status', [AdminController::class, 'updateServiceStatus']);
    // Gestion des commandes
    Route::get('/commandes', [AdminController::class, 'indexCommandes']);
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
