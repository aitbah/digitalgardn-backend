<?php

namespace App\Http\Controllers\Freelance;

use App\Constants\TableStates\ServiceStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use Illuminate\Http\Request;
use App\Models\Service;
use App\Http\Requests\Freelance\Catalog\StoreServiceRequest;
use App\Http\Requests\Freelance\Catalog\UpdateServiceRequest;
use App\Http\Requests\Freelance\Catalog\UpdateServiceStatusRequest;
use App\Http\Requests\Freelance\Catalog\SyncCategoriesRequest;
use App\Http\Requests\Freelance\Catalog\SyncCompetencesRequest;
use App\Http\Requests\Freelance\Catalog\SyncFichiersRequest;

/**
 * Gerer les services du freelance connecte
 */
class ServiceController extends Controller
{
    /**
     * Liste tous ses services (tous les statuts confondus)
     */
    public function index(Request $request)
    {
        // Recupere le freelance connecte
        $user = $request->user();
        // Recupere tous ses services avec filtre optionnel sur le statut
        $paginator = Service::with(['fichierPrincipale', 'user'])
            ->where('user_id', $user->id)
            ->when($request->search, fn($q, $v) => $q->where('titre', 'like', "%{$v}%"))
            ->when($request->statut, fn($q, $v) => $q->where('statut', $v))
            ->orderByDesc('updated_at')
            ->paginate(15);
        // Retourner la liste paginee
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
     * Creation d'un service par le freelance
     */
    public function store(StoreServiceRequest $request)
    {
        // Recuperer les donnees validees
        $data = $request->validated();
        // Creer un nouveau service
        $service = Service::create($data);
        // Retourner la service cree
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Affiche un service specifique
     */
    public function show(Request $request, Service $service)
    {
        // Recupere l'utilisateur authentifie
        $user = $request->user();
        // Verifie que le service appartient a l'utilisateur
        if ($service->user_id !== $user->id) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Charger les relations
        $service->load(['user', 'fichiers', 'fichierPrincipale', 'categories' => fn($q) => $q->with('parent')->whereHas('parent', fn($q) => $q->where('est_active', true))->where('est_active', true), 'competences' => fn($q) => $q->with('parent')->whereHas('parent', fn($q) => $q->where('est_active', true))->where('est_active', true)]);
        // Retourne le service
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Mettre a jour les informations d'un service
     */
    public function update(Service $service, UpdateServiceRequest $request)
    {
        // Verifie si l'utilisateur connecte est le proprietaire du service
        if ($request->user()->id !== $service->user_id) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Recuperer les donnees validees
        $data = $request->validated();
        // Mettre a jour le service avec les donnees fournies
        $service->update($data);
        // Retourner le service mis a jour
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Changer le statut d'un service selon des transitions autorisees
     */
    public function updateStatus(Service $service, UpdateServiceStatusRequest $request)
    {
        // Verifie si l'utilisateur connecte est le proprietaire du service
        if ($request->user()->id !== $service->user_id) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Statut actuel et cible
        $from = $service->statut;
        $to = $request->validated('statut');
        // Si aucun changement, retourner succes avec l'etat courant
        if ($from === $to) {
            return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
        }
        // Transitions autorisees pour le freelance
        $allowedTransitions = ServiceStatusState::freelanceTransitions();
        // Verifie que la transition est autorisee
        if (!in_array($to, $allowedTransitions[$from] ?? [], true)) {
            return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
        }
        // Appliquer le nouveau statut
        $service->update(['statut' => $to]);
        // Retourne le service mis a jour
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Supprimer un service existant
     */
    public function destroy(Service $service, Request $request)
    {
        // Verifie si l'utilisateur connecte est le proprietaire du service
        if ($request->user()->id !== $service->user_id) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Supprime le service de la base de donnees
        $service->delete();
        // Retourne une response vide pour confirmer le suppression
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
    /**
     * Gestion des categories de services
     */
    public function syncCategories(Service $service, SyncCategoriesRequest $request)
    {
        // Recupere les IDs des categories validees
        $categoriesIds = $request->validated('categories');
        // Supprime les anciennes relations et ajoute les nouvelles
        $service->categories()->sync($categoriesIds);
        // Retourne une response succes
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['serviceStatut' => $service->statut]);
    }
    /**
     * Gestion des competences de services
     */
    public function syncCompetences(Service $service, SyncCompetencesRequest $request)
    {
        // Recupere les IDs des competences validees
        $competencesIds = $request->validated('competences');
        // Supprime les anciennes relations et ajoute les nouvelles
        $service->competences()->sync($competencesIds);
        // Retourne une response succes
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['serviceStatut' => $service->statut]);
    }
    /**
     * Gestion des fichiers de services
     */
    public function syncFichiers(Service $service, SyncFichiersRequest $request)
    {
        $validated = $request->validated();
        $existingIds = collect($validated['existing_fichiers'] ?? [])->unique()->values();
        $existingOrder = $validated['existing_fichiers_order'] ?? [];
        $newOrder = $validated['fichiers_order'] ?? [];
        // Supprimer seulement les fichiers retires du formulaire.
        $service->fichiers()
            ->whereNotIn('id', $existingIds)
            ->get()
            ->each(fn($fichier) => $fichier->delete());
        // Reordonner les fichiers existants conserves.
        $service->fichiers()
            ->whereIn('id', $existingIds)
            ->get()
            ->each(function ($fichier) use ($existingOrder) {
                $ordre = (int) ($existingOrder[$fichier->id] ?? 0);
                $fichier->update([
                    'ordre' => $ordre,
                    'est_principale' => $ordre === 0,
                ]);
            });
        // Recupere les nouveaux fichiers valides
        $fichiers = $validated['fichiers'] ?? [];
        // Preparer les donnees a inserer
        $data = [];
        // Parcourir chaque nouveau fichier
        foreach ($fichiers as $index => $fichier) {
            $ordre = (int) ($newOrder[$index] ?? $index);
            // Stocke le fichier et recupere le chemin
            $chemin = $fichier->store('services/images', 'public');
            // Ajouter les informations de chaque fichier
            $data[] = [
                'chemin' => $chemin,
                'ordre' => $ordre,
                'est_principale' => $ordre === 0,
            ];
        }
        // Cree plusieures enregistrements d'un coup
        if (!empty($data)) {
            $service->fichiers()->createMany($data);
        }
        // Si aucun fichier n'est marque comme principale, definir le premier comme principale
        if (!$service->fichiers()->where('est_principale', true)->exists()) {
            $first = $service->fichiers()->orderBy('ordre')->first();
            if ($first) {
                $first->update(['ordre' => 0, 'est_principale' => true]);
            }
        }

        // Retourne une response succes
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
}
