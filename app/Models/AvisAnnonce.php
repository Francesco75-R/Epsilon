<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvisAnnonce extends Model
{
    protected $table = 'avis_annonces';

    protected $fillable = [
        'sous_commande_id',
        'commande_item_id',
        'annonce_id',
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

    public function annonce()
    {
        return $this->belongsTo(Annonce::class, 'annonce_id');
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

    public function commandeItem()
    {
        return $this->belongsTo(CommandeItem::class, 'commande_item_id');
    }
}
