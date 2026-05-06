<?php

namespace App\Http\Controllers\Account;

use App\Constants\PlatformConfig;
use App\Constants\TableStates\CommandeStatusState;
use App\Constants\TableStates\ServiceStatusState;
use App\Constants\TableStates\TransactionTypeState;
use App\Constants\TableStates\UserStatusState;
use App\Events\CommandeStatusUpdated;
use App\Events\ConversationCreated;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreCommandeRequest;
use App\Http\Resources\CommandeResource;
use App\Models\Commande;
use App\Models\Portefeuille;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gestion des commandes de l'utilisateur connecte
 */
class CommandeController extends Controller
{
    /**
     * Liste les commandes ou l'utilisateur connecte est client ou freelance
     */
    public function index(Request $request)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Recupere les commandes ou l'utilisateur est client ou freelance, avec filtre optionnel sur le statut
        $paginator = Commande::with(['conversation', 'client', 'freelance', 'service.fichierPrincipale'])
            ->where(function ($query) use ($user) {
                $query->where('client_id', $user->id)->orWhere('freelance_id', $user->id);
            })
            ->when($request->statut, fn($q, $v) => $q->where('statut', $v))
            ->orderByDesc('updated_at')
            ->paginate(15);
        // Retourne la liste des commandes paginee
        return ApiResponse::send(ApiCodes::SUCCESS, 200, [
            'commandes' => CommandeResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }
    /**
     * Cree une nouvelle commande pour un service public publie
     */
    public function store(StoreCommandeRequest $request)
    {
        // Recupere l'utilisateur et les donnees validees
        $user = $request->user();
        $data = $request->validated();
        // Recupere le service cible avec son proprietaire
        $service = Service::with('user')->find($data['service_id']);
        // Verifie que le service est achetable
        if (!$service || $service->statut !== ServiceStatusState::PUBLIE || $service->user?->status !== UserStatusState::ACTIF) {
            return ApiResponse::send(ApiCodes::NOT_FOUND, 404);
        }
        // Interdit l'achat de son propre service
        if ($service->user_id === $user->id) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Montant de la commande base sur le prix du service
        $montant = (float) $service->prix_base;
        // Calcul de la commission plateforme (10%) et du montant net freelance (90%)
        $commission = round($montant * PlatformConfig::COMMISSION_RATE, 2);
        $montantNet = round($montant * (1 - PlatformConfig::COMMISSION_RATE), 2);
        // Recupere le proprietaire de la plateforme par son email de config
        $owner = PlatformConfig::getOwner();
        // Execute l'achat dans une transaction DB pour garder la coherence
        $commande = DB::transaction(function () use ($user, $service, $data, $montant, $commission, $montantNet, $owner) {
            $clientPortefeuille = Portefeuille::firstOrCreate(['user_id' => $user->id]);
            $freelancePortefeuille = Portefeuille::firstOrCreate(['user_id' => $service->user_id]);
            $plateformePortefeuille = Portefeuille::firstOrCreate(['user_id' => $owner->id]);
            $clientPortefeuille = Portefeuille::whereKey($clientPortefeuille->id)->lockForUpdate()->first();
            $freelancePortefeuille = Portefeuille::whereKey($freelancePortefeuille->id)->lockForUpdate()->first();
            $plateformePortefeuille = Portefeuille::whereKey($plateformePortefeuille->id)->lockForUpdate()->first();
            // Stoppe la creation si le client n'a pas assez de solde
            if (!$clientPortefeuille || !$freelancePortefeuille || !$plateformePortefeuille || (float) $clientPortefeuille->solde_disponible < $montant) {
                return null;
            }
            // Cree la commande avec commission et montant_net
            $commande = Commande::create([
                'client_id' => $user->id,
                'freelance_id' => $service->user_id,
                'service_id' => $service->id,
                'montant' => $montant,
                'commission' => $commission,
                'montant_net' => $montantNet,
                'instructions' => $data['instructions'] ?? null,
                'date_livraison' => Carbon::now()->addDays((int) $service->delai_livraison),
            ]);
            // client : solde_disponible - montant, solde_en_attente + montant
            $clientPortefeuille->decrement('solde_disponible', $montant);
            $clientPortefeuille->increment('solde_en_attente', $montant);
            // freelance : solde_en_attente + montant_net (90%)
            $freelancePortefeuille->increment('solde_en_attente', $montantNet);
            // plateforme : solde_en_attente + commission (10%)
            $plateformePortefeuille->increment('solde_en_attente', $commission);
            // Transaction client (achat du montant total)
            $clientPortefeuille->transactions()->create([
                'commande_id' => $commande->id,
                'type' => TransactionTypeState::ACHAT,
                'montant' => $montant,
            ]);
            // Transaction plateforme (commission en attente)
            $plateformePortefeuille->transactions()->create([
                'commande_id' => $commande->id,
                'type' => TransactionTypeState::COMMISSION,
                'montant' => $commission,
            ]);
            // Cree conversation liee a la commande
            $conversation = $commande->conversation()->create([
                'sender_id' => $user->id,
                'receiver_id' => $service->user_id,
                'last_message_at' => now(),
            ]);
            // Si des instructions sont fournies, les envoie dans la conversation liee a la commande
            $conversation->messages()->create([
                'sender_id' => $user->id,
                'content' => $data['instructions'] ?? '--',
            ]);
            // Charge les relations utiles pour l'affichage
            $commande->load('conversation');
            // Retourne la commande creee
            return $commande;
        });
        // Si la creation a echoue (ex: solde insuffisant), retourne une erreur
        if (!$commande) {
            return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
        }
        // Apres validation et creation de la commande, broadcast de l'evenements
        DB::afterCommit(function () use ($commande) {
            broadcast(new ConversationCreated($commande->conversation))->toOthers();
        });
        // Retourne la commande creee
        return ApiResponse::send(ApiCodes::SUCCESS, 201, [
            'commande' => new CommandeResource($commande),
        ]);
    }
    /**
     * Met a jour le statut d'une commande
     */
    public function updateStatus(Request $request, Commande $commande)
    {
        // Recupere l'utilisateur connecte
        $user = $request->user();
        // Verifie que l'utilisateur appartient a la commande
        if ($commande->client_id !== $user->id && $commande->freelance_id !== $user->id) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Verifier que l'utilisateur connecte est vendeur ou acheteur de la commande
        $isVendeur = $user->id === $commande->freelance_id;
        // Valide le nouveau statut selon le role
        $targetStatuses = $isVendeur ? CommandeStatusState::freelanceTargetStatuses() : CommandeStatusState::clientTargetStatuses();
        // Valide que le statut cible est dans les transitions autorisees pour le statut actuel
        $data = $request->validate([
            'statut' => ['required', 'in:' . implode(',', $targetStatuses)],
        ]);
        // Verifie que la transition est autorisee pour le role de l'utilisateur
        $transitions = $isVendeur ? CommandeStatusState::freelanceTransitions() : CommandeStatusState::clientTransitions();
        // Recupere les statuts cibles autorises pour le statut actuel
        $autorises = $transitions[$commande->statut] ?? [];
        if (!in_array($data['statut'], $autorises)) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Transfert de soldes + mise a jour statut dans une transaction DB
        return DB::transaction(function () use ($commande, $data) {
            // Si en_revision, incrementer le compteur
            if ($data['statut'] === CommandeStatusState::EN_REVISION) {
                // Verifie que le nombre de revisions n'est pas depasse
                if ($commande->revisions_utilisees >= $commande->service->revisions) {
                    return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
                }
                $commande->increment('revisions_utilisees');
            }
            // Met a jour le statut de la commande
            $commande->statut = $data['statut'];
            $commande->save();
            // Effectue les operations de debloquage ou remboursement selon le nouveau statut
            match ($data['statut']) {
                CommandeStatusState::TERMINEE => $this->debloquer($commande),
                CommandeStatusState::ANNULEE => $this->rembourser($commande),
                default => null,
            };
            // Broadcast
            broadcast(new CommandeStatusUpdated($commande))->toOthers();
            // Retourne la commande mise a jour
            return ApiResponse::send(ApiCodes::SUCCESS, 200, [
                'commande' => new CommandeResource($commande),
            ]);
        });
    }
    /**
     * Debloque les fonds apres terminee
     *
     * lors de terminee :
     * client.solde_en_attente      - montant
     * freelance.solde_en_attente   - montant_net
     * freelance.solde_disponible   + montant_net
     * plateforme.solde_en_attente  - commission
     * plateforme.solde_disponible  + commission
     */
    private function debloquer(Commande $commande): void
    {
        $montant = (float) $commande->montant;
        $montantNet = (float) $commande->montant_net;
        $commission = (float) $commande->commission;
        // Recupere l'id du portefeuille plateforme
        $owner = PlatformConfig::getOwner();
        // Retire du solde_en_attente du client
        Portefeuille::where('user_id', $commande->client_id)->decrement('solde_en_attente', $montant);
        // Retire du solde_en_attente du freelance et credite son solde_disponible
        Portefeuille::where('user_id', $commande->freelance_id)->decrement('solde_en_attente', $montantNet);
        Portefeuille::where('user_id', $commande->freelance_id)->increment('solde_disponible', $montantNet);
        // Retire du solde_en_attente plateforme et credite son solde_disponible
        Portefeuille::where('user_id', $owner->id)->decrement('solde_en_attente', $commission);
        Portefeuille::where('user_id', $owner->id)->increment('solde_disponible', $commission);
        // Enregistre la transaction de gain pour le freelance
        Transaction::create([
            'portefeuille_id' => Portefeuille::where('user_id', $commande->freelance_id)->value('id'),
            'commande_id' => $commande->id,
            'type' => TransactionTypeState::GAIN,
            'montant' => $montantNet,
        ]);
        // Incremente le nombre de ventes pour le service via sa relation
        $commande->service()->increment('ventes');
    }
    /**
     * Rembourse le client apres annulee
     *
     * lors de annulee :
     * client.solde_en_attente      - montant
     * client.solde_disponible      + montant
     * freelance.solde_en_attente   - montant_net
     * plateforme.solde_en_attente  - commission
     */
    private function rembourser(Commande $commande): void
    {
        $montant = (float) $commande->montant;
        $montantNet = (float) $commande->montant_net;
        $commission = (float) $commande->commission;
        // Recupere l'id du portefeuille plateforme
        $owner = PlatformConfig::getOwner();
        // Retire du solde_en_attente du freelance (sans versement)
        Portefeuille::where('user_id', $commande->freelance_id)->decrement('solde_en_attente', $montantNet);
        // Retire du solde_en_attente de la plateforme (sans versement)
        Portefeuille::where('user_id', $owner->id)->decrement('solde_en_attente', $commission);
        // Rembourse le client : retire de en_attente et credite disponible
        Portefeuille::where('user_id', $commande->client_id)->decrement('solde_en_attente', $montant);
        Portefeuille::where('user_id', $commande->client_id)->increment('solde_disponible', $montant);
        // Enregistre la transaction de remboursement pour le client
        Transaction::create([
            'portefeuille_id' => Portefeuille::where('user_id', $commande->client_id)->value('id'),
            'commande_id' => $commande->id,
            'type' => TransactionTypeState::REMBOURSEMENT,
            'montant' => $montant,
        ]);
    }
}
