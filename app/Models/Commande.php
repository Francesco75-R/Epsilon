<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    use HasFactory;

    protected $table = 'commandes';

    protected $fillable = [
        'reference',
        'client_id',
        'montant_total',
        'statut',
        'stripe_session_id',
        'stripe_payment_intent',
        'stripe_card_brand',
        'stripe_card_last4',
        'email_envoye',
        'cart_hash',
        'payee_at',
        'legacy',
    ];

    protected $casts = [
        'montant_total' => 'integer',
        'email_envoye' => 'boolean',
        'payee_at' => 'datetime',
        'legacy' => 'boolean',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function sousCommandes()
    {
        return $this->hasMany(SousCommande::class, 'commande_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'commande_id');
    }

    public function scopeNonLegacy($query)
    {
        return $query->where('legacy', false);
    }

    public function maskedCardLabel(): string
    {
        if (!empty($this->stripe_card_last4)) {
            $brand = strtoupper((string) ($this->stripe_card_brand ?: 'Carte'));

            return "{$brand} •••• {$this->stripe_card_last4}";
        }

        return __('Carte bancaire Stripe');
    }

    public static function generateUniqueReference(): string
    {
        do {
            $ref = 'EPS-' . now()->format('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (self::where('reference', $ref)->exists());

        return $ref;
    }
}
