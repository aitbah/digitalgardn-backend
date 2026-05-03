<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Competence;

/**
 * Gerer les competences publiques
 */
class CompetenceController extends Controller
{
    /**
     * Liste toutes les competences avec leurs enfants
     */
    public function index()
    {
        // Recupere les competences parents avec leurs enfants actifs
        $competences = Competence::whereNull('parent_id')
            ->where('est_active', true)
            ->with([
                'enfants' => function ($q) {
                    $q->where('est_active', true)->orderBy('ordre');
                },
            ])
            ->orderBy('ordre')
            ->get();
        // Retourne la structure complete en JSON
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['competences' => $competences]);
    }
    /**
     * Affiche une competence specifique avec ses enfants
     */
    public function show(Competence $competence)
    {
        // Si la competence n'est pas active, retourne 404
        if (!$competence->est_active) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Charge les enfants actifs uniquement si c'est un parent
        if (is_null($competence->parent_id)) {
            $competence->load([
                'enfants' => function ($q) {
                    $q->where('est_active', true)->orderBy('ordre');
                },
            ]);
        }
        // Retourne la competence en JSON
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['competence' => $competence]);
    }
    /**
     * Liste tous les services d'une competence
     */
    public function servicesParCompetence(Competence $competence)
    {
        // Si la competence n'est pas active, retourne 404
        if (!$competence->est_active) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Recupere tous les services
        $services = $competence->servicesAvecDetails(['est_active' => true], ['statut' => ServiceStatusState::PUBLIE], ['status' => UserStatusState::ACTIF]);
        // Retourne les services au format JSON avec le code HTTP 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['services' => ServiceResource::collection($services)]);
    }
}
