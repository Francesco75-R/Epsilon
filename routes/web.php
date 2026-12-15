<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use App\Http\Controllers\insert_users;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AnnonceController;
use App\Http\Controllers\AvisController;
use App\Http\Controllers\FavoriController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PanierController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientTransactionController;
use App\Http\Controllers\LivraisonController;
use App\Http\Controllers\RemboursementController;
use App\Http\Controllers\VendeurWalletController;
use App\Http\Controllers\VendeurValidationController;
use App\Http\Controllers\MesInfosController;
use App\Http\Controllers\AdminFinanceController;
use App\Http\Controllers\SignalementController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminForgotPasswordController;
use App\Http\Controllers\AdminResetPasswordController;
use App\Http\Controllers\admin;
use App\Http\Controllers\PageInfoController;

/*
|--------------------------------------------------------------------------
| Web Routes - Epsilon Marketplace
|--------------------------------------------------------------------------
| 1. Page d'accueil publique : Affiche toutes les annonces publiées
| 2. Espace Membre (Dashboard) : Annonces privées, statistiques & publication
| 3. Page client public : Profil et annonces d'un vendeur spécifique
| 4. Authentification & Réinitialisation de mot de passe
*/

// 1. Page d'accueil publique (Annonces globales de tous les utilisateurs)
Route::get('/', [AnnonceController::class, 'index'])
    ->middleware('throttle:search')
    ->name('home');

// Pages institutionnelles du footer (À propos & Sécurité / Conseils)
Route::get('/a-propos', [PageInfoController::class, 'aPropos'])->name('pages.a-propos');
Route::get('/securite-conseils', [PageInfoController::class, 'securiteConseils'])->name('pages.securite-conseils');

// Changement de langue global (fr, en, de, es, zh)
Route::get('/lang/{locale}', function (Request $request, string $locale) {
    if (!in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED_LOCALES, true)) {
        abort(404);
    }

    $request->session()->put('locale', $locale);
    App::setLocale($locale);

    $user = Auth::user();
    if ($user instanceof \App\Models\User) {
        $user->update(['langue' => $locale]);
    }

    return redirect()->back(fallback: url('/'))->withCookie(
        cookie('locale', $locale, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax')
    );
})->name('lang.switch');

// 2. Authentification (Connexion & Déconnexion)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-sensitive')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// 3. Inscription Utilisateur & Vérification par Code OTP à 6 chiffres
Route::post('/insert_client', [insert_users::class, 'store'])->middleware('throttle:auth-sensitive')->name('insert_client.store');
Route::post('/register-client', [insert_users::class, 'store'])->middleware('throttle:auth-sensitive')->name('register.store');
Route::get('/verify-email-otp', [AuthController::class, 'showVerifyEmailOtp'])->name('verification.otp.form');
Route::post('/verify-email-otp', [AuthController::class, 'verifyEmailOtp'])->middleware('throttle:auth-sensitive')->name('verification.otp.submit');
Route::post('/verify-email-otp/resend', [AuthController::class, 'resendEmailOtp'])->middleware('throttle:auth-sensitive')->name('verification.otp.resend');

// 4. Espace Administration (Connexion, Inscription, Console Glassmorphism protégée par AdminMiddleware)
Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:auth-sensitive')->name('admin.login.post');
    Route::post('/register', [AdminAuthController::class, 'register'])->middleware('throttle:auth-sensitive')->name('admin.register.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    // Réinitialisation de mot de passe Administrateur avec Code OTP par email
    Route::get('/forgot-password', [AdminForgotPasswordController::class, 'showLinkRequestForm'])->name('admin.password.request');
    Route::post('/forgot-password', [AdminForgotPasswordController::class, 'sendResetOtp'])->middleware('throttle:auth-sensitive')->name('admin.password.email');
    Route::get('/forgot-password/verify-otp', [AdminForgotPasswordController::class, 'showOtpForm'])->name('admin.password.otp.form');
    Route::post('/forgot-password/verify-otp', [AdminForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:auth-sensitive')->name('admin.password.otp.verify');
    Route::post('/forgot-password/resend-otp', [AdminForgotPasswordController::class, 'resendResetOtp'])->middleware('throttle:auth-sensitive')->name('admin.password.otp.resend');
    Route::get('/forgot-password/reset-password', [AdminResetPasswordController::class, 'showResetPasswordForm'])->name('admin.password.reset.form');
    Route::post('/forgot-password/reset-password', [AdminResetPasswordController::class, 'submitNewPassword'])->middleware('throttle:auth-sensitive')->name('admin.password.reset.submit');

    // Routes protégées de l'Administration
    Route::middleware('admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        // Assignation Vendeur & Gestion Utilisateurs
        Route::post('/users/assign-vendeur/{id?}', [AdminDashboardController::class, 'assignVendeur'])->name('admin.users.assign-vendeur');
        Route::get('/users', [AdminDashboardController::class, 'users'])->name('admin.users.index');
        Route::post('/users/{id}/revoke-vendeur', [AdminDashboardController::class, 'revokeVendeur'])->name('admin.users.revoke-vendeur');
        Route::delete('/users/{id}', [AdminDashboardController::class, 'destroyUser'])->name('admin.users.destroy');
        Route::get('/vendeurs', [AdminDashboardController::class, 'vendeurs'])->name('admin.users.vendeurs');

        // Vérifications KYC
        Route::get('/verifications', [AdminDashboardController::class, 'verifications'])->name('admin.verifications.index');
        Route::post('/verifications/{id}/approve', [AdminDashboardController::class, 'approveVerification'])->name('admin.verifications.approve');
        Route::post('/verifications/{id}/reject', [AdminDashboardController::class, 'rejectVerification'])->name('admin.verifications.reject');

        // Signalements & Sanctions
        Route::get('/signalements', [AdminDashboardController::class, 'signalements'])->name('admin.signalements.index');
        Route::patch('/signalements/{id}', [AdminDashboardController::class, 'updateSignalement'])->name('admin.signalements.update');
        Route::post('/signalements/{id}/warn', [AdminDashboardController::class, 'warnSeller'])->name('admin.signalements.warn');

        // Annonces (avec filtre par catégorie)
        Route::get('/annonces', [AdminDashboardController::class, 'annonces'])->name('admin.annonces.index');
        Route::delete('/annonces/{id}', [AdminDashboardController::class, 'destroyAnnonce'])->name('admin.annonces.destroy');

        // Rapports & Journal d'activité
        Route::get('/rapports', [AdminDashboardController::class, 'rapports'])->name('admin.rapports');
        Route::get('/journal', [AdminDashboardController::class, 'journal'])->name('admin.journal');

        // Finances, Séquestre Stripe, Retraits Vendeurs (RIB) & Litiges
        Route::get('/portefeuille', [AdminFinanceController::class, 'portefeuille'])->name('admin.portefeuille');
        Route::get('/transactions', [AdminFinanceController::class, 'transactions'])->name('admin.transactions');
        Route::get('/transactions/commande/{commande}', [AdminFinanceController::class, 'commandeDetail'])->whereNumber('commande')->name('admin.transactions.commande');
        Route::get('/retraits', [AdminFinanceController::class, 'retraits'])->name('admin.retraits');
        Route::post('/retraits/{payout}/approuver', [AdminFinanceController::class, 'approveRetrait'])->whereNumber('payout')->name('admin.retraits.approuver');
        Route::post('/retraits/{payout}/payer', [AdminFinanceController::class, 'payRetrait'])->whereNumber('payout')->name('admin.retraits.payer');
        Route::post('/retraits/{payout}/rejeter', [AdminFinanceController::class, 'rejectRetrait'])->whereNumber('payout')->name('admin.retraits.rejeter');
        Route::get('/litiges', [AdminFinanceController::class, 'litiges'])->name('admin.litiges');
        Route::post('/litiges/{litige}/resoudre', [AdminFinanceController::class, 'resolveLitige'])->whereNumber('litige')->name('admin.litiges.resoudre');
    });
});

// Alias pour compatibilité avec l'ancienne route
Route::post('/admin', [admin::class, 'store'])->name('admin.store');

// 5. Réinitialisation du mot de passe Client avec Code OTP à 6 chiffres (3 Étapes)
// Étape 1 : Saisie de l'e-mail et envoi du code OTP
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetOtp'])->middleware('throttle:auth-sensitive')->name('password.email');

// Étape 2 : Saisie et validation du code OTP à 6 chiffres
Route::get('/forgot-password/verify-otp', [ForgotPasswordController::class, 'showOtpForm'])->name('password.otp.form');
Route::post('/forgot-password/verify-otp', [ForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:auth-sensitive')->name('password.otp.verify');
Route::post('/forgot-password/resend-otp', [ForgotPasswordController::class, 'resendResetOtp'])->middleware('throttle:auth-sensitive')->name('password.otp.resend');

// Étape 3 : Saisie du nouveau mot de passe et confirmation
Route::get('/forgot-password/reset-password', [ResetPasswordController::class, 'showResetPasswordForm'])->name('password.reset.form');
Route::post('/forgot-password/reset-password', [ResetPasswordController::class, 'submitNewPassword'])->middleware('throttle:auth-sensitive')->name('password.reset.submit');

Route::post('/panier/ajouter', [PanierController::class, 'store'])->middleware('throttle:listings-write')->name('panier.store');

// 5. Espace Membre (Dashboard, Mes Annonces, Vérification Vendeur & Mon Profil - Réservé aux connectés)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AnnonceController::class, 'dashboard'])->name('dashboard');
    Route::get('/annonces/create', [AnnonceController::class, 'create'])->name('annonces.create');
    Route::post('/annonces/store', [AnnonceController::class, 'store'])->middleware('throttle:listings-write')->name('annonces.store');
    Route::get('/annonces/{annonce}/modifier', [AnnonceController::class, 'edit'])->whereNumber('annonce')->name('annonces.edit');
    Route::put('/annonces/{annonce}', [AnnonceController::class, 'update'])->whereNumber('annonce')->middleware('throttle:listings-write')->name('annonces.update');
    Route::delete('/annonces/{id}', [AnnonceController::class, 'destroy'])->middleware('throttle:listings-write')->name('annonces.destroy');

    // Gestion du Panier (Dashboard & Ajouts dynamiques)
    Route::get('/dashboard/panier', [PanierController::class, 'index'])->name('panier.index');
    Route::get('/panier', [PanierController::class, 'index'])->name('panier.alias');
    Route::patch('/panier/{id}', [PanierController::class, 'update'])->middleware('throttle:listings-write')->name('panier.update');
    Route::delete('/panier/{id}', [PanierController::class, 'destroy'])->middleware('throttle:listings-write')->name('panier.destroy');
    Route::delete('/panier', [PanierController::class, 'clear'])->middleware('throttle:listings-write')->name('panier.clear');

    // Gestion des Favoris (Dashboard & Bascule cœur)
    Route::get('/dashboard/favoris', [FavoriController::class, 'index'])->name('favoris.index');
    Route::post('/favoris/toggle', [FavoriController::class, 'toggle'])->middleware('throttle:listings-write')->name('favoris.toggle');
    Route::delete('/favoris/{id}', [FavoriController::class, 'destroy'])->middleware('throttle:listings-write')->name('favoris.destroy');

    // Gestion des Signalements (Dashboard & Envoi public)
    Route::get('/dashboard/signalements', [SignalementController::class, 'index'])->name('signalements.index');
    Route::get('/signalements', [SignalementController::class, 'index'])->name('signalements.alias');
    Route::post('/signalements', [SignalementController::class, 'store'])->middleware('throttle:reports')->name('signalements.store');

    // Messagerie Acheteur <-> Vendeur (Dashboard)
    Route::get('/dashboard/messages', [MessageController::class, 'index'])->name('dashboard.messages');
    Route::post('/dashboard/messages', [MessageController::class, 'store'])->middleware('throttle:messaging')->name('messages.store');

    Route::post('/profile/update', [AuthController::class, 'updateProfile'])->middleware('throttle:listings-write')->name('profile.update');

    // Vérification de compte (Mutation Client -> Vendeur)
    Route::get('/profile/verify', [VerificationController::class, 'create'])->name('verification.create');
    Route::post('/profile/verify', [VerificationController::class, 'store'])->middleware('throttle:listings-write')->name('verification.store');

    // Paiement par carte bancaire Stripe Checkout (Séquestre) & Commandes
    Route::post('/checkout/stripe', [CheckoutController::class, 'checkout'])->middleware('throttle:listings-write')->name('checkout.stripe');
    Route::get('/checkout/stripe/success', [CheckoutController::class, 'stripeSuccess'])->name('checkout.stripe.success');
    Route::get('/checkout/stripe/cancel/{commande?}', [CheckoutController::class, 'stripeCancel'])->whereNumber('commande')->name('checkout.stripe.cancel');
    Route::get('/dashboard/commandes', [CheckoutController::class, 'index'])->name('commandes.index');
    Route::get('/dashboard/commandes/{commande}/recu', [CheckoutController::class, 'downloadReceipt'])->whereNumber('commande')->name('commandes.receipt');
    Route::post('/sous-commandes/{sousCommande}/avis', [AvisController::class, 'store'])->name('avis.store');
    Route::put('/sous-commandes/{sousCommande}/avis', [AvisController::class, 'update'])->name('avis.update');
    Route::post('/dashboard/commandes/sous-commande/{id}/expedier', [LivraisonController::class, 'markInDelivery'])->whereNumber('id')->middleware('throttle:listings-write')->name('livraison.mark-shipping');
    Route::post('/dashboard/commandes/sous-commande/{id}/litige', [LivraisonController::class, 'openDispute'])->whereNumber('id')->middleware('throttle:listings-write')->name('sous_commandes.litige');

    // Remboursements & Litiges Client (carte bancaire Stripe, règle des 72h)
    Route::get('/dashboard/remboursements', [RemboursementController::class, 'index'])->name('remboursements.index');
    Route::post('/dashboard/remboursements', [RemboursementController::class, 'store'])->middleware('throttle:listings-write')->name('remboursements.store');

    // Journal financier acheteur (tous membres)
    Route::get('/dashboard/transactions', [ClientTransactionController::class, 'index'])->name('transactions.index');
    Route::get('/dashboard/transactions/{transaction}', [ClientTransactionController::class, 'show'])->whereNumber('transaction')->name('transactions.show');

    // Validation de livraison Vendeur (« Nouveau » / « Déjà validé », régénération de lien & renvoi e-mail)
    Route::get('/dashboard/validation', [VendeurValidationController::class, 'index'])->name('validation.index');
    Route::post('/dashboard/validation/{sousCommande}/regenerer-lien', [VendeurValidationController::class, 'regenerateToken'])->whereNumber('sousCommande')->middleware('throttle:listings-write')->name('validation.regenerate');
    Route::post('/dashboard/validation/{sousCommande}/renvoyer-email', [VendeurValidationController::class, 'resendEmail'])->whereNumber('sousCommande')->middleware('throttle:resend-validation-email')->name('validation.resend-email');

    // Mes infos vendeur (gestion sécurisée du RIB avec mot de passe actuel)
    Route::get('/dashboard/mes-infos', [MesInfosController::class, 'index'])->name('mes-infos.index');
    Route::post('/dashboard/mes-infos/rib', [MesInfosController::class, 'storeRib'])->middleware('throttle:listings-write')->name('mes-infos.rib.store');
    Route::put('/dashboard/mes-infos/rib/{compte}', [MesInfosController::class, 'updateRib'])->whereNumber('compte')->middleware('throttle:listings-write')->name('mes-infos.rib.update');
    Route::delete('/dashboard/mes-infos/rib/{compte}', [MesInfosController::class, 'destroyRib'])->whereNumber('compte')->middleware('throttle:listings-write')->name('mes-infos.rib.destroy');

    // Portefeuille Vendeur, RIB bancaire chiffré, Journal & Retraits manuels
    Route::get('/dashboard/portefeuille', [VendeurWalletController::class, 'index'])->name('portefeuille.index');
    Route::get('/dashboard/portefeuille/journal', [VendeurWalletController::class, 'journal'])->name('portefeuille.journal');
    Route::post('/dashboard/portefeuille/comptes-bancaires', [VendeurWalletController::class, 'storeBankAccount'])->middleware('throttle:listings-write')->name('portefeuille.rib.store');
    Route::put('/dashboard/portefeuille/comptes-bancaires/{compte}', [VendeurWalletController::class, 'updateBankAccount'])->whereNumber('compte')->middleware('throttle:listings-write')->name('portefeuille.rib.update');
    Route::delete('/dashboard/portefeuille/comptes-bancaires/{compte}', [VendeurWalletController::class, 'destroyBankAccount'])->whereNumber('compte')->middleware('throttle:listings-write')->name('portefeuille.rib.destroy');
    Route::post('/dashboard/portefeuille/retirer', [VendeurWalletController::class, 'withdraw'])->middleware('throttle:listings-write')->name('portefeuille.withdraw');
});

// Webhook Stripe officiel (vérification de signature cryptographique obligatoire) & Validation livreur mobile
Route::post('/stripe/webhook', [CheckoutController::class, 'stripeWebhook'])->name('stripe.webhook');
Route::get('/livraison/valider/{delivery_token}', [LivraisonController::class, 'show'])->name('livraison.show');
Route::post('/livraison/valider/{delivery_token}', [LivraisonController::class, 'validateCode'])->middleware('throttle:delivery-code')->name('livraison.validate');

// Fiche publique d'annonce & comptage des vues anti-spam
Route::get('/annonces/{annonce}/connexion-requise/{action}', [AnnonceController::class, 'connexionRequise'])
    ->whereNumber('annonce')
    ->whereIn('action', ['favori', 'signaler'])
    ->middleware('throttle:30,1')
    ->name('annonces.connexion-requise');
Route::get('/annonces/{id}', [AnnonceController::class, 'show'])->whereNumber('id')->name('annonces.show');
Route::get('/annonces/{annonce}/photos', [AnnonceController::class, 'photos'])->whereNumber('annonce')->name('annonces.photos');
Route::post('/annonces/{id}/vue', [AnnonceController::class, 'recordView'])->whereNumber('id')->name('annonces.view');

// 6. Validation / Rejet d'une demande de vendeur par l'Administration (compatibilité routes directes)
Route::middleware('admin')->group(function () {
    Route::post('/verifications/{id}/valider', [VerificationController::class, 'valider'])->name('verification.valider');
    Route::post('/verifications/{id}/rejeter', [VerificationController::class, 'rejeter'])->name('verification.rejeter');
});

// 6. Page client public (Profil d'un vendeur et ses annonces mises en vente)
Route::get('/page-client/{id?}', [AnnonceController::class, 'showClientProfile'])
    ->middleware('throttle:search')
    ->name('page_client');
Route::get('/client/{id?}', [AnnonceController::class, 'showClientProfile'])
    ->middleware('throttle:search');
Route::get('/espace-client', function () {
    return redirect()->route('dashboard');
});

// 7. Route de validation d'envoi d'e-mail de test via SMTP Gmail
Route::get('/test-email', function () {
    try {
        Mail::raw('Test d\'envoi d\'e-mail réussi depuis la plateforme Epsilon via Gmail !', function ($message) {
            $message->to('amenouglofrancesco0@gmail.com')
                ->subject('Test SMTP Gmail Epsilon');
        });
        return response()->json([
            'status' => 'success',
            'message' => 'E-mail envoyé avec succès ! Vérifiez votre boîte Gmail.'
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
})->name('test.email');

// 8. Route Fallback (Catch-All) : Capture toute URL non enregistrée et renvoie un statut 404 propre
Route::fallback(function () {
    if (request()->expectsJson() || request()->is('api/*')) {
        return response()->json([
            'status'  => 'error',
            'code'    => 404,
            'message' => 'La ressource ou la route demandée est introuvable sur Epsilon.'
        ], 404);
    }

    return response()->view('errors.404', [], 404);
});
