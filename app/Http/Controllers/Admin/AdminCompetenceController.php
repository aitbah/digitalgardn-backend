<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCompetenceRequest;
use App\Http\Requests\Admin\UpdateCompetenceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Competence;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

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
        $ids = collect(DB::select("CALL ordered_hierarchy('competences')"))->pluck('id');
        $competences = Competence::with("parent")->whereIn('id', $ids)->get()->sortBy(fn($c) => $ids->search($c->id))->values();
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
    public function servicesParCompetence(Request $request, Competence $competence)
    {
        // Recupere les IDs : enfant direct ou tous les enfants du parent (quel que soit le statut)
        $competenceIds = $competence->parent_id ? [$competence->id] : $competence->enfants()->pluck('id')->toArray();
        // Requete paginee sans filtre de statut (espace admin)
        $paginator = Service::with(['user', 'fichierPrincipale'])
            ->whereHas('competences', fn($q) => $q->whereIn('competences.id', $competenceIds))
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
