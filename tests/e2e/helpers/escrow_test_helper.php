<?php

require __DIR__ . '/../../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\CheckoutController;
use App\Models\Annonce;
use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Panier;
use App\Models\Payout;
use App\Models\Remboursement;
use App\Models\SousCommande;
use App\Models\User;
use App\Models\VendeurPayoutMethod;
use App\Services\QrCodeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

$action = $argv[1] ?? '';

function cleanAllTestAccounts(): array
{
    $testUsers = User::where('email', 'like', 'pw_%@epsilon.test')
        ->orWhere('email', 'like', 'escrow_test_%@epsilon.test')
        ->get();

    $deletedUsersCount = 0;
    foreach ($testUsers as $u) {
        $cmdIds = Commande::where('client_id', $u->id)->pluck('id')->all();
        $scIds = SousCommande::whereIn('commande_id', $cmdIds)
            ->orWhere('vendeur_id', $u->id)
            ->pluck('id')
            ->all();

        if (!empty($scIds)) {
            Remboursement::whereIn('sous_commande_id', $scIds)->delete();
            CommandeItem::whereIn('sous_commande_id', $scIds)->delete();
            SousCommande::whereIn('id', $scIds)->delete();
        }
        if (!empty($cmdIds)) {
            Commande::whereIn('id', $cmdIds)->delete();
        }
        Remboursement::where('client_id', $u->id)->delete();
        Payout::where('vendeur_id', $u->id)->delete();
        VendeurPayoutMethod::where('user_id', $u->id)->delete();
        Panier::where('user_id', $u->id)->delete();
        Annonce::where('user_id', $u->id)->delete();
        $u->delete();
        $deletedUsersCount++;
    }

    $remaining = User::where('email', 'like', 'pw_%@epsilon.test')
        ->orWhere('email', 'like', 'escrow_test_%@epsilon.test')
        ->count();

    return [
        'deleted_users_count' => $deletedUsersCount,
        'remaining_test_users' => $remaining,
    ];
}

if ($action === 'setup') {
    cleanAllTestAccounts();

    $suffix = substr(md5((string) microtime(true)), 0, 8);
    $passwordPlain = 'Password123!';

    $vendeur = User::create([
        'nom' => 'VendeurTest',
        'prenom' => 'Koffi',
        'email' => "pw_escrow_seller_{$suffix}@epsilon.test",
        'telephone' => '+22890112233',
        'password' => Hash::make($passwordPlain),
        'role' => 'utilisateur',
        'profil' => 'vendeur',
        'statut_verification' => 'verifie',
        'solde_en_attente' => 0,
        'solde_disponible' => 0,
        'langue' => 'fr',
    ]);

    $vendeur->forceFill(['email_verified_at' => now()])->save();

    $client = User::create([
        'nom' => 'ClientTest',
        'prenom' => 'Ama',
        'email' => "pw_escrow_buyer_{$suffix}@epsilon.test",
        'telephone' => '+22891223344',
        'password' => Hash::make($passwordPlain),
        'role' => 'utilisateur',
        'profil' => 'client',
        'solde_en_attente' => 0,
        'solde_disponible' => 0,
        'langue' => 'fr',
    ]);
    $client->forceFill(['email_verified_at' => now()])->save();

    $annonce = Annonce::create([
        'titre' => "Smartphone Escrow Test {$suffix}",
        'description' => 'Annonce de test E2E Playwright pour le flux séquestre FedaPay et livraison par code/QR.',
        'prix' => 15000,
        'categorie' => 'Électronique',
        'etat' => 'Neuf',
        'lieu' => 'Lomé',
        'photos' => json_encode(['photo/default.png']),
        'statut' => 'disponible',
        'stock' => 5,
        'user_id' => $vendeur->id,
    ]);

    // Pré-remplir le panier avec 2 unités (total = 30 000 FCFA)
    Panier::create([
        'user_id' => $client->id,
        'annonce_id' => $annonce->id,
        'quantite' => 2,
        'is_read' => false,
    ]);

    echo json_encode([
        'vendeur_id' => $vendeur->id,
        'vendeur_email' => $vendeur->email,
        'client_id' => $client->id,
        'client_email' => $client->email,
        'password' => $passwordPlain,
        'annonce_id' => $annonce->id,
        'initial_stock' => 5,
        'ordered_qty' => 2,
        'expected_total' => 30000,
    ]);
    exit(0);
}

if ($action === 'inspect_order') {
    $clientId = (int) ($argv[2] ?? 0);
    $annonceId = (int) ($argv[3] ?? 0);

    $commande = Commande::with('sousCommandes.vendeur', 'sousCommandes.items.annonce')
        ->where('client_id', $clientId)
        ->latest('id')
        ->first();

    if (!$commande) {
        echo json_encode(['found' => false]);
        exit(0);
    }

    /** @var SousCommande|null $sc */
    $sc = $commande->sousCommandes->first();
    $annonce = Annonce::find($annonceId);
    $vendeur = $sc ? User::find($sc->vendeur_id) : null;

    // Test idempotence: calling finalizeApprovedOrder a second time must return 'already_paid' and NOT re-send email
    /** @var CheckoutController $ctrl */
    $ctrl = app(CheckoutController::class);
    $secondCall = $ctrl->finalizeApprovedOrder($commande->id, $commande->fedapay_transaction_id);

    // Verify QR Code & 6-digit delivery code generation used by the unique email
    $qrPayload = $sc ? QrCodeService::makePayload($commande->reference, (int) $sc->id, (string) $sc->delivery_code) : '';
    $qrBase64 = $qrPayload ? QrCodeService::generatePngBase64($qrPayload, 5, 2) : '';

    echo json_encode([
        'found' => true,
        'commande_id' => $commande->id,
        'reference' => $commande->reference,
        'transaction_id' => $commande->fedapay_transaction_id,
        'payment_method' => $commande->payment_method,
        'statut_paiement' => $commande->statut_paiement,
        'email_envoye' => (bool) $commande->email_envoye,
        'montant_total' => (float) $commande->montant_total,
        'fedapay_transaction_id' => $commande->fedapay_transaction_id,
        'second_finalize_state' => $secondCall['state'] ?? null,
        'single_email_lock_verified' => ((bool) $commande->email_envoye === true && ($secondCall['state'] ?? '') === 'already_paid'),
        'qr_payload' => $qrPayload,
        'qr_has_valid_png_base64' => str_starts_with($qrBase64, 'data:image/png;base64,iVBOR'),
        'sous_commande' => $sc ? [
            'id' => $sc->id,
            'statut' => $sc->statut,
            'delivery_code' => $sc->delivery_code,
            'delivery_token' => $sc->delivery_token,
            'code_attempts' => (int) $sc->code_attempts,
            'delivered_at' => $sc->delivered_at?->toIso8601String(),
            'montant_vendeur' => (float) $sc->montant_vendeur,
        ] : null,
        'annonce_stock' => $annonce ? (int) $annonce->stock : null,
        'panier_count' => Panier::where('user_id', $clientId)->count(),
        'vendeur_solde_en_attente' => $vendeur ? (float) $vendeur->solde_en_attente : null,
        'vendeur_solde_disponible' => $vendeur ? (float) $vendeur->solde_disponible : null,
    ]);
    exit(0);
}

if ($action === 'inspect_suborder') {
    $scId = (int) ($argv[2] ?? 0);
    $sc = SousCommande::with('items.annonce')->findOrFail($scId);
    $vendeur = User::find($sc->vendeur_id);
    $firstAnnonce = $sc->items->first()?->annonce;
    $lastRemb = Remboursement::where('sous_commande_id', $sc->id)->latest('id')->first();
    $lastSellerPayout = $vendeur ? Payout::where('vendeur_id', $vendeur->id)->latest('id')->first() : null;

    echo json_encode([
        'id' => $sc->id,
        'statut' => $sc->statut,
        'delivery_code' => $sc->delivery_code,
        'delivery_token' => $sc->delivery_token,
        'code_attempts' => (int) $sc->code_attempts,
        'delivered_at' => $sc->delivered_at?->toIso8601String(),
        'vendeur_solde_en_attente' => $vendeur ? (float) $vendeur->solde_en_attente : null,
        'vendeur_solde_disponible' => $vendeur ? (float) $vendeur->solde_disponible : null,
        'remboursements_count' => Remboursement::where('sous_commande_id', $sc->id)->count(),
        'last_payout_reference' => $lastRemb?->fedapay_payout_id ?? $lastRemb?->payout_reference,
        'seller_payouts_count' => $vendeur ? Payout::where('vendeur_id', $vendeur->id)->count() : 0,
        'last_seller_payout_reference' => $lastSellerPayout?->fedapay_payout_id ?? $lastSellerPayout?->payout_reference,
        'annonce_stock' => $firstAnnonce ? (int) $firstAnnonce->stock : null,
    ]);
    exit(0);
}

if ($action === 'setup_refund_scenarios') {
    $clientId = (int) ($argv[2] ?? 0);
    $vendeurId = (int) ($argv[3] ?? 0);
    $annonceId = (int) ($argv[4] ?? 0);

    $vendeur = User::findOrFail($vendeurId);
    $annonce = Annonce::findOrFail($annonceId);

    // 1. Sous-commande en_livraison depuis 10h (< 72h -> NON éligible, compte à rebours affiché)
    $cmdRecent = Commande::create([
        'reference' => Commande::generateUniqueReference(),
        'client_id' => $clientId,
        'montant_total' => 15000,
        'fedapay_transaction_id' => 'sbx_tx_recent_' . uniqid(),
        'statut_paiement' => 'payee',
        'email_envoye' => true,
        'paid_at' => now()->subHours(12),
    ]);

    $scRecent = SousCommande::create([
        'commande_id' => $cmdRecent->id,
        'vendeur_id' => $vendeurId,
        'montant_vendeur' => 15000,
        'statut' => 'en_livraison',
        'delivery_code' => SousCommande::generateUniqueDeliveryCode(),
        'delivery_token' => SousCommande::generateUniqueDeliveryToken(),
        'code_attempts' => 0,
        'shipped_at' => now()->subHours(10),
    ]);

    CommandeItem::create([
        'sous_commande_id' => $scRecent->id,
        'annonce_id' => $annonce->id,
        'quantite' => 1,
        'prix_unitaire' => 15000,
    ]);

    // 2. Sous-commande en_livraison depuis 75h (> 72h -> ÉLIGIBLE au remboursement immédiat)
    $cmdExpired = Commande::create([
        'reference' => Commande::generateUniqueReference(),
        'client_id' => $clientId,
        'montant_total' => 15000,
        'fedapay_transaction_id' => 'sbx_tx_expired_' . uniqid(),
        'statut_paiement' => 'payee',
        'email_envoye' => true,
        'paid_at' => now()->subHours(76),
    ]);

    $scExpired = SousCommande::create([
        'commande_id' => $cmdExpired->id,
        'vendeur_id' => $vendeurId,
        'montant_vendeur' => 15000,
        'statut' => 'en_livraison',
        'delivery_code' => SousCommande::generateUniqueDeliveryCode(),
        'delivery_token' => SousCommande::generateUniqueDeliveryToken(),
        'code_attempts' => 0,
        'shipped_at' => now()->subHours(75),
    ]);

    CommandeItem::create([
        'sous_commande_id' => $scExpired->id,
        'annonce_id' => $annonce->id,
        'quantite' => 1,
        'prix_unitaire' => 15000,
    ]);

    // Décrémenter 2 unités de stock pour ces 2 commandes et créditer 30 000 FCFA en solde_en_attente vendeur
    $annonce->stock = max(0, (int) $annonce->stock - 2);
    $annonce->save();

    $vendeur->solde_en_attente = (float) $vendeur->solde_en_attente + 30000;
    $vendeur->saveQuietly();

    echo json_encode([
        'sc_recent_id' => $scRecent->id,
        'sc_recent_code' => $scRecent->delivery_code,
        'sc_expired_id' => $scExpired->id,
        'sc_expired_code' => $scExpired->delivery_code,
        'stock_before_refund' => (int) $annonce->stock,
        'vendeur_pending_before_refund' => (float) $vendeur->solde_en_attente,
    ]);
    exit(0);
}

if ($action === 'cleanup') {
    echo json_encode(cleanAllTestAccounts());
    exit(0);
}

fwrite(STDERR, "Unknown helper action: {$action}\n");
exit(1);
