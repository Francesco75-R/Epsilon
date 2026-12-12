<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvisVendeur extends Model
{
    protected $table = 'avis_vendeurs';

    protected $fillable = [
        'sous_commande_id',
        'vendeur_id',
        'acheteur_id',
        'note',
        'commentaire',
        'statut',
        'masque_par',
        'masque_at',
    ];

    protected $casts = [
        'note' => 'integer',
        'masque_at' => 'datetime',
    ];

    public function scopePublies($query)
    {
        return $query->where('statut', 'publie');
    }

    public function vendeur()
    {
        return $this->belongsTo(User::class, 'vendeur_id');
    }

    public function acheteur()
    {
        return $this->belongsTo(User::class, 'acheteur_id');
    }

    public function sousCommande()
    {
        return $this->belongsTo(SousCommande::class, 'sous_commande_id');
    }
}
