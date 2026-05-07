<?php

namespace App\Models;

use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model : Langue
 * Table : langues
 */
class Langue extends Model
{
    // HasFactory: Permet d'utiliser les factories pour ce modele
    // HasSlug: Generer un slug unique a partir du nom
    use HasFactory, HasSlug;

    // Champs pouvant etre remplis en masse
    protected $fillable = ['nom', 'slug'];

    /**
     * Relation : une langue appartient a plusieurs utilisateurs
     */
    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Evenements du modele Langue
     */
    protected static function booted()
    {
        // Avant la creation : generer automatiquement le slug depuis le nom
        static::creating(function ($langue) {
            $langue->slug = $langue->generateSlugUnique($langue->nom);
        });
        // Avant la mise a jour : regenerer le slug si le nom change
        static::updating(function ($langue) {
            if ($langue->isDirty('nom')) {
                $langue->slug = $langue->generateSlugUnique($langue->nom);
            }
        });
    }
}
