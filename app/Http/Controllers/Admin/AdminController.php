<?php

namespace App\Http\Controllers\Admin;

use App\Constants\TableStates\UserStatusState;
use App\Constants\TableStates\ServiceStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Service;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\CommandeResource;
use Illuminate\Http\Request;

/**
 * Gestion des ressources de l'espace d'administration
 */
class AdminController extends Controller
{
    /**
     * Statistiques globales de la plateforme
     */
    public function stats()
    {
        // Calculer les statistiques globales
        $stats = [
            'utilisateurs' => [
                'total' => User::count(),
                'clients' => User::where('role', 'client')->count(),
                'freelances' => User::where('role', 'freelance')->count(),
                'bannis' => User::where('status', UserStatusState::BANNI)->count(),
            ],
            'services' => [
                'total' => Service::count(),
                'publies' => Service::where('statut', ServiceStatusState::PUBLIE)->count(),
                'en_attente' => Service::where('statut', ServiceStatusState::EN_ATTENTE_APPROBATION)->count(),
            ],
            'commandes' => [
                'total' => Commande::count(),
                'en_cours' => Commande::where('statut', 'en_cours')->count(),
                'terminees' => Commande::where('statut', 'terminee')->count(),
            ],
        ];
        // Retourner les statistiques dans la reponse API
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['stats' => $stats]);
    }
    /**
     * Liste de tous les utilisateurs
     */
    public function indexUsers()
    {
        // Recuperer tous les utilisateurs tries par date de creation decroissante
        $users = User::orderBy('created_at', 'desc')->get();
        // Retourner les utilisateurs dans la reponse API
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'users' => UserResource::collection($users),
        ]);
    }
    /**
     * Modifier le statut d'un utilisateur (actif / inactif / banni)
     */
    public function updateUserStatus(Request $request, User $user)
    {
        // Valider le statut dans la requete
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
        // Mettre a jour le statut de l'utilisateur
        $user->update(['status' => $request->status]);
        // Retourner l'utilisateur mis a jour dans la reponse API
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['user' => new UserResource($user)]);
    }
    /**
     * Liste de tous les services
     */
    public function indexServices()
    {
        // Recuperer tous les services avec leur auteur (user) tries par date de creation decroissante
        $services = Service::with(['user'])->orderBy('created_at', 'desc')->get();
        // Retourner les services dans la reponse API
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'services' => ServiceResource::collection($services),
        ]);
    }
    /**
     * Approuver ou rejeter un service en attente d'approbation
     */
    public function updateServiceStatus(Request $request, Service $service)
    {
        // Valider le statut dans la requete (publie ou rejete)
        $request->validate([
            'statut' => ['required', 'in:' . ServiceStatusState::PUBLIE . ',' . ServiceStatusState::REJETE],
        ]);
        // Mettre a jour le statut du service
        $service->update(['statut' => $request->statut]);
        // Retourner le service mis a jour dans la reponse API
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Liste de toutes les commandes
     */
    public function indexCommandes()
    {
        // Recuperer toutes les commandes avec leur client, freelance et service tries par date de creation decroissante
        $commandes = Commande::with(['client', 'freelance', 'service'])->orderBy('created_at', 'desc')->get();
        // Retourner les commandes dans la reponse API
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'commandes' => CommandeResource::collection($commandes),
        ]);
    }
}
