<?php

namespace App\Http\Controllers\Account;

use App\Constants\TableStates\UserRoleState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ChangePasswordRequest;
use App\Http\Requests\Account\UpdateInfoRequest;
use App\Http\Requests\Account\UploadAvatarRequest;
use App\Http\Requests\Freelance\Catalog\SyncCompetencesRequest;
use App\Http\Requests\Freelance\Catalog\SyncLanguesRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Gestion des actions liees au compte de l utilisateur connecte
 */
class AccountController extends Controller
{
    /**
     * Retourne les informations de l'utilisateur connecte
     */
    public function show(Request $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Retourne les informations de l'utilisateur
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }
    /**
     * Modifie les informations de l'utilisateur connecte
     */
    public function updateInfo(UpdateInfoRequest $request)
    {
        // Recupere l'utilisateur qui est connecte
        $user = $request->user();
        // Recupere les donnees validees
        $data = $request->validated();
        // Modifie les informations envoyees
        $user->update($data);
        // Retourne statut 200 avec l'utilisateur mis a jour
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }
    /**
     * Televerser l'avatar de l'utilisateur
     */
    public function uploadAvatar(UploadAvatarRequest $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Supprimer l'ancien avatar s'il existe
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }
        // Mettre a jour l'avatar si present
        $user->update([
            // Stocke l'avatar envoye dans le dossier 'avatars' sur le disque 'public' s'il existe
            'avatar' => $request->hasFile('avatar') ? $request->file('avatar')->store('avatars', 'public') : null,
        ]);
        // Retourne statut 200 avec l'utilisateur mis a jour
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }
    /**
     * Change le mot de passe de l'utilisateur
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        // Recupere l'utilisateur actuellement authentifie
        $user = $request->user();
        // Valide et Recupere les donnees de formulaire (ancien et nouveau mot de passe)
        $data = $request->validated();
        // Mettre a jour le mot de passe de l'utilisateur
        $user->update([
            'password' => $data['new_password'],
        ]);
        // Retourne une reponse JSON indiquant que l'operation a reussi avec code 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
    /**
     * Finalise l'onboarding de l'utilisateur
     */
    public function completeOnboarding(Request $request)
    {
        // Recupere l'utilisateur
        $user = $request->user();
        // Marquer l'onboarding comme termine
        $user->update(['onboarding_termine' => true]);
        // Retourner une reponse de succes
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }
    /**
     * Passer le role de l'utilisateur a freelance durant l'onboarding
     */
    public function switchToFreelance(Request $request)
    {
        // Recupere l'utilisateur
        $user = $request->user();
        // Verification : si l'onboarding est deja termine, on refuse le changement ici
        // (pour securiser le fait que ce switch n'arrive que durant l'onboarding)
        if ($user->onboarding_termine) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Utilisation d'une transaction pour garantir l'integrite des donnees
        return DB::transaction(function () use ($user) {
            // Mise a jour du role
            $user->update(['role' => UserRoleState::FREELANCE]);
            // Cree le profil s'il n'existe pas, sinon recupere le profil actuel
            $user->profil()->firstOrCreate([
                'user_id' => $user->id,
            ]);
            // charge son profil
            $user->load('profil');
            // Retourner l'utilisateur avec son profil charge
            return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
        });
    }
    /**
     * Gestion des competences de l'utilisateur connecte
     */
    public function syncCompetences(SyncCompetencesRequest $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Recupere les IDs des competences validees
        $competencesIds = $request->validated('competences');
        // Supprime les anciennes relations et ajoute les nouvelles
        $user->competences()->sync($competencesIds);
        // Retourne une response succes
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }
    /**
     * Gestion des langues de l'utilisateur connecte
     */
    public function syncLangues(SyncLanguesRequest $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Recupere les IDs des langues validees
        $languesIds = $request->validated('langues');
        // Supprime les anciennes relations et ajoute les nouvelles
        $user->langues()->sync($languesIds);
        // Retourne une response succes
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }
    /**
     * Active le compte de l'utilisateur authentifie s'il est inactif
     */
    public function activateAccount(Request $request)
    {
        // Recupere l'utilisateur
        $user = $request->user();
        // Verifie si le compte est banni ou si l'utilisateur est un admin
        if ($user->status === UserStatusState::BANNI || ($user->role === UserRoleState::ADMIN && $user->email === config('app.owner_email'))) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Verifie si le compte est inactif
        if ($user->status === UserStatusState::INACTIF) {
            // Activer le compte
            $user->update(['status' => UserStatusState::ACTIF]);
            // Retourne une reponse succes
            return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
        }
        // Retourne une reponse erreur (compte deja actif)
        return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
    }
    /**
     * Desactive le compte de l'utilisateur authentifie s'il est actif
     * Le compte proprietaire est protege contre la desactivation
     */
    public function deactivateAccount(Request $request)
    {
        // Recupere l'utilisateur
        $user = $request->user();
        // Verifie si le compte est banni ou admin
        if ($user->status === UserStatusState::BANNI || ($user->role === UserRoleState::ADMIN && $user->email === config('app.owner_email'))) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Verifie si le compte est actif
        if ($user->status === UserStatusState::ACTIF) {
            // Desactiver le compte
            $user->update(['status' => UserStatusState::INACTIF]);
            // Retourne une reponse succes
            return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
        }
        // Retourne une reponse erreur (compte deja inactif)
        return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
    }
    /**
     * Supprime le compte de l'utilisateur connecte
     */
    public function destroy(Request $request)
    {
        // Recupere l'utilisateur authentifie
        $user = $request->user();
        // Verification de securite : on refuse de supprimer le compte d'un admin
        if ($user->role === UserRoleState::ADMIN) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Recupere le portefeuille
        $portefeuille = $user->portefeuille;
        // Si le portefeuille existe et que le solde est superieur a 0, on refuse la suppression sinon supprimer le portefeuille
        if ($portefeuille) {
            if ($portefeuille->total_balance > 0) {
                return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
            }
            $portefeuille->delete();
        }
        // Supprime le compte de l'utilisateur
        $user->delete();
        // Retourne une reponse succes
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
    /**
     * Deconnexion d'un utilisateur
     */
    public function logout()
    {
        // Verifie si l'utilisateur est authentifie
        if (Auth::check()) {
            // Deconnecte l'utilisateur (session web)
            Auth::guard('web')->logout();
            // Retourne une reponse succes
            return ApiResponse::send(ApiCodes::SUCCESS, 200);
        }
        // Sinon renvoyer 401 Unauthorized
    }
}
