<?php

namespace App\Http\Controllers\Freelance;

use App\Constants\TableStates\CommandeStatusState;
use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\TransactionTypeState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Resources\AvisResource;
use App\Http\Controllers\Controller;
use App\Http\Resources\CommandeResource;
use App\Models\Avis;
use App\Models\Commande;
use App\Models\Portefeuille;
use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Controleur du tableau de bord freelance
 * Retourne les statistiques et metriques du freelance connecte
 */
class DashboardController extends Controller
{
    /**
     * Retourne les statistiques globales du dashboard
     */
    public function stats(Request $request)
    {
        $user = $request->user();
        // Compter les services par statut
        $services = Service::where('user_id', $user->id)->selectRaw('statut, COUNT(*) as count')->groupBy('statut')->get()->keyBy('statut');
        $totalServices = $services->sum('count');
        $servicesPublies = $services->get(ServiceStatusState::PUBLIE)?->count ?? 0;
        $servicesBrouillons = $services->get(ServiceStatusState::BROUILLON)?->count ?? 0;
        // Note moyenne sur tous les services du freelance
        $noteMoyenne = Service::where('user_id', $user->id)->where('nombre_avis', '>', 0)->avg('note_moyenne');
        // Nombre total d'avis recus
        $totalAvis = Service::where('user_id', $user->id)->sum('nombre_avis');
        // Ventes totales
        $totalVentes = Service::where('user_id', $user->id)->sum('ventes');
        // Commandes du freelance
        $commandes = Commande::where('freelance_id', $user->id)->selectRaw('statut, COUNT(*) as count')->groupBy('statut')->get()->keyBy('statut');
        $totalCommandes = $commandes->sum('count');
        $commandesEnAttente = $commandes->get(CommandeStatusState::EN_ATTENTE)?->count ?? 0;
        $commandesEnCours = $commandes->get(CommandeStatusState::EN_COURS)?->count ?? 0;
        $commandesLivrees = $commandes->get(CommandeStatusState::LIVREE)?->count ?? 0;
        $commandesEnRevision = $commandes->get(CommandeStatusState::EN_REVISION)?->count ?? 0;
        $commandesTerminees = $commandes->get(CommandeStatusState::TERMINEE)?->count ?? 0;
        $commandesAnnulees = $commandes->get(CommandeStatusState::ANNULEE)?->count ?? 0;
        // Portefeuille
        $portefeuille = Portefeuille::firstOrCreate(['user_id' => $user->id]);
        // Revenus du mois courant (transactions GAIN)
        $revenusMoisCourant = $portefeuille->transactions()->where('type', TransactionTypeState::GAIN)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('montant');
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'stats' => [
                'services' => [
                    'total' => (int) $totalServices,
                    'publies' => (int) $servicesPublies,
                    'brouillons' => (int) $servicesBrouillons,
                ],
                'commandes' => [
                    'total' => (int) $totalCommandes,
                    'en_attente' => (int) $commandesEnAttente,
                    'en_cours' => (int) $commandesEnCours,
                    'livrees' => (int) $commandesLivrees,
                    'en_revision' => (int) $commandesEnRevision,
                    'terminees' => (int) $commandesTerminees,
                    'annulees' => (int) $commandesAnnulees,
                ],
                'avis' => [
                    'total' => (int) $totalAvis,
                    'note_moyenne' => $noteMoyenne ? round((float) $noteMoyenne, 1) : null,
                ],
                'ventes' => [
                    'total' => (int) $totalVentes,
                ],
                'portefeuille' => [
                    'solde_disponible' => (float) $portefeuille->solde_disponible,
                    'solde_en_attente' => (float) $portefeuille->solde_en_attente,
                    'revenus_mois' => (float) $revenusMoisCourant,
                ],
            ],
        ]);
    }
    /**
     * Retourne les commandes recentes du freelance (5 dernieres)
     */
    public function commandesRecentes(Request $request)
    {
        $user = $request->user();
        // Recupere les 5 dernieres commandes du freelance avec les relations client, freelance et service
        $commandes = Commande::with(['client', 'freelance', 'service', 'conversation'])
            ->where('freelance_id', $user->id)
            ->orderByDesc('updated_at')
            ->take(5)
            ->get();
        // Retourne les commandes au format JSON avec le code HTTP 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'commandes' => CommandeResource::collection($commandes),
        ]);
    }
    /**
     * Retourne les avis recents du freelance (5 derniers)
     */
    public function avisRecentes(Request $request)
    {
        $user = $request->user();
        // Recupere les 5 derniers avis recus par le freelance avec le client et le service
        $avis = Avis::with(['client', 'service.fichierPrincipale'])
            ->where('freelance_id', $user->id)
            ->latest('created_at')
            ->take(5)
            ->get();
        // Retourne les avis au format JSON avec le code HTTP 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'avis' => AvisResource::collection($avis),
        ]);
    }
    /**
     * Retourne les revenus mensuels sur les 6 derniers mois
     */
    public function revenuesMensuels(Request $request)
    {
        $user = $request->user();
        // Recupere le portefeuille du freelance
        $portefeuille = Portefeuille::firstOrCreate(['user_id' => $user->id]);
        // Revenus par mois sur les 6 derniers mois
        $revenus = $portefeuille
            ->transactions()
            ->where('type', TransactionTypeState::GAIN)
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois, SUM(montant) as total")
            ->groupBy('mois')
            ->orderBy('mois')
            ->get()
            ->keyBy('mois');
        // Generer les 6 derniers mois avec 0 si aucune donnee
        $mois = collect();
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $key = $date->format('Y-m');
            $label = $date->translatedFormat('M Y');
            $mois->push([
                'mois' => $label,
                'total' => (float) ($revenus->get($key)?->total ?? 0),
            ]);
        }
        // Retourne les revenus mensuels au format JSON avec le code HTTP 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'revenus' => $mois,
        ]);
    }
}
