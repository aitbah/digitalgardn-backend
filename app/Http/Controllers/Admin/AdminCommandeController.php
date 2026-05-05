<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\CommandeResource;
use App\Models\Commande;
use Illuminate\Http\Request;

/**
 * Gestion des commandes (espace admin)
 */
class AdminCommandeController extends Controller
{
    /**
     * Liste de toutes les commandes
     */
    public function index(Request $request)
    {
        $paginator = Commande::with(['client', 'freelance', 'service.fichierPrincipale'])
            ->when($request->search, fn($q, $v) => $q->where(
                fn($q) =>
                $q->whereHas('client', fn($q) => $q->where('name', 'like', "%{$v}%")->orWhere('username', 'like', "%{$v}%"))
                    ->orWhereHas('service', fn($q) => $q->where('titre', 'like', "%{$v}%"))
            ))
            ->when($request->statut, fn($q, $v) => $q->where('statut', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'commandes' => CommandeResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
}
