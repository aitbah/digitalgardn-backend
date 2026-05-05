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
        $users = User::all();
        foreach ($users as $user) {
            Portefeuille::factory()->create(['user_id' => $user->id]);
        }
    }
}
