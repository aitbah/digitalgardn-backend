<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;

/**
 * Gestion des transactions (espace admin)
 */
class AdminTransactionController extends Controller
{
    /**
     * Liste de toutes les transactions avec le proprietaire du portefeuille
     */
    public function index()
    {
        // Recupere toutes les transactions avec le portefeuille et son utilisateur
        $transactions = Transaction::with('portefeuille.user')
            ->orderBy('created_at', 'desc')
            ->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'transactions' => TransactionResource::collection($transactions),
        ]);
    }
}
