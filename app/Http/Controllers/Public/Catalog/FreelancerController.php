<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\UserRoleState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Http\Resources\FreelancerResource;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Models\User;

/**
 * Gerer l'affichage public des freelances
 */
class FreelancerController extends Controller
{
    /**
     * Affiche un freelance specifique avec ses services publies
     */
    public function show(User $user)
    {
        // Limiter l'acces aux freelances actifs uniquement
        if ($user->role !== UserRoleState::FREELANCE || $user->status !== UserStatusState::ACTIF) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Charger les relations necessaires
        $user->load(['profil', 'competences' => fn($query) => $query->where('est_active', true)]);
        // Recuperer les services publies
        $services = Service::with(['user', 'fichierPrincipale', 'categories', 'competences'])
            ->where('user_id', $user->id)
            ->where('statut', ServiceStatusState::PUBLIE)
            ->latest('created_at')
            ->get();
        // Retourner les donnees du freelance et de ses services publies
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'freelancer' => new FreelancerResource($user),
            'services' => ServiceResource::collection($services),
        ]);
    }
    /**
     * Retourne les avis recus par un freelance
     */
    public function avis(User $user)
    {
        // Limiter l'acces aux freelances actifs uniquement
        if ($user->role !== UserRoleState::FREELANCE || $user->status !== UserStatusState::ACTIF) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Recuperer les avis avec le client associe, du plus recent au plus ancien
        $avis = $user->avis()->with('client')->latest('created_at')->get();
        // Retourner les avis avec les details du client
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'avis' => AvisResource::collection($avis),
        ]);
    }
}
