<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\PortefeuilleResource;
use App\Models\Portefeuille;
use Illuminate\Http\Request;

/**
 * Gestion des portefeuilles (espace admin)
 */
class AdminPortefeuilleController extends Controller
{
    /**
     * Liste de tous les portefeuilles avec le proprietaire
     */
    public function index(Request $request)
    {
        // Recupere tous les portefeuilles avec leur utilisateur associe
        $paginator = Portefeuille::with('user')
            ->when($request->search, fn($q, $v) => $q->whereHas('user', fn($q) => $q->where('name', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%")->orWhere('username', 'like', "%{$v}%")))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        // Retourne les portefeuilles avec les informations de pagination
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'portefeuilles' => PortefeuilleResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
}
