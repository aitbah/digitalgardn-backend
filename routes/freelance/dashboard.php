<?php

#-------------------------------------------
# Routes du tableau de bord freelance
#-------------------------------------------

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Freelance\DashboardController;

/**
 * Toutes les routes du dashboard freelance
 */
Route::prefix('dashboard')
    ->controller(DashboardController::class)
    ->group(function () {
        // Retourne les statistiques globales du dashboard
        Route::get('stats', 'stats');
        // Retourne les commandes recentes du freelance
        Route::get('commandes-recentes', 'commandesRecentes');
        // Retourne les avis recents du freelance
        Route::get('avis-recentes', 'avisRecentes');
        // Retourne les revenus mensuels sur les 6 derniers mois
        Route::get('revenus-mensuels', 'revenuesMensuels');
    });
