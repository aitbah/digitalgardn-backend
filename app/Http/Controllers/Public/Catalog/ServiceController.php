<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\AvisResource;
use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Gerer les services publiques
 */
class ServiceController extends Controller
{
    /**
     * Liste tous les services
     */
    public function index(Request $request)
    {
        // Requete de base : services publies avec utilisateur actif
        $query = Service::with(['user.langues', 'fichierPrincipale', 'categories', 'competences'])
            ->where('statut', ServiceStatusState::PUBLIE)
            ->whereHas('user', fn($q) => $q->where('status', UserStatusState::ACTIF))
            ->when($request->search, fn($q, $v) => $q->where('titre', 'like', "%{$v}%"))
            ->when($request->categorie, fn($q, $v) => $q->whereHas('categories', fn($q) => $q->where('slug', $v)))
            ->when($request->competence, fn($q, $v) => $q->whereHas('competences', fn($q) => $q->where('slug', $v)))
            ->when($request->langue, fn($q, $v) => $q->whereHas('user.langues', fn($q) => $q->where('slug', $v)))
            ->orderByDesc('ventes')
            ->orderByDesc('note_moyenne')
            ->orderByDesc('nombre_avis')
            ->latest();
        // Si limit est present, retourner un nombre limite sans pagination
        if ($request->limit) {
            $services = $query->limit((int) $request->limit)->get();
            return ApiResponse::send(ApiCodes::SUCCESS, 200, [
                'services' => ServiceResource::collection($services),
            ]);
        }
        // Sinon paginer normalement
        $paginator = $query->paginate(15);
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
     * Affiche un service specifique
     */
    public function show(Service $service)
    {
        // Charger l'utilisateur s'il n'est pas deja charge
        $service->load('user');
        // Si le service n'est pas publie ou l'utilisateur n'est pas actif, retourne 404
        if ($service->statut !== ServiceStatusState::PUBLIE || $service->user->status !== UserStatusState::ACTIF) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        /**
         * Recupere un service specifique publie avec :
         * - leur utilisateur actif
         * - tous ses fichiers
         * - son fichier principale
         * - toutes ses categories et competences (enfants avec leur parent), tous actifs
         */
        $service->load(['fichiers', 'fichierPrincipale', 'categories' => fn($q) => $q->with('parent')->whereHas('parent', fn($q) => $q->where('est_active', true))->where('est_active', true), 'competences' => fn($q) => $q->with('parent')->whereHas('parent', fn($q) => $q->where('est_active', true))->where('est_active', true)]);
        // Retourne le service au format JSON avec le code HTTP 200
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['service' => new ServiceResource($service)]);
    }
    /**
     * Affiche les avis d'un service specifique
     */
    public function avis(Service $service)
    {
        // Charger l'utilisateur s'il n'est pas deja charge
        $service->load('user');
        // Si le service n'est pas publie ou l'utilisateur n'est pas actif, retourne 404
        if ($service->statut !== ServiceStatusState::PUBLIE || $service->user->status !== UserStatusState::ACTIF) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Recupere les avis du service avec le client charge
        $paginator = $service->avis()
            ->with('client')
            ->orderBy('created_at', 'desc')
            ->paginate(3);
        // Retourne les avis au format JSON avec le code HTTP 200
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
