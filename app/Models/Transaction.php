<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Journal financier immuable (append-only).
 * Toute modification ou suppression lève une LogicException.
 */
class Transaction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'transactions';

    public const TYPES = [
        'paiement_carte',
        'sequestre_credit',
        'livraison_confirmee',
        'commission',
        'remboursement_carte',
        'litige_gele',
        'litige_resolu',
        'retrait_demande',
        'retrait_approuve',
        'retrait_paye',
        'retrait_rejete',
    ];

    protected $fillable = [
        'reference',
        'partie',
        'user_id',
        'wallet_id',
        'type',
        'sens',
        'compartiment',
        'montant',
        'solde_apres',
        'commande_id',
        'sous_commande_id',
        'remboursement_id',
        'payout_id',
        'stripe_ref',
        'libelle',
        'meta',
        'created_at',
    ];

    protected $casts = [
        'montant' => 'integer',
        'solde_apres' => 'integer',
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Les écritures du journal financier TogoTroc sont immuables et ne peuvent pas être modifiées.');
        });

        static::deleting(function () {
            throw new LogicException('Les écritures du journal financier TogoTroc sont immuables et ne peuvent pas être supprimées.');
        });
    }

    public static function generateUniqueReference(): string
    {
        do {
            $ref = 'EPS-TX-' . now()->format('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
        } while (self::where('reference', $ref)->exists());

        return $ref;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    public function sousCommande()
    {
        return $this->belongsTo(SousCommande::class, 'sous_commande_id');
    }

    public function remboursement()
    {
        return $this->belongsTo(Remboursement::class);
    }

    public function payout()
    {
        return $this->belongsTo(Payout::class);
    }
}
