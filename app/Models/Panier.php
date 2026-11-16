<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Élément enregistré dans le panier d'un utilisateur.
 */
class Panier extends Model
{
    use HasFactory;

    protected $table = 'paniers';

    protected $fillable = [
        'user_id',
        'annonce_id',
        'quantite',
        'vu',
    ];

    protected $casts = [
        'quantite' => 'integer',
        'vu' => 'boolean',
    ];

    /**
     * L'utilisateur propriétaire de la ligne du panier.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * L'annonce ajoutée au panier.
     */
    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }
}
