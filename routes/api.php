<?php

# ------------
# API ROUTES
# ------------

use Illuminate\Support\Facades\Route;
use App\Constants\TableStates\UserRoleState;

// Inclusion des routes d'authentification
require __DIR__ . '/auth.php';
// Inclusion des routes publiques des catalogues
require __DIR__ . '/public/catalog/catalog.php';

/**
 * Routes protegees par :
 * - auth:sanctum : Authentification via cookies (verifie que l'utilisateur est connecte)
 * - status : Bloque les utilisateurs inactifs ou bannis
 * - activity : Mettre a jour la derniere activite de l'utilisateur
 */
Route::middleware(['auth:sanctum', 'activity'])->group(function () {
    /**
     * Routes reservees a l'administration (role:admin requis)
     */
    Route::middleware('role:' . UserRoleState::ADMIN)->group(function () {
        require __DIR__ . '/admin.php';
    });
    /**
     * Routes liees a l'utilisateur connecte (/me)
     */
    Route::prefix('me')->group(function () {
        // Inclusion des routes de gestion du compte utilisateur connecte
        require __DIR__ . '/account.php';
        // Routes reservees aux clients et freelances
        Route::middleware('role:' . UserRoleState::CLIENT . ',' . UserRoleState::FREELANCE)->group(function () {
            // Inclusion des routes de messagerie
            require __DIR__ . '/messages.php';
        });
        /**
         * Routes reservees aux freelances uniquement
         */
        Route::middleware('role:' . UserRoleState::FREELANCE)->group(function () {
            // Inclusion des routes du tableau de bord
            require __DIR__ . '/freelance/dashboard.php';
            // Inclusion des routes de gestion du profil
            require __DIR__ . '/freelance/profil.php';
            // Inclusion des routes de gestion des services
            require __DIR__ . '/freelance/catalog.php';
        });
    });
});
