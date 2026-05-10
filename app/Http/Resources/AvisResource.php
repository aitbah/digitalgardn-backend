<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AvisResource extends JsonResource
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
            'note' => $this->note,
            'commentaire' => $this->commentaire,
            'client' => $this->whenLoaded('client', function () {
                return [
                    'id' => $this->client->id,
                    'name' => $this->client->name,
                    'username' => $this->client->username,
                    'avatar_url' => $this->client->avatar_url,
                    'role' => $this->client->role,
                ];
            }),
            'freelance' => $this->whenLoaded('freelance', function () {
                return [
                    'id' => $this->freelance->id,
                    'name' => $this->freelance->name,
                    'username' => $this->freelance->username,
                    'avatar_url' => $this->freelance->avatar_url,
                    'role' => $this->freelance->role,
                ];
            }),
            'service' => $this->whenLoaded('service', function () {
                return [
                    'id' => $this->service->id,
                    'titre' => $this->service->titre,
                    'description' => $this->service->description,
                    'slug' => $this->service->slug,
                    'fichierPrincipale' => $this->service->fichierPrincipale ? [
                        'chemin_url' => $this->service->fichierPrincipale->chemin_url,
                    ] : null,
                ];
            }),
            'created_at' => $this->created_at,
        ];
    }
}
