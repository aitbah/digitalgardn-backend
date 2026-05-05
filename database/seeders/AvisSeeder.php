<?php

namespace Database\Seeders;

use App\Models\Avis;
use App\Models\Commande;
use Illuminate\Database\Seeder;

/**
 * Seeder : cree des avis sur les commandes terminees
 */
class AvisSeeder extends Seeder
{
    public function run(): void
    {
        $commandes = Commande::where('statut', 'terminee')->get();

        foreach ($commandes as $commande) {
            // Certaines commandes terminees n'ont pas d'avis
            if (rand(0, 10) < 3) {
                continue;
            }
            Avis::factory()->create([
                'commande_id' => $commande->id,
                'client_id' => $commande->client_id,
                'freelance_id' => $commande->freelance_id,
                'service_id' => $commande->service_id,
            ]);
        }
    }
}
