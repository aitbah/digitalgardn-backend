<?php

namespace App\Http\Controllers\Public\Catalog;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\LangueResource;
use App\Models\Langue;
use Illuminate\Http\Request;

/**
 * Gerer les langues publiques
 */
class LangueController extends Controller
{
    /**
     * Liste toutes les langues
     */
    public function index(Request $request)
    {
        $query = Langue::query()
            ->when($request->search, fn($q, $v) => $q->where('nom', 'like', "%{$v}%"))
            ->orderBy('nom');

        // Si limit est present, retourner un nombre limite sans pagination
        if ($request->limit) {
            $langues = $query->limit((int) $request->limit)->get();
            return ApiResponse::send(ApiCodes::SUCCESS, 200, [
                'langues' => LangueResource::collection($langues),
            ]);
        }

        // Sinon paginer normalement
        $paginator = $query->paginate(15);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'langues' => LangueResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    /**
     * Affiche une langue specifique
     */
    public function show(Langue $langue)
    {
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['langue' => new LangueResource($langue)]);
    }
}
