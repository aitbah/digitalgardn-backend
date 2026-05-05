<?php

namespace App\Models;

use App\Constants\TableStates\ServiceStatusState;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model : Service
 * Table : services
 */
class Service extends Model
{
    // HasFactory: Permet d'utiliser les factories pour ce modele
    // HasSlug: Generer automatiquement un slug unique
    use HasFactory, HasSlug;
    // Champs pouvant etre remplis en masse
    protected $fillable = ['user_id', 'titre', 'slug', 'description', 'prix_base', 'delai_livraison', 'revisions', 'statut', 'ventes', 'note_moyenne', 'nombre_avis'];
    /**
     * Relation : un service appartient a un seul utilisateur
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    /**
     * Relation : un service possede plusieurs commandes
     */
    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }
    /**
     * Relation : un service appartient a plusieurs categories
     */
    public function categories()
    {
        return $this->belongsToMany(Categorie::class)->orderBy('ordre');
    }
    /**
     * Relation : un service appartient a plusieurs competences
     */
    public function competences()
    {
        return $this->belongsToMany(Competence::class)->orderBy('ordre');
    }
    /**
     * Relation : un service possede plusieurs fichiers
     */
    public function fichiers()
    {
        return $this->hasMany(ServiceFichier::class)->orderBy('ordre');
    }
    /**
     * Relation : un service possede un fichier principale
     */
    public function fichierPrincipale()
    {
        return $this->hasOne(ServiceFichier::class)->where('est_principale', true);
    }
    /**
     * Relation : un service possede plusieurs avis
     */
    public function avis()
    {
        return $this->hasMany(Avis::class);
    }
    /**
     * Evenements du modele Service
     */
    protected static function booted()
    {
        /**
         * Avant la creation : generer automatiquement le slug
         */
        static::creating(function ($service) {
            // Generer un slug unique a partir du titre
            $service->slug = $service->generateSlugUnique($service->titre);
            // Remplir automatiquement le champ user_id avec l'utilisateur authentifie
            $service->user_id = auth('sanctum')->id();
        });
        /**
         * Avant la mise a jour :
         * - regenerer le slug uniquement si le titre change
         * - forcer le passage en "en_attente_approbation" si le service etait publie ou rejete
         */
        static::updating(function ($service) {
            $oldStatut = $service->getOriginal('statut');
            if ($service->isDirty('titre')) {
                $service->slug = $service->generateSlugUnique($service->titre);
            }
            if ($oldStatut === ServiceStatusState::PUBLIE || $oldStatut === ServiceStatusState::REJETE) {
                $service->statut = ServiceStatusState::EN_ATTENTE_APPROBATION;
            }
        });
        /**
         * Avant la suppression : supprimer chaque fichier individuellement
         * pour declencher ServiceFichier::deleting et nettoyer le storage
         */
        static::deleting(function ($service) {
            $service->fichiers()->each(fn($fichier) => $fichier->delete());
        });
    }
}
