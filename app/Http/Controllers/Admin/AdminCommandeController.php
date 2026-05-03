<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\CommandeResource;
use App\Models\Commande;

/**
 * Gestion des commandes (espace admin)
 */
class AdminCommandeController extends Controller
{
    /**
     * Liste de toutes les commandes
     */
    public function index()
    {
        $commandes = Commande::with(['client', 'freelance', 'service.fichierPrincipale'])
            ->orderBy('created_at', 'desc')
            ->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'commandes' => CommandeResource::collection($commandes),
        ]);
    }
}
