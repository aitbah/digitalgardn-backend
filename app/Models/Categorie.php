<?php

namespace App\Models;

use App\Traits\HasHierarchicalChildren;
use App\Traits\HasImageUrl;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Model : Categorie
 * Table : categories
 */
class Categorie extends Model
{
    // HasFactory: Permet d'utiliser les factories pour ce modele
    // HasHierarchicalChildren: Gerer les relations hierarchiques et recuperer les services
    // HasImageUrl: Generer l'URL d'une image stockee
    // HasSlug: Generer un slug unique a partir du nom
    use HasFactory, HasHierarchicalChildren, HasImageUrl, HasSlug;
    // Champs pouvant etre remplis en masse
    protected $fillable = ['parent_id', 'nom', 'slug', 'description', 'icone', 'ordre', 'est_active'];
    /**
     * Relation : une categorie appartient a une seule categorie parent
     */
    public function parent()
    {
        return $this->belongsTo(Categorie::class, 'parent_id');
    }
    /**
     * Relation : une categorie parent possede plusieurs categories enfants
     */
    public function enfants()
    {
        return $this->hasMany(Categorie::class, 'parent_id');
    }
    /**
     * Relation : une categorie appartient a plusieurs services
     */
    public function services()
    {
        return $this->belongsToMany(Service::class);
    }
    /**
     * Ajoute automatiquement l'attribut 'icone_url' au JSON du modele
     *
     * Remarque : chaque nom inscrit dans $appends doit avoir un accessor correspondant
     * Exemple : 'test' dans $appends necessite la methode 'getTestAttribute()'
     */
    protected $appends = ['icone_url'];
    // Accessor pour recuperer l'URL complete de l'icone
    public function getIconeUrlAttribute()
    {
        // Utilise la methode getImageUrl du Trait  pour generer l'URL complete
        return $this->getImageUrl('icone', 'icones/categories/default.avif');
    }
    /**
     * Evenements du modele Categorie
     */
    protected static function booted()
    {
        // Avant la creation : generer automatiquement le slug depuis le nom
        static::creating(function ($categorie) {
            $categorie->slug = $categorie->generateSlugUnique($categorie->nom);
        });
        // Avant la mise a jour : regenerer le slug si le nom change
        static::updating(function ($categorie) {
            if ($categorie->isDirty('nom')) {
                $categorie->slug = $categorie->generateSlugUnique($categorie->nom);
            }
        });
        // Avant la suppression : supprimer l'icone et les enfants (recursivement)
        static::deleting(function ($categorie) {
            // Supprimer le fichier icone du storage
            if ($categorie->icone) {
                Storage::disk('public')->delete($categorie->icone);
            }
            // Supprimer chaque enfant individuellement pour declencher leurs events
            // et nettoyer leurs icones avant le cascade DB
            $categorie->enfants()->each(fn($enfant) => $enfant->delete());
        });
    }
}
