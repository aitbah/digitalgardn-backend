<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Http\Resources\AdminFreelancerResource;
use App\Http\Resources\FreelancerResource;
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
     * Liste de tous les utilisateurs
     */
    public function index(Request $request)
    {
        $paginator = User::where('email', '!=', 'yaaza@gmail.com')
            ->when($request->status, fn($q, $v) => $q->where('status', $v))
            ->when($request->role, fn($q, $v) => $q->where('role', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'users' => UserResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
                'per_page'     => $paginator->perPage(),
            ],
        ]);
    }
    /**
     * Modifier le statut d'un utilisateur (actif / inactif / banni)
     */
    public function updateStatus(Request $request, User $user)
    {
        $request->validate([
            'status' => [
                'required',
                'in:' . implode(',', [
                    UserStatusState::ACTIF,
                    UserStatusState::INACTIF,
                    UserStatusState::BANNI,
                ])
            ],
        ]);
        $user->update(['status' => $request->status]);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }

    /**
     * Profil complet d'un freelance (quel que soit son statut)
     */
    public function showFreelancer(User $user)
    {
        $user->load(['profil', 'competences']);
        $services = Service::with(['user', 'fichierPrincipale', 'categories', 'competences'])
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'freelancer' => new AdminFreelancerResource($user),
            'services' => ServiceResource::collection($services),
        ]);
    }

    /**
     * Avis recus par un freelance (quel que soit son statut)
     */
    public function avisFreelancer(User $user)
    {
        $avis = $user->avis()->with('client')->latest('created_at')->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'avis' => AvisResource::collection($avis),
        ]);
    }
}
