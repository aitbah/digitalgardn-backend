<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Http\Resources\AdminFreelancerResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\UserResource;
use App\Constants\TableStates\UserStatusState;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Gestion des utilisateurs (espace admin)
 */
class AdminUserController extends Controller
{
    /**
     * Liste de tous les utilisateurs (le proprietaire est exclu)
     */
    public function index(Request $request)
    {
        // Requete de base : tous les utilisateurs sauf le proprietaire
        $paginator = User::when(
            $request->search,
            fn($q, $v) => $q->where(
                fn($q) => $q
                    ->where('name', 'like', "%{$v}%")
                    ->orWhere('username', 'like', "%{$v}%")
                    ->orWhere('email', 'like', "%{$v}%"),
            ),
            )
            ->when($request->status, fn($q, $v) => $q->where('status', $v))
            ->when($request->role, fn($q, $v) => $q->where('role', $v))
            ->when(
                $request->sort === 'recent',
                fn($q) => $q->orderByDesc('derniere_activite'),
                fn($q) => $q
                    ->orderByRaw('derniere_activite IS NULL DESC')
                    ->orderBy('derniere_activite')
                    ->orderByDesc('created_at'),
            )
            ->paginate(15);
        // Retourne les utilisateurs avec les informations de pagination
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'users' => UserResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
    /**
     * Modifier le statut d'un utilisateur (actif / inactif / banni)
     * Le compte proprietaire est protege contre toute modification
     */
    public function updateStatus(Request $request, User $user)
    {
        // Protection du compte proprietaire contre toute modification de statut
        if ($user->email === config('app.owner_email')) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Validation du statut
        $request->validate([
            'status' => ['required', 'in:' . implode(',', [UserStatusState::ACTIF, UserStatusState::INACTIF, UserStatusState::BANNI])],
        ]);
        // Mise a jour du statut de l'utilisateur
        $user->update(['status' => $request->status]);
        // Retourne l'utilisateur mis a jour
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }

    /**
     * Profil complet d'un freelance (quel que soit son statut)
     */
    public function showFreelancer(Request $request, User $user)
    {
        $user->load(['profil', 'competences', 'langues']);
        $paginator = Service::with(['user', 'fichierPrincipale', 'categories', 'competences'])
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->paginate(15);
        // Retourne le profil du freelance avec ses services et les informations de pagination
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'freelancer' => new AdminFreelancerResource($user),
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
     * Avis recus par un freelance (quel que soit son statut)
     */
    public function avisFreelancer(Request $request, User $user)
    {
        // Recupere les avis recus par le freelance avec pagination
        $paginator = $user->avis()->with('client')->latest('created_at')->paginate(10);
        // Retourne les avis du freelance avec les informations de pagination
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
