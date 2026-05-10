<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource pour une transaction du portefeuille
 */
class TransactionResource extends JsonResource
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
            'type' => $this->type,
            'montant' => $this->montant,
            'created_at' => $this->created_at,
            'user' => $this->whenLoaded('portefeuille', function () {
                $user = $this->portefeuille->user;
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'avatar_url' => $user->avatar_url,
                    'role' => $user->role,
                    'is_platform_owner' => $user->email === config('app.owner_email'),
                ];
            }),
        ];
    }
}
