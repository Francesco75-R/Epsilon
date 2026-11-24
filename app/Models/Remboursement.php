<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Remboursement extends Model
{
    use HasFactory;

    protected $table = 'remboursements';

    protected $fillable = [
        'sous_commande_id',
        'user_id',
        'montant',
        'stripe_refund_id',
        'motif',
        'statut',
        'legacy',
    ];

    protected $casts = [
        'montant' => 'integer',
        'legacy' => 'boolean',
    ];

    public function sousCommande()
    {
        return $this->belongsTo(SousCommande::class, 'sous_commande_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeNonLegacy($query)
    {
        return $query->where('legacy', false);
    }
}
