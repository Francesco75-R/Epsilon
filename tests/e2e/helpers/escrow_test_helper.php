<?php

/**
 * Helper CLI réservé exclusivement aux tests E2E Playwright en environnement local / testing.
 * Utilise les vrais services (Stripe Test API, QrCodeService, LedgerService) sans aucun bypass.
 */

require __DIR__ . '/../../../vendor/autoload.php';

$app = require __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

if (!app()->environment(['local', 'testing'])) {
    fwrite(STDERR, json_encode(['error' => 'Ce script utilitaire est interdit hors environnement local/testing.']) . PHP_EOL);
    exit(1);
}

use App\Models\Admin;
use App\Models\Annonce;
use App\Models\Commande;
use App\Models\Litige;
use App\Models\Payout;
use App\Models\Remboursement;
use App\Models\SousCommande;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VendeurCompteBancaire;
use App\Models\Wallet;
use App\Services\LedgerService;
use App\Services\QrCodeService;
use App\Services\StripeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

$action = $argv[1] ?? '';

function cleanupTestEntities(): array
{
    $testUserIds = User::where('email', 'like', 'pw_escrow_%@epsilon.test')->pluck('id')->all();
    $testAdminIds = Admin::where('email', 'like', 'pw_escrow_admin_%@epsilon.test')->pluck('id')->all();

    $testCommandeIds = Commande::whereIn('client_id', $testUserIds)->pluck('id')->all();
    $testScIds = SousCommande::whereIn('commande_id', $testCommandeIds)
        ->orWhereIn('vendeur_id', $testUserIds)
        ->pluck('id')
        ->unique()
        ->all();
    $testPayoutIds = Payout::whereIn('user_id', $testUserIds)->pluck('id')->all();

    DB::statement('SET FOREIGN_KEY_CHECKS=0');

    // Suppression ciblée uniquement sur les entités créées par les tests pw_escrow_*
    DB::table('transactions')
        ->where(function ($q) use ($testUserIds, $testCommandeIds, $testScIds, $testPayoutIds) {
            $q->whereIn('user_id', empty($testUserIds) ? [-1] : $testUserIds)
                ->orWhereIn('commande_id', empty($testCommandeIds) ? [-1] : $testCommandeIds)
                ->orWhereIn('sous_commande_id', empty($testScIds) ? [-1] : $testScIds)
                ->orWhereIn('payout_id', empty($testPayoutIds) ? [-1] : $testPayoutIds);
        })
        ->delete();

    if (!empty($testScIds)) {
        DB::table('litiges')->whereIn('sous_commande_id', $testScIds)->delete();
        DB::table('remboursements')->whereIn('sous_commande_id', $testScIds)->delete();
        DB::table('commande_items')->whereIn('sous_commande_id', $testScIds)->delete();
        DB::table('sous_commandes')->whereIn('id', $testScIds)->delete();
    }

    if (!empty($testCommandeIds)) {
        DB::table('commandes')->whereIn('id', $testCommandeIds)->delete();
    }

    if (!empty($testUserIds)) {
        DB::table('payouts')->whereIn('user_id', $testUserIds)->delete();
        DB::table('vendeur_comptes_bancaires')->whereIn('user_id', $testUserIds)->delete();
        DB::table('paniers')->whereIn('user_id', $testUserIds)->delete();
        DB::table('annonces')->whereIn('user_id', $testUserIds)->delete();
        DB::table('wallets')->whereIn('user_id', $testUserIds)->delete();
        DB::table('users')->whereIn('id', $testUserIds)->delete();
    }

    if (!empty($testAdminIds)) {
        DB::table('admin')->whereIn('id', $testAdminIds)->delete();
    }

    // Resynchroniser le portefeuille plateforme uniquement d'après les écritures plateforme restantes
    $platformWallet = Wallet::where('type', 'plateforme')->first();
    if ($platformWallet) {
        $rows = DB::table('transactions')
            ->selectRaw("compartiment, COALESCE(SUM(CASE WHEN sens = 'entree' THEN montant WHEN sens = 'sortie' THEN -montant ELSE 0 END), 0) as net")
            ->where('wallet_id', $platformWallet->id)
            ->groupBy('compartiment')
            ->pluck('net', 'compartiment');

        $platformWallet->update([
            'fonds_sequestre' => (int) ($rows['sequestre'] ?? 0),
            'commissions' => (int) ($rows['commissions'] ?? 0),
            'retraits_a_verser' => (int) ($rows['retrait_en_cours'] ?? 0),
        ]);
    }

    DB::statement('SET FOREIGN_KEY_CHECKS=1');

    return [
        'remaining_test_users' => User::where('email', 'like', 'pw_escrow_%@epsilon.test')->count(),
        'remaining_test_admins' => Admin::where('email', 'like', 'pw_escrow_admin_%@epsilon.test')->count(),
    ];
}

try {
    switch ($action) {
        case 'setup':
            cleanupTestEntities();

            $suffix = uniqid();
            $passwordPlain = 'TestPassword123!';
            $hash = Hash::make($passwordPlain);

            $buyer = User::create([
                'nom' => 'Acheteur',
                'prenom' => 'Paul',
                'email' => "pw_escrow_buyer_{$suffix}@epsilon.test",
                'telephone' => '+2289011' . random_int(1000, 9999),
                'password' => $hash,
                'profil' => 'client',
                'email_verified_at' => now(),
                'statut_verification' => 'verifie',
            ]);

            $seller = User::create([
                'nom' => 'Vendeur',
                'prenom' => 'Kofi',
                'email' => "pw_escrow_seller_{$suffix}@epsilon.test",
                'telephone' => '+2289022' . random_int(1000, 9999),
                'password' => $hash,
                'profil' => 'vendeur',
                'email_verified_at' => now(),
                'statut_verification' => 'verifie',
            ]);

            $otherUser = User::create([
                'nom' => 'Tiers',
                'prenom' => 'Marc',
                'email' => "pw_escrow_other_{$suffix}@epsilon.test",
                'telephone' => '+2289033' . random_int(1000, 9999),
                'password' => $hash,
                'profil' => 'client',
                'email_verified_at' => now(),
                'statut_verification' => 'verifie',
            ]);

            $admin = Admin::create([
                'nom' => 'AdminTest',
                'prenom' => 'Super',
                'email' => "pw_escrow_admin_{$suffix}@epsilon.test",
                'password' => $hash,
            ]);

            Wallet::firstOrCreate(['type' => 'plateforme'], ['user_id' => null]);
            Wallet::firstOrCreate(['user_id' => $seller->id], ['type' => 'vendeur']);

            $annonce = Annonce::create([
                'user_id' => $seller->id,
                'titre' => "MacBook Test Escrow {$suffix}",
                'categorie' => 'Electronique',
                'etat' => 'Neuf',
                'lieu' => 'Lome',
                'photos' => [],
                'prix' => 15000,
                'stock' => 6,
                'description' => 'Article de test Playwright Stripe Checkout et séquestre Epsilon.',
            ]);

            echo json_encode([
                'password' => $passwordPlain,
                'buyer' => ['id' => $buyer->id, 'email' => $buyer->email],
                'seller' => ['id' => $seller->id, 'email' => $seller->email],
                'other_user' => ['id' => $otherUser->id, 'email' => $otherUser->email],
                'admin' => ['id' => $admin->id, 'email' => $admin->email],
                'annonce' => ['id' => $annonce->id, 'titre' => $annonce->titre, 'prix' => (int) $annonce->prix, 'stock' => (int) $annonce->stock],
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'create_test_pi':
            $amount = (int) ($argv[2] ?? 15000);
            StripeService::configure();
            $pi = \Stripe\PaymentIntent::create([
                'amount' => $amount,
                'currency' => strtolower((string) config('services.stripe.currency', 'xof')) ?: 'xof',
                'automatic_payment_methods' => [
                    'enabled' => true,
                    'allow_redirects' => 'never',
                ],
                'payment_method' => 'pm_card_visa',
                'confirm' => true,
            ]);

            echo json_encode([
                'payment_intent_id' => (string) $pi->id,
                'status' => (string) $pi->status,
                'card_brand' => 'visa',
                'card_last4' => '4242',
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'sign_webhook':
            $payloadB64 = (string) ($argv[2] ?? '');
            $payload = base64_decode($payloadB64, true);
            if ($payload === false) {
                throw new RuntimeException('Base64 payload invalide');
            }
            $secret = (string) config('services.stripe.webhook_secret', '');
            if ($secret === '') {
                throw new RuntimeException('STRIPE_WEBHOOK_SECRET manquant');
            }
            $timestamp = time();
            $sig = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
            echo json_encode([
                'header' => "t={$timestamp},v1={$sig}",
                'timestamp' => $timestamp,
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'latest_commande':
            $clientId = (int) ($argv[2] ?? 0);
            $cmd = Commande::with('sousCommandes')
                ->where('client_id', $clientId)
                ->nonLegacy()
                ->latest('id')
                ->firstOrFail();

            $sc = $cmd->sousCommandes->first();
            $qrMagic = ($sc && $sc->delivery_code)
                ? bin2hex(substr(QrCodeService::generatePngBinary((string) $sc->delivery_code, 7, 3), 0, 8))
                : null;

            echo json_encode([
                'id' => $cmd->id,
                'reference' => $cmd->reference,
                'statut' => $cmd->statut,
                'montant_total' => (int) $cmd->montant_total,
                'stripe_session_id' => $cmd->stripe_session_id,
                'stripe_payment_intent' => $cmd->stripe_payment_intent,
                'email_envoye' => (bool) $cmd->email_envoye,
                'tx_count_for_commande' => Transaction::where('commande_id', $cmd->id)->count(),
                'tx_paiement_carte_count' => Transaction::where('commande_id', $cmd->id)->where('type', 'paiement_carte')->count(),
                'sous_commande' => $sc ? [
                    'id' => $sc->id,
                    'statut' => $sc->statut,
                    'montant' => (int) $sc->montant,
                    'montant_vendeur' => (int) $sc->montant_vendeur,
                    'delivery_code' => $sc->delivery_code,
                    'delivery_token' => $sc->delivery_token,
                    'tentatives_code' => (int) $sc->tentatives_code,
                    'qr_png_magic' => $qrMagic,
                ] : null,
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'order_by_id':
            $cmdId = (int) ($argv[2] ?? 0);
            $cmd = Commande::with(['sousCommandes.litiges', 'sousCommandes.remboursements'])->findOrFail($cmdId);
            $sc = $cmd->sousCommandes->first();

            echo json_encode([
                'id' => $cmd->id,
                'reference' => $cmd->reference,
                'statut' => $cmd->statut,
                'sous_commande' => $sc ? [
                    'id' => $sc->id,
                    'statut' => $sc->statut,
                    'delivery_code' => $sc->delivery_code,
                    'delivery_token' => $sc->delivery_token,
                    'tentatives_code' => (int) $sc->tentatives_code,
                    'litiges_count' => $sc->litiges->count(),
                    'last_litige' => $sc->litiges->sortByDesc('id')->first()?->only(['id', 'statut', 'ouvert_par', 'resolution']),
                    'remboursements_count' => $sc->remboursements->count(),
                    'last_remboursement' => $sc->remboursements->sortByDesc('id')->first()?->only(['id', 'statut', 'stripe_refund_id', 'montant']),
                ] : null,
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'state_snapshot':
            $sellerId = (int) ($argv[2] ?? 0);
            $annonceId = (int) ($argv[3] ?? 0);
            $buyerId = (int) ($argv[4] ?? 0);

            $sellerWallet = Wallet::where('user_id', $sellerId)->first();
            $platformWallet = Wallet::where('type', 'plateforme')->first();
            $annonce = Annonce::find($annonceId);
            $sellerFirstTxId = Transaction::where('user_id', $sellerId)->orderBy('id')->value('id');
            $latestPayout = Payout::where('user_id', $sellerId)->latest('id')->first();
            $latestOpenLitige = Litige::whereIn('statut', ['ouvert', 'en_cours'])->latest('id')->first();
            $buyerFirstTxId = $buyerId ? Transaction::where('user_id', $buyerId)->where('partie', 'client')->orderBy('id')->value('id') : null;

            echo json_encode([
                'stock' => $annonce ? (int) $annonce->stock : null,
                'seller_wallet' => $sellerWallet ? [
                    'solde_sequestre' => (int) $sellerWallet->solde_sequestre,
                    'solde_disponible' => (int) $sellerWallet->solde_disponible,
                    'solde_retrait_en_cours' => (int) $sellerWallet->solde_retrait_en_cours,
                ] : null,
                'platform_wallet' => $platformWallet ? [
                    'fonds_sequestre' => (int) $platformWallet->fonds_sequestre,
                    'commissions' => (int) $platformWallet->commissions,
                    'retraits_a_verser' => (int) $platformWallet->retraits_a_verser,
                ] : null,
                'seller_first_tx_id' => $sellerFirstTxId ? (int) $sellerFirstTxId : null,
                'buyer_first_tx_id' => $buyerFirstTxId ? (int) $buyerFirstTxId : null,
                'latest_payout' => $latestPayout ? $latestPayout->only(['id', 'statut', 'montant', 'reference_virement', 'motif_rejet']) : null,
                'latest_open_litige' => $latestOpenLitige ? $latestOpenLitige->only(['id', 'statut', 'sous_commande_id']) : null,
                'reconcile' => LedgerService::reconcileReport(),
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'set_shipping_age':
            $scId = (int) ($argv[2] ?? 0);
            $hoursAgo = (int) ($argv[3] ?? 10);
            $sc = SousCommande::findOrFail($scId);
            $ts = now()->subHours($hoursAgo);
            $sc->update([
                'statut' => 'en_livraison',
                'en_livraison_at' => $ts,
            ]);
            Commande::where('id', $sc->commande_id)->update([
                'payee_at' => $ts->copy()->subMinutes(10),
            ]);
            echo json_encode(['ok' => true, 'sc_id' => $sc->id, 'en_livraison_at' => $ts->toIso8601String()]) . PHP_EOL;
            break;

        case 'reconcile':
            echo json_encode(LedgerService::reconcileReport(), JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'cleanup':
            $counts = cleanupTestEntities();
            $counts['reconcile'] = LedgerService::reconcileReport();
            echo json_encode($counts, JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        default:
            fwrite(STDERR, json_encode(['error' => "Action inconnue: {$action}"]) . PHP_EOL);
            exit(1);
    }
} catch (\Throwable $e) {
    fwrite(STDERR, json_encode([
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]) . PHP_EOL);
    exit(1);
}
