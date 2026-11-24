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
        'reference_virement',
        'traite_par',
        'traite_at',
        'motif_rejet',
    ];

    protected $casts = [
        'montant' => 'integer',
        'rib_snapshot' => 'encrypted',
        'traite_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function compteBancaire()
    {
        return $this->belongsTo(VendeurCompteBancaire::class, 'compte_bancaire_id');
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
