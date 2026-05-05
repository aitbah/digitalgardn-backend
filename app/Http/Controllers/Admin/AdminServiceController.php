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
        $paginator = Service::with(['user', 'fichierPrincipale'])
            ->when($request->search, fn($q, $v) => $q->where('titre', 'like', "%{$v}%"))
            ->when($request->statut, fn($q, $v) => $q->where('statut', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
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
        $service->load(['user', 'fichiers', 'fichierPrincipale', 'categories', 'competences']);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Avis d'un service (quel que soit son statut)
     */
    public function avis(Service $service)
    {
        $avis = $service->avis()->with('client')->orderBy('created_at', 'desc')->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['avis' => AvisResource::collection($avis)]);
    }

    /**
     * Approuver ou rejeter un service en attente d'approbation
     */
    public function updateStatus(Request $request, Service $service)
    {
        $request->validate([
            'statut' => ['required', 'in:' . ServiceStatusState::PUBLIE . ',' . ServiceStatusState::REJETE],
        ]);
        $service->update(['statut' => $request->statut]);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
}
