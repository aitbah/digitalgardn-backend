<?php

namespace Database\Seeders;

use App\Constants\TableStates\TransactionTypeState;
use App\Constants\TableStates\UserRoleState;
use App\Models\Portefeuille;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Seeder : cree des transactions de recharge pour les portefeuilles
 * Les dates sont reparties sur les 6 derniers mois
 */
class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguard();
        $portefeuilles = Portefeuille::with('user')->get();
        // Recuperer le portefeuille d'aitbah pour lui donner plus de recharges
        $aitbahUserId = User::where('username', 'aitbah')->value('id');
        foreach ($portefeuilles as $portefeuille) {
            $isAdminOwner =
                $portefeuille->user?->role === UserRoleState::ADMIN
                && $portefeuille->user?->email === config('app.owner_email');

            // L'admin proprietaire ne recoit pas de transactions de recharge seed
            if ($isAdminOwner) {
                continue;
            }

            // Aitbah recoit 20 recharges pour garantir la pagination sur ses transactions
            $count = ($portefeuille->user_id === $aitbahUserId) ? 20 : rand(2, 6);
            for ($i = 0; $i < $count; $i++) {
                $createdAt = Carbon::now()->subMonths(rand(0, 5))->subDays(rand(0, 29));
                Transaction::create([
                    'portefeuille_id' => $portefeuille->id,
                    'commande_id' => null,
                    'type' => TransactionTypeState::RECHARGE,
                    'montant' => fake()->randomFloat(2, 100, 3000),
                    'created_at' => $createdAt,
                ]);
            }
        }
        Model::reguard();
    }
}
