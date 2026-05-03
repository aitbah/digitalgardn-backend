<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Constants\TableStates\UserStatusState;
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
    public function index()
    {
        $users = User::where('email', '!=', 'yaaza@gmail.com')
            ->orderBy('created_at', 'desc')
            ->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'users' => UserResource::collection($users),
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
}
