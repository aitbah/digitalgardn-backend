<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Resource pour l'affichage admin d'un freelance (inclut status et role)
 */
class AdminFreelancerResource extends FreelancerResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'status' => $this->status,
            'role' => $this->role,
        ]);
    }
}
