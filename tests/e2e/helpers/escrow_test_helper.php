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
use App\Services\CommandeService;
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
        DB::table('favoris')->whereIn('user_id', $testUserIds)->delete();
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

            $sellerA = User::create([
                'nom' => 'Alpha',
                'prenom' => 'Kofi',
                'email' => "pw_escrow_sellera_{$suffix}@epsilon.test",
                'telephone' => '+2289022' . random_int(1000, 9999),
                'password' => $hash,
                'profil' => 'vendeur',
                'email_verified_at' => now(),
                'statut_verification' => 'verifie',
            ]);

            $sellerB = User::create([
                'nom' => 'Beta',
                'prenom' => 'Ama',
                'email' => "pw_escrow_sellerb_{$suffix}@epsilon.test",
                'telephone' => '+2289044' . random_int(1000, 9999),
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
            Wallet::firstOrCreate(['user_id' => $sellerA->id], ['type' => 'vendeur']);
            Wallet::firstOrCreate(['user_id' => $sellerB->id], ['type' => 'vendeur']);

            $annonceA = Annonce::create([
                'user_id' => $sellerA->id,
                'titre' => "MacBook Alpha {$suffix}",
                'categorie' => 'Electronique',
                'etat' => 'Neuf',
                'lieu' => 'Lome',
                'photos' => [],
                'prix' => 15000,
                'stock' => 6,
                'description' => 'Produit vendeur Alpha pour test E2E multi-vendeurs Stripe.',
            ]);

            $annonceB = Annonce::create([
                'user_id' => $sellerB->id,
                'titre' => "Casque Beta {$suffix}",
                'categorie' => 'Electronique',
                'etat' => 'Neuf',
                'lieu' => 'Lome',
                'photos' => [],
                'prix' => 10000,
                'stock' => 5,
                'description' => 'Produit vendeur Beta pour test E2E multi-vendeurs Stripe.',
            ]);

            echo json_encode([
                'password' => $passwordPlain,
                'buyer' => [
                    'id' => $buyer->id,
                    'email' => $buyer->email,
                    'telephone' => $buyer->telephone,
                    'full_name' => trim("{$buyer->prenom} {$buyer->nom}"),
                    'masked_name' => 'Paul A.',
                ],
                'seller_a' => ['id' => $sellerA->id, 'email' => $sellerA->email, 'full_name' => trim("{$sellerA->prenom} {$sellerA->nom}")],
                'seller_b' => ['id' => $sellerB->id, 'email' => $sellerB->email, 'full_name' => trim("{$sellerB->prenom} {$sellerB->nom}")],
                'other_user' => ['id' => $otherUser->id, 'email' => $otherUser->email],
                'admin' => ['id' => $admin->id, 'email' => $admin->email],
                'annonce_a' => ['id' => $annonceA->id, 'titre' => $annonceA->titre, 'prix' => (int) $annonceA->prix, 'stock' => (int) $annonceA->stock],
                'annonce_b' => ['id' => $annonceB->id, 'titre' => $annonceB->titre, 'prix' => (int) $annonceB->prix, 'stock' => (int) $annonceB->stock],
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'log_offset':
            $logPath = storage_path('logs/laravel.log');
            $size = file_exists($logPath) ? filesize($logPath) : 0;
            echo json_encode(['offset' => (int) $size], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'emails_since':
            $offset = max(0, (int) ($argv[2] ?? 0));
            $sellerAEmail = (string) ($argv[3] ?? '');
            $sellerBEmail = (string) ($argv[4] ?? '');
            $buyerEmail = (string) ($argv[5] ?? '');

            $logPath = storage_path('logs/laravel.log');
            $chunk = '';
            if (file_exists($logPath) && filesize($logPath) > $offset) {
                $fh = fopen($logPath, 'rb');
                fseek($fh, $offset);
                $chunk = stream_get_contents($fh);
                fclose($fh);
            }

            // Découper par messages MIME journalisés ("To: ...")
            $parts = preg_split('/(?=\[\d{4}-\d{2}-\d{2}[^\]]*\]\s+\w+\.\w+:\s+From:)/', $chunk) ?: [];
            $emails = [];
            foreach ($parts as $rawPart) {
                if (!str_contains($rawPart, 'Message-ID:')) {
                    continue;
                }
                $decoded = quoted_printable_decode($rawPart);
                $decoded = preg_replace(
                    '/(Content-Transfer-Encoding:\s*base64\s*\r?\n)([A-Za-z0-9+\/=\r\n]{200,})/i',
                    "$1[BASE64_ATTACHMENT_OMITTED]\n",
                    $decoded
                ) ?? $decoded;
                $decoded = preg_replace('/\r?\n[ \t]+/', ' ', $decoded) ?? $decoded;
                $to = '';
                if (preg_match('/^To:\s*([^\r\n]+)/m', $decoded, $m)) {
                    $to = trim($m[1]);
                }
                $subject = '';
                if (preg_match('/^Subject:\s*([^\r\n]+)/m', $decoded, $m)) {
                    $subject = trim(mb_decode_mimeheader($m[1]));
                }
                $emails[] = [
                    'to' => $to,
                    'subject' => $subject,
                    'body' => $decoded,
                ];
            }

            $forEmail = fn(string $target) => array_values(array_filter(
                $emails,
                fn($e) => $target !== '' && str_contains(strtolower($e['to']), strtolower($target))
            ));

            echo json_encode([
                'total_logged_emails' => count($emails),
                'buyer_emails' => $forEmail($buyerEmail),
                'seller_a_emails' => $forEmail($sellerAEmail),
                'seller_b_emails' => $forEmail($sellerBEmail),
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
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'sign_webhook':
            $payloadB64 = (string) ($argv[2] ?? '');
            $payload = base64_decode($payloadB64, true);
            $secret = (string) config('services.stripe.webhook_secret', '');
            $timestamp = time();
            $sig = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
            echo json_encode(['header' => "t={$timestamp},v1={$sig}"], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'latest_commande':
            $clientId = (int) ($argv[2] ?? 0);
            $cmd = Commande::with(['sousCommandes.vendeur', 'sousCommandes.items'])
                ->where('client_id', $clientId)
                ->nonLegacy()
                ->latest('id')
                ->firstOrFail();

            $subOrders = [];
            foreach ($cmd->sousCommandes as $sc) {
                $subOrders[] = [
                    'id' => $sc->id,
                    'vendeur_id' => (int) $sc->vendeur_id,
                    'statut' => $sc->statut,
                    'montant' => (int) $sc->montant,
                    'montant_vendeur' => (int) $sc->montant_vendeur,
                    'delivery_code' => $sc->delivery_code,
                    'delivery_token' => $sc->delivery_token,
                    'tentatives_code' => (int) $sc->tentatives_code,
                    'vendeur_notifie_at' => $sc->vendeur_notifie_at?->toIso8601String(),
                    'virement_en_cours_notifie_at' => $sc->virement_en_cours_notifie_at?->toIso8601String(),
                    'qr_png_magic' => $sc->delivery_code
                        ? bin2hex(substr(QrCodeService::generatePngBinary((string) $sc->delivery_code, 7, 3), 0, 8))
                        : null,
                ];
            }

            echo json_encode([
                'id' => $cmd->id,
                'reference' => $cmd->reference,
                'statut' => $cmd->statut,
                'montant_total' => (int) $cmd->montant_total,
                'stripe_session_id' => $cmd->stripe_session_id,
                'email_envoye' => (bool) $cmd->email_envoye,
                'tx_paiement_carte_count' => Transaction::where('commande_id', $cmd->id)->where('type', 'paiement_carte')->count(),
                'sous_commandes' => $subOrders,
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'sc_by_id':
            $scId = (int) ($argv[2] ?? 0);
            $sc = SousCommande::with(['commande', 'litiges', 'remboursements'])->findOrFail($scId);
            echo json_encode([
                'id' => $sc->id,
                'commande_id' => $sc->commande_id,
                'reference' => $sc->commande?->reference,
                'vendeur_id' => (int) $sc->vendeur_id,
                'statut' => $sc->statut,
                'delivery_code' => $sc->delivery_code,
                'delivery_token' => $sc->delivery_token,
                'tentatives_code' => (int) $sc->tentatives_code,
                'vendeur_notifie_at' => $sc->vendeur_notifie_at?->toIso8601String(),
                'virement_en_cours_notifie_at' => $sc->virement_en_cours_notifie_at?->toIso8601String(),
                'auto_payout' => Payout::where('sous_commande_id', $sc->id)->first()?->only([
                    'id', 'statut', 'montant', 'auto', 'rib_snapshot', 'reference_virement', 'motif_rejet', 'notification_payee_at',
                ]),
                'last_litige' => $sc->litiges->sortByDesc('id')->first()?->only(['id', 'statut', 'ouvert_par', 'resolution']),
                'last_remboursement' => $sc->remboursements->sortByDesc('id')->first()?->only(['id', 'statut', 'stripe_refund_id', 'montant']),
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'set_shipping_age':
            $scId = (int) ($argv[2] ?? 0);
            $hoursAgo = (int) ($argv[3] ?? 75);
            $sc = SousCommande::findOrFail($scId);
            $ts = now()->subHours($hoursAgo);
            $sc->update(['statut' => 'en_livraison', 'en_livraison_at' => $ts]);
            Commande::where('id', $sc->commande_id)->update(['payee_at' => $ts->copy()->subMinutes(10)]);
            echo json_encode(['ok' => true], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'state_snapshot':
            $sellerAId = (int) ($argv[2] ?? 0);
            $sellerBId = (int) ($argv[3] ?? 0);
            $annonceAId = (int) ($argv[4] ?? 0);
            $annonceBId = (int) ($argv[5] ?? 0);
            $buyerId = (int) ($argv[6] ?? 0);

            $walletA = Wallet::where('user_id', $sellerAId)->first();
            $walletB = Wallet::where('user_id', $sellerBId)->first();
            $platform = Wallet::where('type', 'plateforme')->first();

            echo json_encode([
                'stock_a' => Annonce::where('id', $annonceAId)->value('stock'),
                'stock_b' => Annonce::where('id', $annonceBId)->value('stock'),
                'wallet_a' => $walletA ? [
                    'solde_sequestre' => (int) $walletA->solde_sequestre,
                    'solde_disponible' => (int) $walletA->solde_disponible,
                    'solde_retrait_en_cours' => (int) $walletA->solde_retrait_en_cours,
                ] : null,
                'wallet_b' => $walletB ? [
                    'solde_sequestre' => (int) $walletB->solde_sequestre,
                    'solde_disponible' => (int) $walletB->solde_disponible,
                ] : null,
                'platform_wallet' => $platform ? [
                    'fonds_sequestre' => (int) $platform->fonds_sequestre,
                    'commissions' => (int) $platform->commissions,
                    'retraits_a_verser' => (int) $platform->retraits_a_verser,
                ] : null,
                'seller_a_first_tx_id' => Transaction::where('user_id', $sellerAId)->orderBy('id')->value('id'),
                'buyer_first_tx_id' => Transaction::where('user_id', $buyerId)->where('partie', 'client')->orderBy('id')->value('id'),
                'latest_payout_a' => Payout::where('user_id', $sellerAId)->latest('id')->first()?->only([
                    'id', 'statut', 'montant', 'auto', 'sous_commande_id', 'rib_snapshot', 'reference_virement', 'motif_rejet', 'notification_payee_at',
                ]),
                'payouts_a_count' => Payout::where('user_id', $sellerAId)->count(),
                'payouts_b_count' => Payout::where('user_id', $sellerBId)->count(),
                'reconcile' => LedgerService::reconcileReport(),
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'test_mail_failure_resilience':
            $scId = (int) ($argv[2] ?? 0);
            $sc = SousCommande::with(['commande.client', 'vendeur', 'items.annonce'])->findOrFail($scId);
            $origNotified = $sc->vendeur_notifie_at;

            $sc->vendeur_notifie_at = null;
            $sc->save();

            $prevMailer = config('mail.default');
            config(['mail.default' => 'nonexistent_broken_mailer_e2e']);
            $failedResult = CommandeService::sendSellerValidationEmailForSubOrder($sc->fresh(), false);
            $afterFailTimestamp = $sc->fresh()->vendeur_notifie_at;

            config(['mail.default' => $prevMailer]);
            $recoveredResult = CommandeService::sendSellerValidationEmailForSubOrder($sc->fresh(), false);
            $afterRecoverTimestamp = $sc->fresh()->vendeur_notifie_at;

            // Un appel supplémentaire sans forceResend reste idempotent et ne renvoie pas
            $idempotentResult = CommandeService::sendSellerValidationEmailForSubOrder($sc->fresh(), false);

            // Restaure si nécessaire
            if ($origNotified && !$afterRecoverTimestamp) {
                $sc->vendeur_notifie_at = $origNotified;
                $sc->save();
            }

            echo json_encode([
                'failed_result' => $failedResult,
                'notifie_after_fail' => $afterFailTimestamp,
                'recovered_result' => $recoveredResult,
                'notifie_after_recover' => $afterRecoverTimestamp?->toIso8601String(),
                'idempotent_result' => $idempotentResult,
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'reconcile':
            echo json_encode(LedgerService::reconcileReport(), JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'etoiles-setup':
            $defaultConn = (string) config('database.default');
            $defaultHost = (string) config("database.connections.{$defaultConn}.host");
            if ($defaultConn !== 'sqlite' && !in_array($defaultHost, ['127.0.0.1', 'localhost'], true)) {
                echo json_encode(['skip' => 'Base non locale : test ignoré'], JSON_THROW_ON_ERROR) . PHP_EOL;
                exit(0);
            }

            if (
                !\Illuminate\Support\Facades\Schema::hasColumn('annonces', 'avis_count')
                || !\Illuminate\Support\Facades\Schema::hasColumn('users', 'vendeur_avis_count')
            ) {
                echo json_encode(['skip' => 'Colonnes du lot 1 absentes'], JSON_THROW_ON_ERROR) . PHP_EOL;
                exit(0);
            }

            cleanupTestEntities();

            $suffix = uniqid();
            $passwordPlain = 'TestPassword123!';
            $hash = Hash::make($passwordPlain);

            $vendeurA = User::create([
                'nom' => 'Alpha',
                'prenom' => 'Kofi',
                'email' => "pw_escrow_etoiles_a_{$suffix}@epsilon.test",
                'telephone' => '+2289061' . random_int(1000, 9999),
                'password' => $hash,
                'profil' => 'vendeur',
                'email_verified_at' => now(),
                'statut_verification' => 'verifie',
            ]);
            DB::table('users')->where('id', $vendeurA->id)->update([
                'vendeur_avis_count' => 8,
                'vendeur_avis_moyenne' => 4.60,
            ]);

            $vendeurB = User::create([
                'nom' => 'Beta',
                'prenom' => 'Ama',
                'email' => "pw_escrow_etoiles_b_{$suffix}@epsilon.test",
                'telephone' => '+2289062' . random_int(1000, 9999),
                'password' => $hash,
                'profil' => 'vendeur',
                'email_verified_at' => now(),
                'statut_verification' => 'verifie',
            ]);
            DB::table('users')->where('id', $vendeurB->id)->update([
                'vendeur_avis_count' => 12,
                'vendeur_avis_moyenne' => 4.20,
            ]);

            $acheteur = User::create([
                'nom' => 'Acheteur',
                'prenom' => 'Paul',
                'email' => "pw_escrow_etoiles_buyer_{$suffix}@epsilon.test",
                'telephone' => '+2289063' . random_int(1000, 9999),
                'password' => $hash,
                'profil' => 'client',
                'email_verified_at' => now(),
                'statut_verification' => 'verifie',
            ]);

            $annonceNotee = Annonce::create([
                'user_id' => $vendeurA->id,
                'titre' => "Article Etoiles {$suffix}",
                'categorie' => 'Electronique',
                'etat' => 'Neuf',
                'lieu' => 'Lomé',
                'photos' => [],
                'prix' => 25000,
                'stock' => 4,
                'description' => 'Annonce notée pour test E2E étoiles.',
            ]);
            DB::table('annonces')->where('id', $annonceNotee->id)->update([
                'avis_count' => 53,
                'avis_moyenne' => 3.50,
            ]);

            $annonceSansAvis = Annonce::create([
                'user_id' => $vendeurA->id,
                'titre' => "Article Sans Avis {$suffix}",
                'categorie' => 'Electronique',
                'etat' => 'Neuf',
                'lieu' => 'Lomé',
                'photos' => [],
                'prix' => 12000,
                'stock' => 2,
                'description' => 'Annonce sans avis pour test E2E étoiles.',
            ]);

            $annonceB = Annonce::create([
                'user_id' => $vendeurB->id,
                'titre' => "Article Beta {$suffix}",
                'categorie' => 'Electronique',
                'etat' => 'Neuf',
                'lieu' => 'Lomé',
                'photos' => [],
                'prix' => 15000,
                'stock' => 3,
                'description' => 'Annonce vendeur B pour test E2E étoiles.',
            ]);

            DB::table('favoris')->insert([
                'user_id' => $acheteur->id,
                'annonce_id' => $annonceNotee->id,
                'vu' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            echo json_encode([
                'password' => $passwordPlain,
                'vendeurA' => ['id' => $vendeurA->id, 'email' => $vendeurA->email],
                'vendeurB' => ['id' => $vendeurB->id, 'email' => $vendeurB->email],
                'acheteur' => ['id' => $acheteur->id, 'email' => $acheteur->email],
                'annonceNotee' => ['id' => $annonceNotee->id, 'titre' => $annonceNotee->titre],
                'annonceSansAvis' => ['id' => $annonceSansAvis->id, 'titre' => $annonceSansAvis->titre],
                'annonceB' => ['id' => $annonceB->id, 'titre' => $annonceB->titre],
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            break;

        case 'etoiles-cleanup':
            $defaultConn = (string) config('database.default');
            $defaultHost = (string) config("database.connections.{$defaultConn}.host");
            if ($defaultConn !== 'sqlite' && !in_array($defaultHost, ['127.0.0.1', 'localhost'], true)) {
                echo json_encode(['skip' => 'Base non locale : nettoyage ignoré'], JSON_THROW_ON_ERROR) . PHP_EOL;
                exit(0);
            }
            echo json_encode(cleanupTestEntities(), JSON_THROW_ON_ERROR) . PHP_EOL;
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
    fwrite(STDERR, json_encode(['error' => $e->getMessage(), 'line' => $e->getLine()]) . PHP_EOL);
    exit(1);
}
