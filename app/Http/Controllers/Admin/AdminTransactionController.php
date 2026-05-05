<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\Request;

/**
 * Gestion des transactions (espace admin)
 */
class AdminTransactionController extends Controller
{
    /**
     * Liste de toutes les transactions avec le proprietaire du portefeuille
     */
    public function index(Request $request)
    {
        $paginator = Transaction::with('portefeuille.user')
            ->when($request->search, fn($q, $v) => $q->whereHas('portefeuille.user', fn($q) => $q->where('name', 'like', "%{$v}%")->orWhere('username', 'like', "%{$v}%")))
            ->when($request->type, fn($q, $v) => $q->where('type', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'transactions' => TransactionResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
}
