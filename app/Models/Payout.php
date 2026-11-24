<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    use HasFactory;

    protected $table = 'payouts';

    protected $fillable = [
        'user_id',
        'montant',
        'compte_bancaire_id',
        'rib_snapshot',
        'statut',
        'auto',
        'sous_commande_id',
        'reference_virement',
        'traite_par',
        'traite_at',
        'motif_rejet',
        'notification_payee_at',
    ];

    protected $casts = [
        'montant' => 'integer',
        'auto' => 'boolean',
        'rib_snapshot' => 'encrypted',
        'traite_at' => 'datetime',
        'notification_payee_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function compteBancaire()
    {
        return $this->belongsTo(VendeurCompteBancaire::class, 'compte_bancaire_id');
    }

    public function sousCommande()
    {
        return $this->belongsTo(SousCommande::class, 'sous_commande_id');
    }

    public function traiteur()
    {
        return $this->belongsTo(Admin::class, 'traite_par');
    }

    public function maskedRibSnapshot(): string
    {
        return VendeurCompteBancaire::maskRibString($this->rib_snapshot);
    }
}
