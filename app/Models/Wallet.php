<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;

    protected $table = 'wallets';

    protected $fillable = [
        'type',
        'user_id',
        'solde_sequestre',
        'solde_disponible',
        'solde_retrait_en_cours',
        'fonds_sequestre',
        'commissions',
        'retraits_a_verser',
    ];

    protected $casts = [
        'solde_sequestre' => 'integer',
        'solde_disponible' => 'integer',
        'solde_retrait_en_cours' => 'integer',
        'fonds_sequestre' => 'integer',
        'commissions' => 'integer',
        'retraits_a_verser' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'wallet_id');
    }

    public function isPlateforme(): bool
    {
        return $this->type === 'plateforme';
    }
}
