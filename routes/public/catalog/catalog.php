<?php

#---------------------------------
# Routes du catalogue publiques
#---------------------------------

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Public\Catalog\CategorieController;
use App\Http\Controllers\Public\Catalog\CompetenceController;
use App\Http\Controllers\Public\Catalog\FreelancerController;
use App\Http\Controllers\Public\Catalog\LangueController;
use App\Http\Controllers\Public\Catalog\ServiceController;

/**
 * Routes publiques pour les categories
 */
Route::prefix('categories')
    ->controller(CategorieController::class)
    ->group(function () {
        // Liste toutes les categories avec leurs sous-categories
        Route::get('', 'index');
        // Affiche une categorie specifique avec ses enfants
        Route::get('{categorie:slug}', 'show');
        // Liste tous les services d'une categorie
        Route::get('{categorie:slug}/services', 'servicesParCategorie');
    });

/**
 *  Routes publiques pour les services
 */
Route::prefix('services')
    ->controller(ServiceController::class)
    ->group(function () {
        // Liste tous les services
        Route::get('', 'index');
        // Affiche les avis d'un service specifique
        Route::get('{service:slug}/avis', 'avis');
        // Affiche un service specifique
        Route::get('{service:slug}', 'show');
    });

/**
 * Routes publiques pour les competences
 */
Route::prefix('competences')
    ->controller(CompetenceController::class)
    ->group(function () {
        // Liste toutes les competences avec leurs enfants
        Route::get('', 'index');
        // Affiche une competence specifique avec ses enfants
        Route::get('{competence:slug}', 'show');
        // Liste tous les services d'une competence
        Route::get('{competence:slug}/services', 'servicesParCompetence');
    });

/**
 * Routes publiques pour les langues
 */
Route::prefix('langues')
    ->controller(LangueController::class)
    ->group(function () {
        // Liste toutes les langues
        Route::get('', 'index');
        // Affiche une langue specifique
        Route::get('{langue}', 'show');
    });

/**
 * Routes publiques pour les freelances
 */
Route::prefix('freelancers')
    ->controller(FreelancerController::class)
    ->group(function () {
        // Liste les meilleurs freelances actifs (classement public)
        Route::get('', 'index');
        // Affiche un freelance specifique avec ses services publies
        Route::get('{user:username}', 'show');
        // Retourne les avis recus par un freelance
        Route::get('{user:username}/avis', 'avis');
    });
