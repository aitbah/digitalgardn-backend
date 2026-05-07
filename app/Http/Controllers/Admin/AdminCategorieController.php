<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategorieRequest;
use App\Http\Requests\Admin\UpdateCategorieRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Categorie;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

/**
 * Gestion CRUD des categories (espace admin)
 */
class AdminCategorieController extends Controller
{
    /**
     * Liste toutes les categories (parents et enfants)
     */
    public function index()
    {
        $ids = collect(DB::select("CALL ordered_hierarchy('categories')"))->pluck('id');
        $categories = Categorie::with("parent")->whereIn('id', $ids)->get()->sortBy(fn($c) => $ids->search($c->id))->values();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['categories' => $categories]);
    }
    /**
     * Detail d'une categorie (quel que soit son statut)
     */
    public function show(Categorie $categorie)
    {
        if (is_null($categorie->parent_id)) {
            $categorie->load(['enfants' => fn($q) => $q->orderBy('ordre')]);
        }
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['categorie' => $categorie]);
    }

    /**
     * Tous les services d'une categorie (quel que soit leur statut)
     */
    public function servicesParCategorie(Request $request, Categorie $categorie)
    {
        // Recupere les IDs : enfant direct ou tous les enfants du parent (quel que soit le statut)
        $categorieIds = $categorie->parent_id ? [$categorie->id] : $categorie->enfants()->pluck('id')->toArray();
        // Requete paginee sans filtre de statut (espace admin)
        $paginator = Service::with(['user', 'fichierPrincipale'])
            ->whereHas('categories', fn($q) => $q->whereIn('categories.id', $categorieIds))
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
     * Creer une nouvelle categorie
     */
    public function store(StoreCategorieRequest $request)
    {
        $data = $request->validated();
        // Stocker l'icone si un fichier est envoye
        if ($request->hasFile('icone')) {
            $data['icone'] = $request->file('icone')->store('icones/categories', 'public');
        }
        $categorie = Categorie::create($data);
        return ApiResponse::send(ApiCodes::SUCCESS, 201, ['categorie' => $categorie]);
    }
    /**
     * Modifier une categorie existante
     */
    public function update(UpdateCategorieRequest $request, Categorie $categorie)
    {
        $data = $request->validated();
        // Remplacer l'icone si un nouveau fichier est envoye
        if ($request->hasFile('icone')) {
            // Supprimer l'ancienne icone du stockage
            if ($categorie->icone) {
                Storage::disk('public')->delete($categorie->icone);
            }
            $data['icone'] = $request->file('icone')->store('icones/categories', 'public');
        } else {
            // Ne pas ecraser l'icone si aucun fichier envoye
            unset($data['icone']);
        }
        $categorie->update($data);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['categorie' => $categorie]);
    }
    /**
     * Supprimer une categorie
     */
    public function destroy(Categorie $categorie)
    {
        $categorie->delete();
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
}
