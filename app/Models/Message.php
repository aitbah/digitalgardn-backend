<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model : Message
 * Table : messages
 */
class Message extends Model
{
    use HasFactory;
    // Champs pouvant etre remplis en masse
    protected $fillable = ['conversation_id', 'sender_id', 'content', 'fichier', 'fichier_nom', 'read_at'];
    // Attributs calcules ajoutes automatiquement a chaque serialisation
    protected $appends = ['fichier_url'];
    /**
     * Casts automatiques
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
    /**
     * Accesseur : construit l'URL publique complete a partir du chemin stocke
     * Retourne null si aucun fichier n'est joint au message
     */
    public function getFichierUrlAttribute(): ?string
    {
        if (!$this->fichier)
            return null;
        // Construire l'URL via asset (http://localhost/storage/messages/...)
        return asset('storage/' . $this->fichier);
    }
    /**
     * Relation : un message appartient a une conversation
     */
    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }
    /**
     * Relation : auteur du message
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
