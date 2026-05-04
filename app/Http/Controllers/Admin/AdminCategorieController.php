<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategorieRequest;
use App\Http\Requests\Admin\UpdateCategorieRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Categorie;
use Illuminate\Support\Facades\Storage;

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
        $categories = Categorie::with('parent')
            ->orderByRaw('COALESCE(parent_id, id)')
            ->orderByRaw('parent_id IS NOT NULL')
            ->orderBy('ordre')
            ->get();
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
    public function servicesParCategorie(Categorie $categorie)
    {
        $services = $categorie->servicesAvecDetails();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['services' => ServiceResource::collection($services)]);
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
