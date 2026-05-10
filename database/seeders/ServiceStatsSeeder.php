<?php

namespace Database\Seeders;

use App\Constants\TableStates\CommandeStatusState;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Recalcule les statistiques denormalisees des services depuis les tables sources.
 */
class ServiceStatsSeeder extends Seeder
{
    public function run(): void
    {
        Service::withoutEvents(function () {
            Service::withCount([
                'commandes as ventes_calculees' => fn($query) => $query->whereIn('statut', [
                    CommandeStatusState::LIVREE,
                    CommandeStatusState::TERMINEE,
                ]),
                'avis as nombre_avis_calcule',
            ])
                ->withAvg('avis as note_moyenne_calculee', 'note')
                ->get()
                ->each(function (Service $service) {
                    $service->forceFill([
                        'ventes' => (int) $service->ventes_calculees,
                        'nombre_avis' => (int) $service->nombre_avis_calcule,
                        'note_moyenne' => round((float) ($service->note_moyenne_calculee ?? 0), 2),
                    ])->save();
                });
        });
    }
}
