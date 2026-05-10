<?php

namespace Database\Seeders;

use App\Constants\TableStates\TransactionTypeState;
use App\Constants\TableStates\UserRoleState;
use App\Models\Portefeuille;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Seeder : cree des recharges initiales avant les achats
 */
class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguard();

        Portefeuille::with('user')->get()->each(function (Portefeuille $portefeuille) {
            if ($portefeuille->user?->role === UserRoleState::ADMIN) {
                return;
            }

            $count = $portefeuille->user?->role === UserRoleState::CLIENT
                ? fake()->numberBetween(3, 7)
                : fake()->numberBetween(1, 3);

            for ($i = 0; $i < $count; $i++) {
                Transaction::create([
                    'portefeuille_id' => $portefeuille->id,
                    'commande_id' => null,
                    'type' => TransactionTypeState::RECHARGE,
                    'montant' => fake()->randomFloat(2, 500, 8000),
                    'created_at' => Carbon::now()->subDays(fake()->numberBetween(1, 180)),
                ]);
            }
        });

        Model::reguard();
    }
}
