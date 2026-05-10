<?php

namespace Database\Seeders;

use App\Models\Avis;
use App\Models\Commande;
use Illuminate\Database\Seeder;

/**
 * Seeder : cree des avis uniquement sur les commandes terminees
 */
class AvisSeeder extends Seeder
{
    public function run(): void
    {
        Commande::where('statut', 'terminee')->get()->each(function (Commande $commande) {
            Avis::updateOrCreate(
                ['commande_id' => $commande->id],
                [
                    'client_id' => $commande->client_id,
                    'freelance_id' => $commande->freelance_id,
                    'service_id' => $commande->service_id,
                    'note' => fake()->randomElement([3, 4, 4, 5, 5, 5]),
                    'commentaire' => fake()->optional(0.9)->paragraph(),
                ]
            );
        });
    }
}
