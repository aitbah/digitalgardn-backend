<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource pour le portefeuille
 */
class PortefeuilleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'solde_disponible' => $this->solde_disponible,
            'solde_en_attente' => $this->solde_en_attente,
            'solde_total' => $this->total_balance,
            'devise' => $this->devise,
            'transactions' => $this->whenLoaded('transactions', function () {
                return TransactionResource::collection($this->transactions);
            }),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'username' => $this->user->username,
                    'avatar_url' => $this->user->avatar_url,
                    'role' => $this->user->role,
                    'is_platform_owner' => $this->user->email === config('app.owner_email'),
                ];
            }),
        ];
    }
}
