<?php

namespace App\Http\Controllers\Messages;

use App\Events\ConversationCreated;
use App\Events\MessageSent;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messages\StoreMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gestion des messages d'une conversation
 */
class MessageController extends Controller
{
    /**
     * Liste les messages d'une conversation donnee
     */
    public function index(Request $request, Conversation $conversation)
    {
        // Recuperer l'utilisateur connecte
        $user = $request->user();
        // Verifier que l'utilisateur fait partie de la conversation
        if (!$this->isConversationParticipant($user->id, $conversation)) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Marquer comme lus les messages recus non encore lus
        $conversation
            ->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        // Recuperer les messages avec l'auteur de chaque message
        $messages = $conversation->messages()->with('sender')->get();
        // Retourner la liste des messages
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['messages' => MessageResource::collection($messages)]);
    }
    /**
     * Envoie un nouveau message dans une conversation
     */
    public function store(StoreMessageRequest $request, Conversation $conversation)
    {
        // Recuperer l'utilisateur connecte
        $user = $request->user();
        // Verifier que l'utilisateur fait partie de la conversation
        if (!$this->isConversationParticipant($user->id, $conversation)) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Determiner si ce message sera le premier de la conversation
        $isFirstMessage = !$conversation->messages()->exists();
        // Creer le message et mettre a jour la date du dernier message
        $message = DB::transaction(function () use ($request, $conversation, $user) {
            // Stocker le fichier joint si present et recuperer son URL publique
            $fichier = null;
            $fichierNom = null;
            if ($request->hasFile('fichier')) {
                // Sauvegarder dans storage/app/public/messages, retourne le chemin relatif
                $fichier = $request->file('fichier')->store('messages', 'public');
                // Conserver le nom original pour l'affichage et le telechargement
                $fichierNom = $request->file('fichier')->getClientOriginalName();
            }
            // Creer le message avec contenu texte et/ou fichier joint
            $message = $conversation->messages()->create([
                'sender_id' => $user->id,
                'content' => $request->validated('content'),
                // Chemin relatif stocke en base, l'URL est construite par l'accesseur du model
                'fichier' => $fichier,
                'fichier_nom' => $fichierNom,
            ]);
            // Mettre a jour la date du dernier message de la conversation
            $conversation->update([
                'last_message_at' => now(),
            ]);
            return $message;
        });
        // Si la creation du message a echoue, retourner une erreur
        if (!$message) {
            return ApiResponse::send(ApiCodes::BAD_REQUEST, 400);
        }
        // Diffuser la creation de la conversation si c'est le premier message et que la conversation n'avait pas encore ete diffusee
        DB::afterCommit(function () use ($conversation, $isFirstMessage, $message) {
            // Si la conversation devient visible pour la premiere fois, diffuser l'evenement correspondant
            if ($isFirstMessage) {
                broadcast(new ConversationCreated($conversation))->toOthers();
            }
            // Broadcast du message aux deux participants de la conversation
            broadcast(new MessageSent($message))->toOthers();
        });
        // Retourner le message cree
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['message' => new MessageResource($message)]);
    }
    /**
     * Verifie si l'utilisateur appartient a la conversation
     */
    private function isConversationParticipant(int $userId, Conversation $conversation): bool
    {
        return $conversation->sender_id === $userId || $conversation->receiver_id === $userId;
    }
}
