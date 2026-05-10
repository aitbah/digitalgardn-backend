<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Models\Avis;
use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Gestion des avis (espace admin)
 */
class AdminAvisController extends Controller
{
    /**
     * Liste de tous les avis avec client, freelance et service
     */
    public function index(Request $request)
    {
        // Recupere tous les avis avec les relations necessaires
        $paginator = Avis::with(['client', 'freelance', 'service.fichierPrincipale'])
            ->when($request->search, fn($q, $v) => $q->where('commentaire', 'like', "%{$v}%"))
            ->when($request->note, fn($q, $v) => $q->where('note', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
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
     * Supprime un avis
     */
    public function destroy(Avis $avis)
    {
        $serviceId = $avis->service_id;
        // Supprime l'avis de la base de donnees
        $avis->delete();
        // Met a jour les statistiques d'avis du service
        $this->refreshServiceAvisStats($serviceId);
        // Retourne une reponse de succes sans contenu
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
    /**
     * Recalcule la note moyenne et le nombre d'avis d'un service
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
