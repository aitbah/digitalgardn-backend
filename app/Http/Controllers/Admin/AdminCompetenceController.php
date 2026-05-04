<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCompetenceRequest;
use App\Http\Requests\Admin\UpdateCompetenceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Competence;
use Illuminate\Support\Facades\Storage;

/**
 * Gestion CRUD des competences (espace admin)
 */
class AdminCompetenceController extends Controller
{
    /**
     * Liste toutes les competences (parents et enfants)
     */
    public function index()
    {
        $competences = Competence::with('parent')
            ->orderByRaw('COALESCE(parent_id, id)')
            ->orderByRaw('parent_id IS NOT NULL')
            ->orderBy('ordre')
            ->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['competences' => $competences]);
    }
    /**
     * Detail d'une competence (quel que soit son statut)
     */
    public function show(Competence $competence)
    {
        if (is_null($competence->parent_id)) {
            $competence->load(['enfants' => fn($q) => $q->orderBy('ordre')]);
        }
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['competence' => $competence]);
    }
    /**
     * Tous les services d'une competence (quel que soit leur statut)
     */
    public function servicesParCompetence(Competence $competence)
    {
        $services = $competence->servicesAvecDetails();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['services' => ServiceResource::collection($services)]);
    }
    /**
     * Creer une nouvelle competence
     */
    public function store(StoreCompetenceRequest $request)
    {
        $data = $request->validated();
        // Stocker l'icone si un fichier est envoye
        if ($request->hasFile('icone')) {
            $data['icone'] = $request->file('icone')->store('icones/competences', 'public');
        }
        $competence = Competence::create($data);
        return ApiResponse::send(ApiCodes::SUCCESS, 201, ['competence' => $competence]);
    }
    /**
     * Modifier une competence existante
     */
    public function update(UpdateCompetenceRequest $request, Competence $competence)
    {
        $data = $request->validated();
        // Remplacer l'icone si un nouveau fichier est envoye
        if ($request->hasFile('icone')) {
            // Supprimer l'ancienne icone du stockage
            if ($competence->icone) {
                Storage::disk('public')->delete($competence->icone);
            }
            $data['icone'] = $request->file('icone')->store('icones/competences', 'public');
        } else {
            // Ne pas ecraser l'icone si aucun fichier envoye
            unset($data['icone']);
        }
        $competence->update($data);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['competence' => $competence]);
    }
    /**
     * Supprimer une competence
     */
    public function destroy(Competence $competence)
    {
        $competence->delete();
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
}
