<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Models\Avis;
use Illuminate\Http\Request;

/**
 * Gestion des avis (espace admin)
 */
class AdminAvisController extends Controller
{
    /**
     * Liste de tous les avis avec client, freelance et service
     */
    public function index(Request $request)
    {
        // Recupere tous les avis avec les relations necessaires
        $paginator = Avis::with(['client', 'freelance', 'service.fichierPrincipale'])
            ->when($request->search, fn($q, $v) => $q->where('commentaire', 'like', "%{$v}%"))
            ->when($request->note, fn($q, $v) => $q->where('note', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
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
     * Supprime un avis
     */
    public function destroy(Avis $avis)
    {
        // Supprime l'avis de la base de donnees
        $avis->delete();
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
}
