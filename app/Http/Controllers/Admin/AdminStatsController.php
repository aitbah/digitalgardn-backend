<?php

namespace App\Http\Controllers\Admin;

use App\Constants\TableStates\UserStatusState;
use App\Constants\TableStates\ServiceStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Service;
use App\Models\User;

/**
 * Statistiques globales de la plateforme (espace admin)
 */
class AdminStatsController extends Controller
{
    /**
     * Statistiques globales de la plateforme
     */
    public function stats()
    {
        $stats = [
            'utilisateurs' => [
                'total' => User::count(),
                'clients' => User::where('role', 'client')->count(),
                'freelances' => User::where('role', 'freelance')->count(),
                'bannis' => User::where('status', UserStatusState::BANNI)->count(),
            ],
            'services' => [
                'total' => Service::count(),
                'publies' => Service::where('statut', ServiceStatusState::PUBLIE)->count(),
                'en_attente' => Service::where('statut', ServiceStatusState::EN_ATTENTE_APPROBATION)->count(),
            ],
            'commandes' => [
                'total' => Commande::count(),
                'en_cours' => Commande::where('statut', 'en_cours')->count(),
                'terminees' => Commande::where('statut', 'terminee')->count(),
            ],
        ];
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['stats' => $stats]);
    }
}
