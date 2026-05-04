<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Models\Avis;

/**
 * Gestion des avis (espace admin)
 */
class AdminAvisController extends Controller
{
    /**
     * Liste de tous les avis avec client, freelance et service
     */
    public function index()
    {
        // Recupere tous les avis avec les relations necessaires
        $avis = Avis::with(['client', 'freelance', 'service.fichierPrincipale'])
            ->orderBy('created_at', 'desc')
            ->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'avis' => AvisResource::collection($avis),
        ]);
    }
    /**
     * Supprime un avis
     */
    public function destroy(Avis $avis)
    {
        // Supprime l'avis de la base de donnees
        $avis->delete();
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
}
