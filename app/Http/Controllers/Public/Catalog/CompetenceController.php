<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Competence;
use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Gerer les competences publiques
 */
class CompetenceController extends Controller
{
    /**
     * Liste toutes les competences avec leurs enfants
     */
    public function index(Request $request)
    {
        // Requete de base : competences parents actives avec leurs enfants
        $query = Competence::whereNull('parent_id')
            ->where('est_active', true)
            ->when($request->search, function ($q, $v) {
                $q->where(function ($inner) use ($v) {
                    $inner->where('nom', 'like', "%{$v}%")
                        ->orWhereHas('enfants', fn($q) => $q->where('nom', 'like', "%{$v}%")->where('est_active', true));
                });
            })
            ->with([
                'enfants' => function ($q) use ($request) {
                    $q->where('est_active', true)->orderBy('ordre');
                    if ($request->search) {
                        $q->where('nom', 'like', "%{$request->search}%");
                    }
                },
            ])
            ->orderBy('ordre');
        // Si limit est present, retourner un nombre limite sans pagination
        if ($request->limit) {
            $competences = $query->limit((int) $request->limit)->get();
            return ApiResponse::send(ApiCodes::SUCCESS, 200, [
                'competences' => $competences,
            ]);
        }
        // Sinon paginer normalement
        $paginator = $query->paginate(15);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'competences' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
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
    public function servicesParCompetence(Request $request, Competence $competence)
    {
        // Si la competence n'est pas active, retourne 404
        if (!$competence->est_active) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Recupere les IDs : enfant direct ou tous les enfants actifs du parent
        $competenceIds = $competence->parent_id
            ? [$competence->id]
            : $competence->enfants()->where('est_active', true)->pluck('id')->toArray();
        // Requete paginee des services publies
        $paginator = Service::with(['user', 'fichierPrincipale', 'categories', 'competences'])
            ->where('statut', ServiceStatusState::PUBLIE)
            ->whereHas('user', fn($q) => $q->where('status', UserStatusState::ACTIF))
            ->whereHas('competences', fn($q) => $q->whereIn('competences.id', $competenceIds))
            ->paginate(15);
        // Retourne les services au format JSON avec le code HTTP 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'services' => ServiceResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
}
