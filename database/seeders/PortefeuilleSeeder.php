<?php

namespace Database\Seeders;

use App\Models\Portefeuille;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder : cree un portefeuille pour chaque utilisateur
 */
class PortefeuilleSeeder extends Seeder
{
    public function run(): void
    {
        User::all()->each(function (User $user) {
            Portefeuille::create([
                'user_id' => $user->id,
                'solde_disponible' => 0,
                'solde_en_attente' => 0,
                'devise' => 'MAD',
            ]);
        });
    }
}
