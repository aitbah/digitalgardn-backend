<?php

namespace Database\Seeders;

use App\Models\Commande;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Portefeuille;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Seeder : cree des commandes entre clients et freelances, avec conversations, messages et transactions associees
 * Les dates sont reparties sur les 6 derniers mois pour alimenter les graphiques
 */
class CommandeSeeder extends Seeder
{
    public function run(): void
    {
        // Desactiver la protection de masse pour pouvoir ecrire les timestamps
        Model::unguard();

        $clients = User::where('role', 'client')->get();
        $freelances = User::where('role', 'freelance')->get();
        $aitbah = User::where('username', 'aitbah')->first();

        if ($clients->isEmpty() || $freelances->isEmpty()) {
            Model::reguard();
            return;
        }

        // Pre-charger les portefeuilles pour eviter les N+1
        $portefeuilles = Portefeuille::all()->keyBy('user_id');

        // 30 commandes dediees pour aitbah pour garantir la pagination (>15 par page)
        if ($aitbah) {
            for ($i = 0; $i < 30; $i++) {
                $client = $clients->random();
                $service = Service::where('user_id', $aitbah->id)->inRandomOrder()->first();
                if (!$service) {
                    continue;
                }
                $createdAt = Carbon::now()->subMonths(rand(0, 5))->subDays(rand(0, 29));
                $montant = $service->prix ?? fake()->randomFloat(2, 50, 5000);
                $commande = Commande::factory()->create([
                    'client_id' => $client->id,
                    'freelance_id' => $aitbah->id,
                    'service_id' => $service->id,
                    'montant' => $montant,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $this->creerConversationEtMessages($commande, $client, $aitbah, $createdAt);
                $this->creerTransactions($commande, $portefeuilles, $montant);
            }
        }

        // 500 commandes aleatoires reparties sur 6 mois
        for ($i = 0; $i < 500; $i++) {
            $client = $clients->random();
            $freelance = $freelances->random();
            $service = Service::where('user_id', $freelance->id)->inRandomOrder()->first();
            if (!$service) {
                continue;
            }
            $createdAt = Carbon::now()->subMonths(rand(0, 5))->subDays(rand(0, 29));
            $montant = $service->prix ?? fake()->randomFloat(2, 50, 5000);
            $commande = Commande::factory()->create([
                'client_id' => $client->id,
                'freelance_id' => $freelance->id,
                'service_id' => $service->id,
                'montant' => $montant,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $this->creerConversationEtMessages($commande, $client, $freelance, $createdAt);
            $this->creerTransactions($commande, $portefeuilles, $montant);
        }

        Model::reguard();
    }

    /**
     * Cree une conversation liee a la commande avec quelques messages d'echange
     */
    private function creerConversationEtMessages(Commande $commande, User $client, User $freelance, Carbon $createdAt): void
    {
        $conversation = Conversation::create([
            'sender_id' => $client->id,
            'receiver_id' => $freelance->id,
            'commande_id' => $commande->id,
            'last_message_at' => $createdAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        // Echange de 2 a 5 messages alternes entre client et freelance
        $msgTime = $createdAt->copy();
        $count = rand(2, 5);
        for ($j = 0; $j < $count; $j++) {
            $sender = $j % 2 === 0 ? $client : $freelance;
            $msgTime = $msgTime->copy()->addMinutes(rand(5, 120));
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'content' => fake()->sentence(),
                'created_at' => $msgTime,
                'updated_at' => $msgTime,
            ]);
        }

        // Mettre a jour last_message_at avec la date du dernier message
        $conversation->update(['last_message_at' => $msgTime]);
    }

    /**
     * Cree les transactions associees a la commande selon son statut
     */
    private function creerTransactions(Commande $commande, $portefeuilles, float $montant): void
    {
        $clientPortefeuille = $portefeuilles->get($commande->client_id);
        $freelancePortefeuille = $portefeuilles->get($commande->freelance_id);

        if ($commande->statut === 'terminee') {
            if ($clientPortefeuille) {
                Transaction::create([
                    'portefeuille_id' => $clientPortefeuille->id,
                    'commande_id' => $commande->id,
                    'type' => 'achat',
                    'montant' => $montant,
                    'created_at' => $commande->created_at,
                ]);
            }
            if ($freelancePortefeuille) {
                Transaction::create([
                    'portefeuille_id' => $freelancePortefeuille->id,
                    'commande_id' => $commande->id,
                    'type' => 'gain',
                    'montant' => $montant,
                    'created_at' => $commande->created_at,
                ]);
            }
        } elseif ($commande->statut === 'annulee') {
            if ($clientPortefeuille) {
                Transaction::create([
                    'portefeuille_id' => $clientPortefeuille->id,
                    'commande_id' => $commande->id,
                    'type' => 'remboursement',
                    'montant' => $montant,
                    'created_at' => $commande->created_at,
                ]);
            }
        }
    }
}
