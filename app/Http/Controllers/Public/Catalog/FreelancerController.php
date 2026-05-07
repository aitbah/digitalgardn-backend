<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\UserRoleState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Http\Resources\FreelancerResource;
use App\Http\Resources\TopFreelancerResource;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Gerer l'affichage public des freelances
 */
class FreelancerController extends Controller
{
    /**
     * Retourne une liste des meilleurs freelances actifs
     */
    public function index(Request $request)
    {
        // Limite configurable, borne entre 1 et 12
        $limit = max(1, min((int) $request->integer('limit', 3), 12));
        // Classement base sur note moyenne, nombre total d'avis puis nombre de services publies
        $freelancers = User::query()
            ->where('role', UserRoleState::FREELANCE)
            ->where('status', UserStatusState::ACTIF)
            ->whereHas('services', fn($query) => $query->where('statut', ServiceStatusState::PUBLIE))
            ->with(['profil', 'competences' => fn($query) => $query->where('est_active', true), 'langues'])
            ->withCount([
                'services as services_count' => fn($query) => $query->where('statut', ServiceStatusState::PUBLIE),
            ])
            ->withSum([
                'services as total_avis' => fn($query) => $query->where('statut', ServiceStatusState::PUBLIE),
            ], 'nombre_avis')
            ->withAvg([
                'services as note_moyenne' => fn($query) => $query
                    ->where('statut', ServiceStatusState::PUBLIE)
                    ->where('nombre_avis', '>', 0),
            ], 'note_moyenne')
            ->orderByDesc('note_moyenne')
            ->orderByDesc('total_avis')
            ->orderByDesc('services_count')
            ->limit($limit)
            ->get();

        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'items' => TopFreelancerResource::collection($freelancers),
        ]);
    }

    /**
     * Affiche un freelance specifique avec ses services publies pagines
     */
    public function show(Request $request, User $user)
    {
        // Limiter l'acces aux freelances actifs uniquement
        if ($user->role !== UserRoleState::FREELANCE || $user->status !== UserStatusState::ACTIF) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Charger les relations necessaires
        $user->load(['profil', 'competences' => fn($query) => $query->where('est_active', true), 'langues']);
        // Recuperer les services publies paginnes
        $paginator = Service::with(['user', 'fichierPrincipale', 'categories', 'competences'])
            ->where('user_id', $user->id)
            ->where('statut', ServiceStatusState::PUBLIE)
            ->latest('created_at')
            ->paginate(15);
        // Retourner les donnees du freelance et de ses services publies
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'freelancer' => new FreelancerResource($user),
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
     * Retourne les avis recus par un freelance avec pagination
     */
    public function avis(Request $request, User $user)
    {
        // Limiter l'acces aux freelances actifs uniquement
        if ($user->role !== UserRoleState::FREELANCE || $user->status !== UserStatusState::ACTIF) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Recuperer les avis avec le client associe, du plus recent au plus ancien
        $paginator = $user->avis()->with('client')->latest('created_at')->paginate(10);
        // Retourner les avis avec les details du client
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
}
