<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Resource pour l'affichage des meilleurs freelances dans la page d'accueil
 */
class TopFreelancerResource extends FreelancerResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'services_count' => (int) ($this->services_count ?? 0),
            'total_avis' => (int) ($this->total_avis ?? 0),
            'note_moyenne' => $this->note_moyenne !== null ? round((float) $this->note_moyenne, 1) : null,
        ]);
    }
}
