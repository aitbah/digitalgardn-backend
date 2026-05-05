<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Categorie;
use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Gerer les categories publiques
 */
class CategorieController extends Controller
{
    /**
     * Liste toutes les categories avec leurs sous-categories
     */
    public function index(Request $request)
    {
        // Requete de base : categories parents actives avec leurs enfants
        $query = Categorie::whereNull('parent_id')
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
            $categories = $query->limit((int) $request->limit)->get();
            return ApiResponse::send(ApiCodes::SUCCESS, 200, [
                'categories' => $categories,
            ]);
        }
        // Sinon paginer normalement
        $paginator = $query->paginate(15);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'categories' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
    /**
     * Affiche une categorie specifique avec ses enfants
     */
    public function show(Categorie $categorie)
    {
        // Si la categorie n'est pas active, retourne 404
        if (!$categorie->est_active) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Charge les enfants actifs uniquement si c'est un parent
        if (is_null($categorie->parent_id)) {
            $categorie->load([
                'enfants' => function ($q) {
                    $q->where('est_active', true)->orderBy('ordre');
                },
            ]);
        }
        // Retourne la categorie en JSON
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['categorie' => $categorie]);
    }
    /**
     * Liste tous les services d'une categorie
     */
    public function servicesParCategorie(Request $request, Categorie $categorie)
    {
        // Si la categorie n'est pas active, retourne 404
        if (!$categorie->est_active) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Recupere les IDs : enfant direct ou tous les enfants actifs du parent
        $categorieIds = $categorie->parent_id
            ? [$categorie->id]
            : $categorie->enfants()->where('est_active', true)->pluck('id')->toArray();
        // Requete paginee des services publies
        $paginator = Service::with(['user', 'fichierPrincipale', 'categories', 'competences'])
            ->where('statut', ServiceStatusState::PUBLIE)
            ->whereHas('user', fn($q) => $q->where('status', UserStatusState::ACTIF))
            ->whereHas('categories', fn($q) => $q->whereIn('categories.id', $categorieIds))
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
