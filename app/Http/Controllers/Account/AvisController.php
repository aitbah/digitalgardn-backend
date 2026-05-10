<?php

namespace App\Http\Controllers\Account;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAvisRequest;
use App\Http\Resources\AvisResource;
use App\Models\Avis;
use App\Models\Commande;
use App\Models\Service;
use App\Constants\TableStates\CommandeStatusState;
use Illuminate\Http\Request;

/**
 * Gestion des avis laisses par les clients sur les commandes terminees
 */
class AvisController extends Controller
{
    /**
     * Liste les avis recus par le freelance connecte avec pagination
     */
    public function index(Request $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Recupere les avis recus par le freelance
        $paginator = $user->avis()
            ->with(['client', 'service.fichierPrincipale'])
            ->when($request->search, function ($query, $value) {
                $query->where(function ($query) use ($value) {
                    $query
                        ->where('commentaire', 'like', "%{$value}%")
                        ->orWhereHas('client', fn($query) => $query->where('name', 'like', "%{$value}%"))
                        ->orWhereHas('service', fn($query) => $query->where('titre', 'like', "%{$value}%"));
                });
            })
            ->when($request->note, fn($query, $value) => $query->where('note', $value))
            ->latest('created_at')
            ->paginate(10);
        // Retourne les avis avec les informations de pagination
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

    /**
     * Cree un avis pour une commande terminee
     */
    public function store(StoreAvisRequest $request, Commande $commande)
    {
        $user = $request->user();
        // Recupere les donnees validees
        $data = $request->validated();
        // Verifie que l'utilisateur est le client de la commande
        if ($commande->client_id !== $user->id) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Verifie que la commande est terminee
        if ($commande->statut !== CommandeStatusState::TERMINEE) {
            return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
        }
        // Verifie qu'un avis n'existe pas deja pour cette commande
        if ($commande->avis()->exists()) {
            return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
        }
        // Cree l'avis
        $avis = Avis::create([
            'commande_id' => $commande->id,
            'client_id' => $user->id,
            'freelance_id' => $commande->freelance_id,
            'service_id' => $commande->service_id,
            'note' => $data['note'],
            'commentaire' => $data['commentaire'] ?? null,
        ]);
        // Met a jour la note moyenne et le nombre d'avis du service
        $this->refreshServiceAvisStats($commande->service_id);
        // Retourne l'avis cree (charge la relation client)
        return ApiResponse::send(ApiCodes::SUCCESS, 201, ['avis' => new AvisResource($avis)]);
    }

    /**
     * Supprime un avis recu par le freelance connecte
     */
    public function destroy(Request $request, Avis $avis)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Verifie que l'avis appartient au freelance connecte
        if ($avis->freelance_id !== $user->id) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Supprime l'avis et met a jour les statistiques du service
        $serviceId = $avis->service_id;
        $avis->delete();
        $this->refreshServiceAvisStats($serviceId);
        // Retourne une reponse de succes sans contenu
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }

    /**
     * Recalcule les statistiques d'avis d'un service
     */
    private function refreshServiceAvisStats(int $serviceId): void
    {
        // Calcule la note moyenne et le nombre d'avis pour le service
        $moyenne = Avis::where('service_id', $serviceId)->avg('note');
        // Arrondi la moyenne a 2 decimales et convertit null en 0
        $nombreAvis = Avis::where('service_id', $serviceId)->count();
        // Met a jour le service avec les nouvelles statistiques
        Service::where('id', $serviceId)->update([
            'note_moyenne' => round((float) ($moyenne ?? 0), 2),
            'nombre_avis' => $nombreAvis,
        ]);
    }
}
