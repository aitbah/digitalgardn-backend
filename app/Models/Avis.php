<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model: Avis
 * Table: avis
 */
class Avis extends Model
{
    use HasFactory;
    // Table associee
    protected $table = 'avis';
    // Champs pouvant etre remplis en masse
    protected $fillable = [
        'commande_id',
        'client_id',
        'freelance_id',
        'service_id',
        'note',
        'commentaire',
    ];
    /**
     * Relation : un avis appartient a une commande
     */
    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }
    /**
     * Relation : un avis appartient a un client (utilisateur)
     */
    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }
    /**
     * Relation : un avis appartient a un freelance (utilisateur)
     */
    public function freelance()
    {
        return $this->belongsTo(User::class, 'freelance_id');
    }
    /**
     * Relation : un avis appartient a un service
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
