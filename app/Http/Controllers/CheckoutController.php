<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Panier;
use App\Models\SousCommande;
use App\Services\CommandeService;
use App\Services\ReceiptPdfService;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    /**
     * Affiche l'onglet « Mes commandes » :
     * - Achats du client connecté (inclut le code à 6 chiffres uniquement pour SES achats)
     * - Ventes du vendeur connecté (JAMAIS de code à 6 chiffres exposé)
     */
    public function index()
    {
        $user = Auth::user();

        $commandes = Commande::with([
            'sousCommandes.vendeur',
            'sousCommandes.avisVendeur',
            'sousCommandes.items.annonce',
            'sousCommandes.items.avisAnnonce',
            'sousCommandes.remboursements',
            'sousCommandes.litiges',
        ])
            ->where('client_id', $user->id)
            ->nonLegacy()
            ->latest()
            ->get();

        $ventes = collect();
        if (($user->profil ?? 'client') === 'vendeur') {
            $ventes = SousCommande::with([
                'commande.client',
                'items.annonce',
                'remboursements',
                'litiges',
            ])
                ->where('vendeur_id', $user->id)
                ->nonLegacy()
                ->whereIn('statut', ['en_preparation', 'en_livraison', 'livree', 'remboursee', 'litige', 'annulee'])
                ->whereHas('commande', fn ($q) => $q->where('legacy', false)->whereNotNull('payee_at'))
                ->latest()
                ->get();
        }

        return view('commandes.index', compact('commandes', 'ventes', 'user'));
    }

    /**
     * Télécharge le reçu PDF d'une commande payée appartenant au client connecté.
     */
    public function downloadReceipt(Commande $commande)
    {
        $user = Auth::user();
        if (
            (int) $commande->client_id !== (int) $user->id
            || $commande->legacy
            || !in_array($commande->statut, ['payee', 'remboursee'], true)
        ) {
            abort(403);
        }

        $pdfBinary = ReceiptPdfService::renderBinary($commande);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Recu-TogoTroc-' . $commande->reference . '.pdf"',
        ]);
    }

    /**
     * Initialise le paiement Stripe Checkout (cartes bancaires uniquement, XOF).
     * Aucun code de livraison ni token n'est généré avant confirmation effective par Stripe.
     */
    public function checkout(Request $request)
    {
        $user = Auth::user();

        $panierItems = Panier::with('annonce.user')
            ->where('user_id', $user->id)
            ->get();

        if ($panierItems->isEmpty()) {
            return redirect()->route('panier.index')
                ->with('error', __('Votre panier est vide.'));
        }

        $serverTotal = 0;
        foreach ($panierItems as $item) {
            $annonce = $item->annonce;
            if (!$annonce) {
                return redirect()->route('panier.index')
                    ->with('error', __('Un article de votre panier n\'existe plus.'));
            }
            if ((int) $annonce->user_id === (int) $user->id) {
                return redirect()->route('panier.index')
                    ->with('error', __('Vous ne pouvez pas acheter votre propre annonce (:title).', ['title' => $annonce->titre]));
            }
            if ((int) $annonce->stock < (int) $item->quantite) {
                return redirect()->route('panier.index')
                    ->with('error', __('Stock insuffisant pour « :title » (disponible : :stock).', [
                        'title' => $annonce->titre,
                        'stock' => (int) $annonce->stock,
                    ]));
            }
            $serverTotal += (int) $annonce->prix * max(1, (int) $item->quantite);
        }

        if ($serverTotal <= 0) {
            return redirect()->route('panier.index')
                ->with('error', __('Le montant total de la commande est invalide.'));
        }

        $cartHash = sha1(
            $user->id . '|' . $panierItems->map(fn ($i) => "{$i->annonce_id}:{$i->quantite}:{$i->annonce->prix}")->sort()->implode(',')
        );

        $commande = DB::transaction(function () use ($user, $panierItems, $serverTotal, $cartHash) {
            $commissionRate = max(0.0, (float) config('epsilon.commission_rate', 0));

            $commande = Commande::create([
                'reference' => Commande::generateUniqueReference(),
                'client_id' => $user->id,
                'montant_total' => $serverTotal,
                'statut' => 'en_attente_paiement',
                'cart_hash' => $cartHash,
                'email_envoye' => false,
                'legacy' => false,
            ]);

            $grouped = $panierItems->groupBy(fn ($item) => (int) $item->annonce->user_id);

            foreach ($grouped as $vendeurId => $vendorItems) {
                $scTotal = $vendorItems->sum(fn ($i) => (int) $i->annonce->prix * max(1, (int) $i->quantite));
                $commission = (int) round($scTotal * $commissionRate);
                $montantVendeur = $scTotal - $commission;

                $sc = SousCommande::create([
                    'commande_id' => $commande->id,
                    'vendeur_id' => $vendeurId,
                    'montant' => $scTotal,
                    'commission_epsilon' => $commission,
                    'montant_vendeur' => $montantVendeur,
                    'statut' => 'en_attente_paiement',
                    'delivery_code' => null,
                    'delivery_token' => null,
                    'tentatives_code' => 0,
                    'legacy' => false,
                ]);

                foreach ($vendorItems as $item) {
                    CommandeItem::create([
                        'sous_commande_id' => $sc->id,
                        'annonce_id' => $item->annonce_id,
                        'quantite' => max(1, (int) $item->quantite),
                        'prix_unitaire' => (int) $item->annonce->prix,
                    ]);
                }
            }

            return $commande;
        });

        try {
            $session = StripeService::createCheckoutSession($commande, $user);
            $commande->update(['stripe_session_id' => $session['session_id']]);

            return redirect()->away($session['url']);
        } catch (\Throwable $e) {
            Log::error('Erreur création session Stripe Checkout commande ' . $commande->reference . ' : ' . $e->getMessage());

            DB::transaction(function () use ($commande) {
                $commande->update(['statut' => 'annulee']);
                SousCommande::where('commande_id', $commande->id)->update(['statut' => 'annulee']);
            });

            return redirect()->route('panier.index')
                ->with('error', __('Impossible d\'ouvrir la page de paiement Stripe pour le moment. Veuillez réessayer.'));
        }
    }

    /**
     * Retour utilisateur après paiement Stripe réussi.
     * Vérifie la session auprès de Stripe puis finalise de manière idempotente.
     */
    public function stripeSuccess(Request $request)
    {
        $sessionId = trim((string) $request->query('session_id', ''));
        if ($sessionId === '') {
            return redirect()->route('panier.index')
                ->with('error', __('Identifiant de session Stripe manquant.'));
        }

        try {
            $sessionData = StripeService::verifySession($sessionId);
        } catch (\Throwable $e) {
            Log::warning('Échec vérification session Stripe ' . $sessionId . ' : ' . $e->getMessage());

            return redirect()->route('commandes.index')
                ->with('error', __('La vérification du paiement Stripe a échoué. Si votre carte a été débitée, la confirmation arrivera sous peu.'));
        }

        if (!$sessionData['paid']) {
            return redirect()->route('panier.index')
                ->with('warning', __('Le paiement par carte n\'est pas encore confirmé sur Stripe.'));
        }

        $commande = null;
        if (!empty($sessionData['commande_id'])) {
            $commande = Commande::find((int) $sessionData['commande_id']);
        }
        if (!$commande) {
            $commande = Commande::where('stripe_session_id', $sessionId)->first();
        }

        if (!$commande || $commande->legacy) {
            return redirect()->route('commandes.index')
                ->with('error', __('Commande introuvable.'));
        }

        if (Auth::check() && (int) $commande->client_id !== (int) Auth::id()) {
            abort(403);
        }

        $cardBrand = $sessionData['card_brand'];
        $cardLast4 = $sessionData['card_last4'];
        if (empty($cardLast4) && !empty($sessionData['payment_intent_id'])) {
            $cardDetails = StripeService::extractCardDetails($sessionData['payment_intent_id']);
            $cardBrand = $cardBrand ?: $cardDetails['card_brand'];
            $cardLast4 = $cardDetails['card_last4'];
        }

        $result = CommandeService::finaliserPaiement(
            $commande->id,
            $sessionId,
            $sessionData['payment_intent_id'],
            $cardBrand,
            $cardLast4
        );

        if (($result['state'] ?? '') === 'out_of_stock') {
            return redirect()->route('commandes.index')
                ->with('warning', __('Paiement reçu, mais les articles n\'étaient plus en stock : vous avez été remboursé automatiquement sur votre carte bancaire.'));
        }

        $notices = $result['out_of_stock_notices'] ?? [];
        if (!empty($notices)) {
            return redirect()->route('commandes.index')
                ->with('warning', implode(' ', $notices))
                ->with('success', __('Paiement par carte confirmé ! Vos fonds sont sous séquestre TogoTroc et votre code de livraison a été envoyé par e-mail.'));
        }

        return redirect()->route('commandes.index')
            ->with('success', __('Paiement par carte confirmé ! Vos fonds sont sous séquestre TogoTroc et votre code de livraison (avec QR Code + reçu PDF) vient d\'être envoyé par e-mail.'));
    }

    /**
     * Retour après annulation sur la page Stripe Checkout.
     */
    public function stripeCancel(Request $request, ?Commande $commande = null)
    {
        if ($commande && (int) $commande->client_id === (int) Auth::id() && $commande->statut === 'en_attente_paiement' && !$commande->legacy) {
            DB::transaction(function () use ($commande) {
                $locked = Commande::where('id', $commande->id)->lockForUpdate()->first();
                if ($locked && $locked->statut === 'en_attente_paiement') {
                    $locked->update(['statut' => 'annulee']);
                    SousCommande::where('commande_id', $locked->id)
                        ->where('statut', 'en_attente_paiement')
                        ->update(['statut' => 'annulee']);
                }
            });
        }

        return redirect()->route('panier.index')
            ->with('info', __('Paiement annulé. Votre panier a été conservé.'));
    }

    /**
     * Webhook Stripe officiel (vérification de signature cryptographique obligatoire, aucun bypass).
     */
    public function stripeWebhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature', '');

        try {
            $event = StripeService::constructWebhookEvent($payload, $sigHeader);
        } catch (\Throwable $e) {
            Log::warning('Webhook Stripe rejeté (signature invalide) : ' . $e->getMessage());

            return response('Invalid Stripe signature.', 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;
            $paymentStatus = strtolower((string) ($session->payment_status ?? ''));

            if ($paymentStatus === 'paid') {
                $commandeId = isset($session->metadata['commande_id'])
                    ? (int) $session->metadata['commande_id']
                    : 0;

                if ($commandeId <= 0 && !empty($session->id)) {
                    $commandeId = (int) Commande::where('stripe_session_id', (string) $session->id)->value('id');
                }

                if ($commandeId > 0) {
                    $piId = is_string($session->payment_intent ?? null)
                        ? $session->payment_intent
                        : ($session->payment_intent->id ?? null);

                    $cardDetails = StripeService::extractCardDetails($piId);

                    CommandeService::finaliserPaiement(
                        $commandeId,
                        (string) ($session->id ?? ''),
                        $piId,
                        $cardDetails['card_brand'] ?? null,
                        $cardDetails['card_last4'] ?? null
                    );
                }
            }
        } elseif ($event->type === 'checkout.session.expired') {
            $session = $event->data->object;
            $commandeId = isset($session->metadata['commande_id'])
                ? (int) $session->metadata['commande_id']
                : (int) Commande::where('stripe_session_id', (string) ($session->id ?? ''))->value('id');

            if ($commandeId > 0) {
                DB::transaction(function () use ($commandeId) {
                    $locked = Commande::where('id', $commandeId)->lockForUpdate()->first();
                    if ($locked && !$locked->legacy && $locked->statut === 'en_attente_paiement') {
                        $locked->update(['statut' => 'annulee']);
                        SousCommande::where('commande_id', $locked->id)
                            ->where('statut', 'en_attente_paiement')
                            ->update(['statut' => 'annulee']);
                    }
                });
            }
        }

        return response()->json(['received' => true], 200);
    }
}
