<?php

namespace App\Http\Controllers\Admin;

use App\Constants\TableStates\ServiceStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Gestion des services (espace admin)
 */
class AdminServiceController extends Controller
{
    /**
     * Liste de tous les services
     */
    public function index(Request $request)
    {
        // Recupere les services avec pagination et possibilite de filtrer par titre et statut
        $paginator = Service::with(['user', 'fichierPrincipale'])
            ->when($request->search, fn($q, $v) => $q->where('titre', 'like', "%{$v}%"))
            ->when($request->statut, fn($q, $v) => $q->where('statut', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        // Retourne les services avec les informations de pagination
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
    /**
     * Detail d'un service (quel que soit son statut)
     */
    public function show(Service $service)
    {
        // Charge les relations du service
        $service->load(['user', 'fichiers', 'fichierPrincipale', 'categories', 'competences']);
        // Retourne le service avec ses relations
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Avis d'un service (quel que soit son statut)
     */
    public function avis(Service $service)
    {
        // Recupere les avis du service avec pagination
        $paginator = $service->avis()->with('client')->orderBy('created_at', 'desc')->paginate(10);
        // Retourne les avis avec les informations de pagination
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'avis' => AvisResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    /**
     * Approuver ou rejeter un service en attente d'approbation
     */
    public function updateStatus(Request $request, Service $service)
    {
        // Valide les donnees de la requete
        $request->validate([
            'statut' => ['required', 'in:' . ServiceStatusState::PUBLIE . ',' . ServiceStatusState::REJETE],
        ]);
        // Met a jour le statut du service
        $service->update(['statut' => $request->statut]);
        // Retourne le service mis a jour
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
}
