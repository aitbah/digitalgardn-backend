<?php

#--------------------------------------------------
# Routes du catalogue specifiques aux freelances
#--------------------------------------------------

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Freelance\ServiceController;

/**
 * Gestion des services
 */
Route::controller(ServiceController::class)
    ->prefix('services')
    ->group(function () {
        // Liste tous les services
        Route::get('', 'index');
        // Creation d'un service
        Route::post('', 'store');
        // Affiche un service specifique
        Route::get('{service:slug}', 'show');
        // Mettre a jour les informations d'un service
        Route::patch('{service:slug}', 'update');
        // Changer le statut d'un service selon des transitions autorisees
        Route::patch('{service:slug}/status', 'updateStatus');
        // Supprimer un service existant
        Route::delete('{service:slug}', 'destroy');
        /**
         * Gestion des categories de services
         */
        Route::put('{service:slug}/categories', 'syncCategories');
        /**
         * Gestion des competences de services
         */
        Route::put('{service:slug}/competences', 'syncCompetences');
        /**
         * Gestion des fichiers de services
         */
        Route::put('{service:slug}/fichiers', 'syncFichiers');
    });
