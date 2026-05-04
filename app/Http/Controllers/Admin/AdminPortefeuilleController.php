<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\PortefeuilleResource;
use App\Models\Portefeuille;

/**
 * Gestion des portefeuilles (espace admin)
 */
class AdminPortefeuilleController extends Controller
{
    /**
     * Liste de tous les portefeuilles avec le proprietaire
     */
    public function index()
    {
        // Recupere tous les portefeuilles avec leur utilisateur associe
        $portefeuilles = Portefeuille::with('user')
            ->orderBy('created_at', 'desc')
            ->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'portefeuilles' => PortefeuilleResource::collection($portefeuilles),
        ]);
    }
}
