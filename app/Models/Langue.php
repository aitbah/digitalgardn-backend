<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model : Langue
 * Table : langues
 */
class Langue extends Model
{
    // HasFactory: Permet d'utiliser les factories pour ce modele
    use HasFactory;

    // Champs pouvant etre remplis en masse
    protected $fillable = ['nom'];

    /**
     * Relation : une langue appartient a plusieurs utilisateurs
     */
    public function users()
    {
        return $this->belongsToMany(User::class);
    }
}
