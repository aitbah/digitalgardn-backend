<?php

namespace App\Http\Controllers\Admin;

use App\Constants\PlatformConfig;
use App\Constants\TableStates\UserStatusState;
use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\CommandeStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Resources\AvisResource;
use App\Http\Controllers\Controller;
use App\Http\Resources\CommandeResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\UserResource;
use App\Models\Avis;
use App\Models\Commande;
use App\Models\Portefeuille;
use App\Models\Service;
use App\Models\User;

/**
 * Statistiques globales de la plateforme (espace admin)
 */
class AdminStatsController extends Controller
{
    /**
     * Statistiques globales de la plateforme
     */
    public function stats()
    {
        $ownerPortefeuille = Portefeuille::where('user_id', PlatformConfig::getOwner()->id)->first();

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
                'en_attente' => Commande::where('statut', CommandeStatusState::EN_ATTENTE)->count(),
                'en_cours' => Commande::where('statut', CommandeStatusState::EN_COURS)->count(),
                'livrees' => Commande::where('statut', CommandeStatusState::LIVREE)->count(),
                'en_revision' => Commande::where('statut', CommandeStatusState::EN_REVISION)->count(),
                'terminees' => Commande::where('statut', CommandeStatusState::TERMINEE)->count(),
                'annulees' => Commande::where('statut', CommandeStatusState::ANNULEE)->count(),
            ],
            'avis' => [
                'total' => Avis::count(),
                'note_moyenne' => round(Avis::avg('note') ?? 0, 1),
            ],
            'treasury' => [
                'solde_disponible' => $ownerPortefeuille->solde_disponible ?? 0,
                'solde_en_attente' => $ownerPortefeuille->solde_en_attente ?? 0,
            ],
        ];

        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['stats' => $stats]);
    }
    /**
     * Activite recente : derniers services en attente + derniers inscrits + dernieres commandes + derniers avis
     */
    public function activite()
    {
        // 5 derniers services soumis en attente d'approbation
        $services = Service::with(['user', 'fichierPrincipale'])
            ->where('statut', ServiceStatusState::EN_ATTENTE_APPROBATION)
            ->latest('created_at')
            ->limit(5)
            ->get();
        // 5 derniers utilisateurs inscrits
        $users = User::latest('created_at')->limit(5)->get();
        // 5 dernieres commandes toutes confondues
        $commandes = Commande::with(['client', 'freelance', 'service.fichierPrincipale'])
            ->latest('created_at')
            ->limit(5)
            ->get();
        // 5 derniers avis laisses sur la plateforme
        $avis = Avis::with(['client', 'freelance', 'service.fichierPrincipale'])
            ->latest('created_at')
            ->limit(5)
            ->get();
        // Retourne les activites recentes avec les details
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'services' => ServiceResource::collection($services),
            'users' => UserResource::collection($users),
            'commandes' => CommandeResource::collection($commandes),
            'avis' => AvisResource::collection($avis),
        ]);
    }
    /**
     * Tendances mensuelles : inscriptions et commandes sur les 6 derniers mois
     */
    public function tendances()
    {
        $debut = now()->subMonths(5)->startOfMonth();
        // Inscriptions mensuelles
        $rawUsers = User::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois_key, COUNT(*) as total")->where('created_at', '>=', $debut)->groupBy('mois_key')->orderBy('mois_key')->get()->keyBy('mois_key');
        // Commandes mensuelles
        $rawCommandes = Commande::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois_key, COUNT(*) as total")->where('created_at', '>=', $debut)->groupBy('mois_key')->orderBy('mois_key')->get()->keyBy('mois_key');
        $inscriptions = [];
        $commandes = [];
        for ($i = 0; $i < 6; $i++) {
            // Cle neutre YYYY-MM : le frontend formate selon la locale de l'utilisateur
            $key = $debut->copy()->addMonths($i)->format('Y-m');
            $inscriptions[] = ['mois' => $key, 'total' => $rawUsers->get($key)?->total ?? 0];
            $commandes[] = ['mois' => $key, 'total' => $rawCommandes->get($key)?->total ?? 0];
        }

        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'inscriptions_mensuelles' => $inscriptions,
            'commandes_mensuelles' => $commandes,
        ]);
    }
}
