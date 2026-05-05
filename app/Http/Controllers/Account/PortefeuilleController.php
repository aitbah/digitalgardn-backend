<?php

namespace App\Http\Controllers\Account;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\RechargePortefeuilleRequest;
use App\Http\Resources\PortefeuilleResource;
use App\Http\Resources\TransactionResource;
use App\Models\Portefeuille;
use App\Constants\TableStates\TransactionTypeState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gestion du portefeuille de l'utilisateur connecte
 */
class PortefeuilleController extends Controller
{
    /**
     * Retourne le portefeuille de l'utilisateur avec son historique de transactions
     */
    public function show(Request $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Recupere ou cree le portefeuille de l'utilisateur avec les 10 dernieres transactions
        $portefeuille = Portefeuille::firstOrCreate(['user_id' => $user->id]);
        $portefeuille->setRelation(
            'transactions',
            $portefeuille->transactions()->orderBy('created_at', 'desc')->limit(10)->get()
        );
        // Retourne le portefeuille avec les transactions incluses
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['portefeuille' => new PortefeuilleResource($portefeuille)]);
    }
    /**
     * Retourne l'historique des transactions du portefeuille de l'utilisateur
     */
    public function transactions(Request $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Recupere ou cree le portefeuille de l'utilisateur
        $portefeuille = Portefeuille::firstOrCreate(['user_id' => $user->id]);
        // Recupere les transactions avec filtre optionnel sur le type
        $paginator = $portefeuille->transactions()
            ->when($request->type, fn($q, $v) => $q->where('type', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        // Retourne les transactions paginee
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'transactions' => TransactionResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
                'per_page'     => $paginator->perPage(),
            ],
        ]);
    }
    /**
     * Recharge le portefeuille de l'utilisateur d'un montant donne (simulation)
     */
    public function recharge(RechargePortefeuilleRequest $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Recupere le montant valide
        $montant = $request->validated('montant');
        // Utilise une transaction DB pour garantir l'integrite des donnees
        $portefeuille = DB::transaction(function () use ($user, $montant) {
            // Recupere ou cree le portefeuille
            $portefeuille = Portefeuille::firstOrCreate(['user_id' => $user->id]);
            // Incremente le solde disponible
            $portefeuille->increment('solde_disponible', $montant);
            // Cree la transaction de recharge
            $portefeuille->transactions()->create([
                'type' => TransactionTypeState::RECHARGE,
                'montant' => $montant,
            ]);
            return $portefeuille;
        });
        // Retourne le portefeuille les transactions sont preparees dans la resource
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['portefeuille' => new PortefeuilleResource($portefeuille)]);
    }
}
