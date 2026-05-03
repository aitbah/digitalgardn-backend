<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCompetenceRequest;
use App\Http\Requests\Admin\UpdateCompetenceRequest;
use App\Models\Competence;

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
     * Creer une nouvelle competence
     */
    public function store(StoreCompetenceRequest $request)
    {
        $competence = Competence::create($request->validated());
        return ApiResponse::send(ApiCodes::SUCCESS, 201, ['competence' => $competence]);
    }
    /**
     * Modifier une competence existante
     */
    public function update(UpdateCompetenceRequest $request, Competence $competence)
    {
        $competence->update($request->validated());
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
