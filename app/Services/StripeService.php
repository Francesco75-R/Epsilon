<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\SousCommande;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeService
{
    public static function configure(): void
    {
        $secret = (string) config('services.stripe.secret', '');
        if ($secret === '') {
            throw new \RuntimeException('STRIPE_SECRET non configuré.');
        }
        Stripe::setApiKey($secret);
    }

    /**
     * Crée une session Stripe Checkout (mode payment, cartes bancaires uniquement).
     * Note : XOF est une devise sans décimales -> unit_amount = montant entier FCFA.
     */
    public static function createCheckoutSession(Commande $commande, User $user): array
    {
        self::configure();

        $commande->loadMissing('sousCommandes.items.annonce');
        $currency = strtolower((string) config('services.stripe.currency', 'xof')) ?: 'xof';

        $lineItems = [];
        foreach ($commande->sousCommandes as $sc) {
            foreach ($sc->items as $item) {
                $titre = $item->annonce?->titre ?? ('Article #' . $item->annonce_id);
                $lineItems[] = [
                    'price_data' => [
                        'currency' => $currency,
                        'unit_amount' => (int) $item->prix_unitaire,
                        'product_data' => [
                            'name' => mb_substr((string) $titre, 0, 120),
                        ],
                    ],
                    'quantity' => max(1, (int) $item->quantite),
                ];
            }
        }

        if (empty($lineItems)) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => (int) $commande->montant_total,
                    'product_data' => [
                        'name' => "Commande TogoTroc {$commande->reference}",
                    ],
                ],
                'quantity' => 1,
            ];
        }

        $session = Session::create([
            'mode' => 'payment',
            'locale' => match (app()->getLocale()) {
                'de' => 'de',
                'es' => 'es',
                'zh' => 'zh',
                'en' => 'en',
                default => 'fr',
            },
            'allowed_payment_method_types' => ['card'],
            'line_items' => $lineItems,
            'customer_email' => $user->email,
            'client_reference_id' => $commande->reference,
            'metadata' => [
                'commande_id' => (string) $commande->id,
                'reference' => $commande->reference,
            ],
            'expires_at' => now()->addMinutes(30)->timestamp,
            'success_url' => route('checkout.stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.stripe.cancel', ['commande' => $commande->id]),
        ]);

        return [
            'session_id' => (string) $session->id,
            'url' => (string) $session->url,
        ];
    }

    /**
     * Récupère une session Stripe Checkout et vérifie que payment_status === 'paid'.
     */
    public static function verifySession(string $sessionId): array
    {
        self::configure();

        $session = Session::retrieve([
            'id' => $sessionId,
            'expand' => ['payment_intent.payment_method'],
        ]);

        $paymentIntentId = null;
        $cardBrand = null;
        $cardLast4 = null;

        $pi = $session->payment_intent ?? null;
        if (is_string($pi) && $pi !== '') {
            $paymentIntentId = $pi;
        } elseif ($pi && isset($pi->id)) {
            $paymentIntentId = (string) $pi->id;
            $pm = $pi->payment_method ?? null;
            if ($pm && isset($pm->card)) {
                $cardBrand = (string) ($pm->card->brand ?? 'card');
                $cardLast4 = (string) ($pm->card->last4 ?? '');
            }
        }

        return [
            'paid' => strtolower((string) ($session->payment_status ?? '')) === 'paid',
            'status' => (string) ($session->status ?? ''),
            'session_id' => (string) $session->id,
            'payment_intent_id' => $paymentIntentId,
            'card_brand' => $cardBrand,
            'card_last4' => $cardLast4,
            'commande_id' => isset($session->metadata['commande_id']) ? (int) $session->metadata['commande_id'] : null,
            'reference' => $session->client_reference_id ?? ($session->metadata['reference'] ?? null),
        ];
    }

    /**
     * Extrait le brand et les 4 derniers chiffres d'un PaymentIntent Stripe.
     */
    public static function extractCardDetails(?string $paymentIntentId): array
    {
        if (empty($paymentIntentId) || !str_starts_with($paymentIntentId, 'pi_')) {
            return ['card_brand' => null, 'card_last4' => null];
        }

        try {
            self::configure();
            $pi = PaymentIntent::retrieve([
                'id' => $paymentIntentId,
                'expand' => ['payment_method'],
            ]);
            $pm = $pi->payment_method ?? null;
            if ($pm && isset($pm->card)) {
                return [
                    'card_brand' => (string) ($pm->card->brand ?? 'card'),
                    'card_last4' => (string) ($pm->card->last4 ?? ''),
                ];
            }
        } catch (\Throwable $e) {
            Log::info('Impossible d\'extraire la carte du PaymentIntent ' . $paymentIntentId . ' : ' . $e->getMessage());
        }

        return ['card_brand' => null, 'card_last4' => null];
    }

    /**
     * Crée un remboursement partiel ou total sur la carte utilisée lors du paiement,
     * avec clé d'idempotence Stripe.
     */
    public static function refund(Commande $commande, int $montant, string $idempotencyKey, string $reason = 'requested_by_customer'): array
    {
        self::configure();

        $pi = (string) $commande->stripe_payment_intent;
        if ($pi === '' || !str_starts_with($pi, 'pi_')) {
            throw new \RuntimeException('Aucun PaymentIntent Stripe valide associé à cette commande pour exécuter le remboursement.');
        }

        $refund = Refund::create([
            'payment_intent' => $pi,
            'amount' => (int) $montant,
            'reason' => $reason,
            'metadata' => [
                'commande_id' => (string) $commande->id,
                'reference' => $commande->reference,
            ],
        ], [
            'idempotency_key' => $idempotencyKey,
        ]);

        return [
            'refund_id' => (string) $refund->id,
            'status' => (string) ($refund->status ?? 'succeeded'),
            'amount' => (int) ($refund->amount ?? $montant),
        ];
    }

    /**
     * Valide la signature cryptographique d'un webhook Stripe (aucun bypass).
     */
    public static function constructWebhookEvent(string $payload, string $sigHeader): \Stripe\Event
    {
        $webhookSecret = (string) config('services.stripe.webhook_secret', '');
        if ($webhookSecret === '') {
            throw new \RuntimeException('STRIPE_WEBHOOK_SECRET non configuré.');
        }

        return Webhook::constructEvent($payload, $sigHeader, $webhookSecret);
    }
}
