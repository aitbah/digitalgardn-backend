<?php

namespace App\Models;

use App\Traits\HasImageUrl;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
// use Illuminate\Contracts\Auth\MustVerifyEmail;

/**
 * Model : User
 * Table : users
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasImageUrl;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'status', 'avatar', 'derniere_activite', 'onboarding_termine'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = ['password', 'avatar'];
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // 'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'derniere_activite' => 'datetime',
            'onboarding_termine' => 'boolean',
        ];
    }
    /**
     * Relation : un utilisateur possede un seul profil
     */
    public function profil()
    {
        return $this->hasOne(Profil::class);
    }
    /**
     * Relation : un utilisateur possede plusieurs services
     */
    public function services()
    {
        return $this->hasMany(Service::class);
    }
    /**
     * Relation : un utilisateur possede un portefeuille
     */
    public function portefeuille()
    {
        return $this->hasOne(Portefeuille::class);
    }
    /**
     * Relation : un utilisateur (client) a plusieurs commandes
     */
    public function commandesAsClient()
    {
        return $this->hasMany(Commande::class, 'client_id');
    }
    /**
     * Relation : un utilisateur (freelance) a plusieurs commandes
     */
    public function commandesAsFreelance()
    {
        return $this->hasMany(Commande::class, 'freelance_id');
    }
    /**
     * Relation : un utilisateur appartient a plusieurs competences
     */
    public function competences()
    {
        return $this->belongsToMany(Competence::class)->orderBy('ordre');
    }
    /**
     * Relation : un utilisateur appartient a plusieurs langues
     */
    public function langues()
    {
        return $this->belongsToMany(Langue::class)->orderBy('nom');
    }
    /**
     * Relation : conversations initiees par l'utilisateur
     */
    public function conversationsSent()
    {
        return $this->hasMany(Conversation::class, 'sender_id');
    }
    /**
     * Relation : conversations recues par l'utilisateur
     */
    public function conversationsReceived()
    {
        return $this->hasMany(Conversation::class, 'receiver_id');
    }
    /**
     * Relation : messages envoyes par l'utilisateur
     */
    public function messagesSent()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }
    /**
     * Relation : un utilisateur possede plusieurs avis (en tant que freelance)
     */
    public function avis()
    {
        return $this->hasMany(Avis::class, 'freelance_id');
    }
    /**
     * Ajoute automatiquement l'attribut 'avatar_url' au JSON du modele
     *
     * Remarque : chaque nom inscrit dans $appends doit avoir un accessor correspondant
     * Exemple : 'test' dans $appends necessite la methode 'getTestAttribute()'
     */
    protected $appends = ['avatar_url'];
    // Accessor pour recuperer l'URL complete de l'avatar
    public function getAvatarUrlAttribute()
    {
        // Utilise la methode getImageUrl du Trait  pour generer l'URL complete
        return $this->getImageUrl('avatar', 'avatars/default.webp');
    }
    /**
     * Evenements du modele User
     */
    protected static function booted()
    {
        // Avant la suppression : supprimer l'avatar et les services (avec leurs fichiers)
        static::deleting(function ($user) {
            // Supprimer le fichier avatar du storage
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            // Supprimer chaque service individuellement pour declencher Service::deleting
            // et ainsi nettoyer les fichiers des services avant le cascade DB
            $user->services()->each(fn($service) => $service->delete());
        });
    }
}
