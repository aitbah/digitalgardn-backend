<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Categorie;

/**
 * Gerer les categories publiques
 */
class CategorieController extends Controller
{
    /**
     * Liste toutes les categories avec leurs sous-categories
     */
    public function index()
    {
        // Recupere les categories parents avec leurs enfants actifs
        $categories = Categorie::whereNull('parent_id')
            ->where('est_active', true)
            ->with([
                'enfants' => function ($q) {
                    $q->where('est_active', true)->orderBy('ordre');
                },
            ])
            ->orderBy('ordre')
            ->get();

        // Retourne la structure complete en JSON
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['categories' => $categories]);
    }
    /**
     * Affiche une categorie specifique avec ses enfants
     */
    public function show(Categorie $categorie)
    {
        // Si la categorie n'est pas active, retourne 404
        if (!$categorie->est_active) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Charge les enfants actifs uniquement si c'est un parent
        if (is_null($categorie->parent_id)) {
            $categorie->load([
                'enfants' => function ($q) {
                    $q->where('est_active', true)->orderBy('ordre');
                },
            ]);
        }
        // Retourne la categorie en JSON
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['categorie' => $categorie]);
    }
    /**
     * Liste tous les services d'une categorie
     */
    public function servicesParCategorie(Categorie $categorie)
    {
        // Si la categorie n'est pas active, retourne 404
        if (!$categorie->est_active) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Recupere tous les services
        $services = $categorie->servicesAvecDetails(['est_active' => true], ['statut' => ServiceStatusState::PUBLIE], ['status' => UserStatusState::ACTIF]);
        // Retourne les services au format JSON avec le code HTTP 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['services' => ServiceResource::collection($services)]);
    }
}
