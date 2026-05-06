<?php

namespace Database\Seeders;

use App\Constants\TableStates\UserRoleState;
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
            // L'admin proprietaire de la plateforme commence sans solde de recharge utilisateur
            if ($user->role === UserRoleState::ADMIN && $user->email === config('app.owner_email')) {
                Portefeuille::create([
                    'user_id' => $user->id,
                    'solde_disponible' => 0,
                    'solde_en_attente' => 0,
                    'devise' => 'MAD',
                ]);
                continue;
            }

            Portefeuille::factory()->create(['user_id' => $user->id]);
        }
    }
}
