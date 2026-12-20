<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SousCommande extends Model
{
    use HasFactory;

    protected $table = 'sous_commandes';

    protected $fillable = [
        'commande_id',
        'vendeur_id',
        'montant',
        'commission_epsilon',
        'montant_vendeur',
        'statut',
        'delivery_code',
        'delivery_token',
        'tentatives_code',
        'en_livraison_at',
        'livree_at',
        'vendeur_notifie_at',
        'virement_en_cours_notifie_at',
        'legacy',
    ];

    protected $casts = [
        'montant' => 'integer',
        'commission_epsilon' => 'integer',
        'montant_vendeur' => 'integer',
        'delivery_code' => 'encrypted',
        'tentatives_code' => 'integer',
        'en_livraison_at' => 'datetime',
        'livree_at' => 'datetime',
        'vendeur_notifie_at' => 'datetime',
        'virement_en_cours_notifie_at' => 'datetime',
        'legacy' => 'boolean',
    ];

    public function commande()
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }

    public function vendeur()
    {
        return $this->belongsTo(User::class, 'vendeur_id');
    }

    public function items()
    {
        return $this->hasMany(CommandeItem::class, 'sous_commande_id');
    }

    public function avisVendeur(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\AvisVendeur::class, 'sous_commande_id');
    }

    public function remboursements()
    {
        return $this->hasMany(Remboursement::class, 'sous_commande_id');
    }

    public function litiges()
    {
        return $this->hasMany(Litige::class, 'sous_commande_id');
    }

    public function scopeNonLegacy($query)
    {
        return $query->where('legacy', false);
    }

    public static function generateDeliveryCode(): string
    {
        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function generateUniqueDeliveryToken(): string
    {
        do {
            $token = Str::random(64);
        } while (self::where('delivery_token', $token)->exists());

        return $token;
    }

    /**
     * Construit l'URL absolue de validation livreur à partir de config('app.url').
     */
    public function validationUrl(): ?string
    {
        if (empty($this->delivery_token)) {
            return null;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '') {
            \Illuminate\Support\Facades\URL::forceRootUrl($appUrl);
            try {
                return route('livraison.show', ['delivery_token' => $this->delivery_token], true);
            } finally {
                \Illuminate\Support\Facades\URL::forceRootUrl(null);
            }
        }

        return route('livraison.show', ['delivery_token' => $this->delivery_token], true);
    }

    public function fullBuyerName(): string
    {
        $this->loadMissing('commande.client');
        $client = $this->commande?->client;
        if (!$client) {
            return __('Client TogoTroc');
        }

        return trim(($client->prenom ?? '') . ' ' . ($client->nom ?? '')) ?: __('Client TogoTroc');
    }

    public function maskedBuyerName(): string
    {
        $this->loadMissing('commande.client');
        $client = $this->commande?->client;
        if (!$client) {
            return __('Client TogoTroc');
        }

        $prenom = trim((string) ($client->prenom ?? ''));
        $nom = trim((string) ($client->nom ?? ''));
        $initial = $nom !== '' ? mb_strtoupper(mb_substr($nom, 0, 1)) . '.' : '';

        return trim("{$prenom} {$initial}") ?: __('Client TogoTroc');
    }

    /**
     * Vérifie si la sous-commande est éligible au remboursement automatique (règle des 72h si en_livraison).
     */
    public function refundEligibility(): array
    {
        $delaiHeures = max(1, (int) config('epsilon.delai_remboursement_heures', 72));
        $commande = $this->commande;

        if ($this->legacy || !$commande || $commande->statut !== 'payee') {
            return [
                'eligible' => false,
                'opens_dispute' => false,
                'reason' => __('Cette commande n\'est pas éligible au remboursement.'),
                'unlock_at' => null,
                'remaining_seconds' => 0,
            ];
        }

        if ($this->statut === 'livree') {
            return [
                'eligible' => false,
                'opens_dispute' => false,
                'reason' => __('Ce code a déjà été validé lors de la livraison. Aucun remboursement possible.'),
                'unlock_at' => null,
                'remaining_seconds' => 0,
            ];
        }

        if ($this->statut === 'remboursee') {
            return [
                'eligible' => false,
                'opens_dispute' => false,
                'reason' => __('Cette sous-commande a déjà fait l\'objet d\'un remboursement sur votre carte.'),
                'unlock_at' => null,
                'remaining_seconds' => 0,
            ];
        }

        if ($this->statut === 'litige') {
            return [
                'eligible' => false,
                'opens_dispute' => false,
                'reason' => __('Un litige est ouvert sur cette sous-commande. Les fonds sont gelés sous séquestre en attendant la décision de l\'administration.'),
                'unlock_at' => null,
                'remaining_seconds' => 0,
            ];
        }

        if ($this->statut === 'en_preparation') {
            return [
                'eligible' => true,
                'opens_dispute' => false,
                'reason' => __('Éligible au remboursement immédiat sur votre carte bancaire (colis non expédié).'),
                'unlock_at' => null,
                'remaining_seconds' => 0,
            ];
        }

        if ($this->statut === 'en_livraison') {
            $startedAt = $this->en_livraison_at ?? $commande->payee_at ?? $commande->created_at ?? $this->created_at;
            $unlockAt = $startedAt->copy()->addHours($delaiHeures);

            if (now()->lessThan($unlockAt)) {
                $remainingSeconds = max(1, (int) now()->diffInSeconds($unlockAt, false));

                return [
                    'eligible' => false,
                    'opens_dispute' => true,
                    'reason' => __('Colis en cours de livraison depuis moins de :hours h : une demande ouvre un Litige Admin et gèle les fonds jusqu\'au :date.', [
                        'hours' => $delaiHeures,
                        'date' => $unlockAt->format('d/m/Y à H:i'),
                    ]),
                    'unlock_at' => $unlockAt,
                    'remaining_seconds' => $remainingSeconds,
                ];
            }

            return [
                'eligible' => true,
                'opens_dispute' => false,
                'reason' => __('Délai de :hours h dépassé sans confirmation de livraison : remboursement automatique sur votre carte disponible.', [
                    'hours' => $delaiHeures,
                ]),
                'unlock_at' => $unlockAt,
                'remaining_seconds' => 0,
            ];
        }

        return [
            'eligible' => false,
            'opens_dispute' => false,
            'reason' => __('Statut actuel non éligible au remboursement.'),
            'unlock_at' => null,
            'remaining_seconds' => 0,
        ];
    }
}
