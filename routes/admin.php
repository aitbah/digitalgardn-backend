<?php

use App\Http\Controllers\Admin\AdminController;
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
});
