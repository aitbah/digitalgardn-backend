<?php

namespace Database\Seeders;

use App\Constants\PlatformConfig;
use App\Constants\TableStates\CommandeStatusState;
use App\Constants\TableStates\TransactionTypeState;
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
 * Seeder : cree des commandes coherentes a partir de services existants
 */
class CommandeSeeder extends Seeder
{
    private const MAX_CONVERSATIONS_PER_USER = 5;

    public function run(): void
    {
        Model::unguard();

        $clients = User::where('role', 'client')->where('status', 'actif')->get();
        $services = Service::with('user')
            ->where('statut', 'publie')
            ->whereHas('user', fn($query) => $query->where('status', 'actif'))
            ->get();
        $owner = PlatformConfig::getOwner();

        if ($clients->isEmpty() || $services->isEmpty() || !$owner) {
            Model::reguard();
            return;
        }

        $portefeuilles = Portefeuille::all()->keyBy('user_id');
        $conversationCounts = $this->existingConversationCounts();
        $index = 0;

        foreach ($services as $service) {
            $completedOrders = $service->user?->username === 'aitbah'
                ? fake()->numberBetween(3, 5)
                : fake()->numberBetween(1, 3);

            for ($i = 0; $i < $completedOrders; $i++) {
                $client = $clients->where('id', '!=', $service->user_id)->random();
                $this->createCommande($client, $service, $index, $portefeuilles, $owner->id, $conversationCounts, CommandeStatusState::TERMINEE);
                $index++;
            }
        }

        for ($i = 0; $i < min(25, $services->count()); $i++) {
            $service = $services[$i % $services->count()];
            $client = $clients->where('id', '!=', $service->user_id)->random();

            $this->createCommande($client, $service, $index, $portefeuilles, $owner->id, $conversationCounts);
            $index++;
        }

        $this->refreshPortefeuilles();

        Model::reguard();
    }

    private function createCommande(User $client, Service $service, int $index, $portefeuilles, int $ownerId, array &$conversationCounts, ?string $forcedStatut = null): void
    {
        $statut = $forcedStatut ?? $this->statutFor($index);
        $createdAt = in_array($statut, [CommandeStatusState::LIVREE, CommandeStatusState::TERMINEE], true)
            ? Carbon::now()->subDays(fake()->numberBetween((int) $service->delai_livraison + 2, 180))
            : Carbon::now()->subDays(fake()->numberBetween(1, 60));
        $montant = (float) $service->prix_base;
        $commission = round($montant * PlatformConfig::COMMISSION_RATE, 2);
        $montantNet = round($montant - $commission, 2);
        $dateLivraison = in_array($statut, [CommandeStatusState::EN_ATTENTE, CommandeStatusState::ANNULEE], true)
            ? null
            : $createdAt->copy()->addDays((int) $service->delai_livraison);
        $createdTimestamp = $this->validMysqlTimestamp($createdAt);
        $updatedTimestamp = $this->validMysqlTimestamp($dateLivraison ?? $createdAt);

        $commande = Commande::create([
            'client_id' => $client->id,
            'freelance_id' => $service->user_id,
            'service_id' => $service->id,
            'montant' => $montant,
            'commission' => $commission,
            'montant_net' => $montantNet,
            'statut' => $statut,
            'instructions' => fake()->optional(0.85)->paragraph(),
            'revisions_utilisees' => in_array($statut, [CommandeStatusState::EN_REVISION, CommandeStatusState::TERMINEE], true)
                ? fake()->numberBetween(0, (int) $service->revisions)
                : 0,
            'date_livraison' => $dateLivraison,
            'created_at' => $createdTimestamp,
            'updated_at' => $updatedTimestamp,
        ]);

        if ($this->canCreateConversation($conversationCounts, $client->id, $service->user_id)) {
            $this->createConversation($commande, $client, $service->user, $createdAt, $statut);
            $conversationCounts[$client->id] = ($conversationCounts[$client->id] ?? 0) + 1;
            $conversationCounts[$service->user_id] = ($conversationCounts[$service->user_id] ?? 0) + 1;
        }

        $this->createTransactions($commande, $statut, $portefeuilles, $ownerId);
    }

    private function canCreateConversation(array $conversationCounts, int $clientId, int $freelanceId): bool
    {
        return ($conversationCounts[$clientId] ?? 0) < self::MAX_CONVERSATIONS_PER_USER
            && ($conversationCounts[$freelanceId] ?? 0) < self::MAX_CONVERSATIONS_PER_USER;
    }

    private function existingConversationCounts(): array
    {
        $counts = [];

        Conversation::query()
            ->selectRaw('sender_id as user_id, COUNT(*) as total')
            ->groupBy('sender_id')
            ->pluck('total', 'user_id')
            ->each(function ($total, $userId) use (&$counts) {
                $counts[(int) $userId] = ($counts[(int) $userId] ?? 0) + (int) $total;
            });

        Conversation::query()
            ->selectRaw('receiver_id as user_id, COUNT(*) as total')
            ->groupBy('receiver_id')
            ->pluck('total', 'user_id')
            ->each(function ($total, $userId) use (&$counts) {
                $counts[(int) $userId] = ($counts[(int) $userId] ?? 0) + (int) $total;
            });

        return $counts;
    }

    private function statutFor(int $index): string
    {
        if ($index < 130) {
            return CommandeStatusState::TERMINEE;
        }

        return match (true) {
            $index % 18 === 0 => CommandeStatusState::ANNULEE,
            $index % 11 === 0 => CommandeStatusState::EN_REVISION,
            $index % 7 === 0 => CommandeStatusState::LIVREE,
            $index % 5 === 0 => CommandeStatusState::EN_COURS,
            $index % 4 === 0 => CommandeStatusState::EN_ATTENTE,
            default => CommandeStatusState::TERMINEE,
        };
    }

    private function createConversation(Commande $commande, User $client, User $freelance, Carbon $createdAt, string $statut): void
    {
        $conversation = Conversation::create([
            'sender_id' => $client->id,
            'receiver_id' => $freelance->id,
            'commande_id' => $commande->id,
            'last_message_at' => $this->validMysqlTimestamp($createdAt),
            'created_at' => $this->validMysqlTimestamp($createdAt),
            'updated_at' => $this->validMysqlTimestamp($createdAt),
        ]);

        $messages = fake()->numberBetween(2, 6);
        $messageTime = $createdAt->copy();

        for ($i = 0; $i < $messages; $i++) {
            $messageTime = $messageTime->copy()->addMinutes(fake()->numberBetween(10, 180));
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $i % 2 === 0 ? $client->id : $freelance->id,
                'content' => fake()->paragraph(),
                'read_at' => fake()->boolean(75)
                    ? $this->validMysqlTimestamp($messageTime->copy()->addMinutes(fake()->numberBetween(5, 60)))
                    : null,
                'created_at' => $this->validMysqlTimestamp($messageTime),
                'updated_at' => $this->validMysqlTimestamp($messageTime),
            ]);
        }

        if ($statut === CommandeStatusState::LIVREE || $statut === CommandeStatusState::TERMINEE) {
            $messageTime = $messageTime->copy()->addHours(2);
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $freelance->id,
                'content' => 'La livraison est disponible. Merci de me dire si vous souhaitez des ajustements.',
                'read_at' => $this->validMysqlTimestamp($messageTime->copy()->addMinutes(20)),
                'created_at' => $this->validMysqlTimestamp($messageTime),
                'updated_at' => $this->validMysqlTimestamp($messageTime),
            ]);
        }

        $conversation->update(['last_message_at' => $this->validMysqlTimestamp($messageTime)]);
    }

    private function validMysqlTimestamp(?Carbon $date): ?Carbon
    {
        if (!$date) {
            return null;
        }

        if ($date->isSameDay(Carbon::create(2026, 3, 22)) && (int) $date->format('H') === 2) {
            return $date->copy()->addHour();
        }

        return $date;
    }

    private function createTransactions(Commande $commande, string $statut, $portefeuilles, int $ownerId): void
    {
        $clientPortefeuille = $portefeuilles->get($commande->client_id);
        $freelancePortefeuille = $portefeuilles->get($commande->freelance_id);
        $ownerPortefeuille = $portefeuilles->get($ownerId);

        if ($clientPortefeuille) {
            Transaction::create([
                'portefeuille_id' => $clientPortefeuille->id,
                'commande_id' => $commande->id,
                'type' => TransactionTypeState::ACHAT,
                'montant' => $commande->montant,
                'created_at' => $this->validMysqlTimestamp($commande->created_at),
            ]);
        }

        if ($statut === CommandeStatusState::ANNULEE && $clientPortefeuille) {
            Transaction::create([
                'portefeuille_id' => $clientPortefeuille->id,
                'commande_id' => $commande->id,
                'type' => TransactionTypeState::REMBOURSEMENT,
                'montant' => $commande->montant,
                'created_at' => $this->validMysqlTimestamp($commande->updated_at),
            ]);

            return;
        }

        if ($statut === CommandeStatusState::TERMINEE && $freelancePortefeuille) {
            Transaction::create([
                'portefeuille_id' => $freelancePortefeuille->id,
                'commande_id' => $commande->id,
                'type' => TransactionTypeState::GAIN,
                'montant' => $commande->montant_net,
                'created_at' => $this->validMysqlTimestamp($commande->updated_at),
            ]);
        }

        if ($statut === CommandeStatusState::TERMINEE && $ownerPortefeuille) {
            Transaction::create([
                'portefeuille_id' => $ownerPortefeuille->id,
                'commande_id' => $commande->id,
                'type' => TransactionTypeState::COMMISSION,
                'montant' => $commande->commission,
                'created_at' => $this->validMysqlTimestamp($commande->updated_at),
            ]);
        }
    }

    private function refreshPortefeuilles(): void
    {
        Portefeuille::with('transactions')->get()->each(function (Portefeuille $portefeuille) {
            $solde = 0;

            foreach ($portefeuille->transactions as $transaction) {
                $montant = (float) $transaction->montant;
                $solde += match ($transaction->type) {
                    TransactionTypeState::ACHAT => -$montant,
                    default => $montant,
                };
            }

            $portefeuille->update([
                'solde_disponible' => round(max(0, $solde), 2),
                'solde_en_attente' => 0,
            ]);
        });
    }
}
