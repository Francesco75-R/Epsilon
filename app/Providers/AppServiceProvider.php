<?php

namespace App\Providers;

use App\Mail\AppsScriptTransport;
use App\Models\Annonce;
use App\Policies\AnnoncePolicy;
use App\Models\Favori;
use App\Models\Litige;
use App\Models\Message;
use App\Models\Panier;
use App\Models\Payout;
use App\Models\Signalement;
use App\Models\SousCommande;
use App\Models\Transaction;
use App\Models\VendeurCompteBancaire;
use App\Models\Verification;
use App\Models\Wallet;
use App\Policies\CompteBancairePolicy;
use App\Policies\PayoutPolicy;
use App\Policies\SousCommandePolicy;
use App\Policies\TransactionPolicy;
use App\Policies\WalletPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('appsscript', function (array $config) {
            return new AppsScriptTransport(
                (string) config('services.apps_script.url'),
                (string) config('services.apps_script.secret'),
                max(25, (int) config('services.apps_script.timeout', 10)),
                (string) config('mail.from.name', 'TogoTroc'),
            );
        });

        if ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Schema::defaultStringLength(191);
        $this->configureRateLimiting();

        Gate::policy(Wallet::class, WalletPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);
        Gate::policy(Payout::class, PayoutPolicy::class);
        Gate::policy(VendeurCompteBancaire::class, CompteBancairePolicy::class);
        Gate::policy(SousCommande::class, SousCommandePolicy::class);
        Gate::policy(Annonce::class, AnnoncePolicy::class);

        // Partage des compteurs Panier (non vus header vs total sidebar),
        // Favoris (non vus header vs total sidebar) et annonces de l'utilisateur connecté.
        View::composer([
            'layouts.header',
            'layouts.header_index',
            'layouts.dashboard',
            'layouts.app',
            'layouts.acueil',
            'components.dashboard.sidebar',
            'partials.dashboard_sidebar',
            'partials.dashboard_header',
            'dashboard',
            'dashboard.*',
            'index',
            'page_client',
            'panier.*',
            'favoris.*',
            'signalements.*',
            'messages.*',
            'annonces.*',
            'commandes.*',
            'remboursements.*',
            'portefeuille.*',
            'mes-infos',
            'mes-infos.*',
            'transactions.*',
            'validation.*',
        ], function ($view) {
            $headerCartUnreadCount = 0;
            $headerFavUnreadCount = 0;
            $sidebarCartTotalCount = 0;
            $sidebarFavTotalCount = 0;
            $sidebarAdCount = 0;
            $sidebarSignalementPendingCount = 0;
            $sidebarUnreadMessagesCount = 0;
            $sidebarValidationNouveauCount = 0;
            $sidebarMissingRib = false;
            $userFavoriIds = [];
            $userPanierQuantities = [];

            if (Auth::check()) {
                try {
                    $userId = Auth::id();
                    $authUser = Auth::user();

                    $panierItems = Panier::where('user_id', $userId)
                        ->whereHas('annonce')
                        ->get(['annonce_id', 'quantite', 'vu']);

                    $favoriItems = Favori::where('user_id', $userId)
                        ->whereHas('annonce')
                        ->get(['annonce_id', 'vu']);

                    $headerCartUnreadCount = (int) $panierItems->where('vu', false)->sum('quantite');
                    $sidebarCartTotalCount = (int) $panierItems->sum('quantite');
                    $userPanierQuantities = $panierItems->pluck('quantite', 'annonce_id')->toArray();

                    $headerFavUnreadCount = (int) $favoriItems->where('vu', false)->count();
                    $sidebarFavTotalCount = (int) $favoriItems->count();
                    $userFavoriIds = $favoriItems->pluck('annonce_id')->map(fn ($id) => (int) $id)->toArray();

                    $sidebarAdCount = (int) Annonce::where('user_id', $userId)->count();
                    $sidebarSignalementPendingCount = (int) Signalement::where('user_id', $userId)
                        ->where('statut', 'en_attente')
                        ->count();
                    $sidebarUnreadMessagesCount = (int) Message::where('receiver_id', $userId)
                        ->where('lu', false)
                        ->count();

                    if (($authUser->profil ?? 'client') === 'vendeur') {
                        $sidebarValidationNouveauCount = (int) \App\Models\SousCommande::where('vendeur_id', $userId)
                            ->where('legacy', false)
                            ->whereIn('statut', ['en_preparation', 'en_livraison'])
                            ->count();
                        $sidebarMissingRib = !VendeurCompteBancaire::where('user_id', $userId)->exists();
                    }
                } catch (\Throwable $e) {
                    Log::warning('Impossible de charger les compteurs Panier/Favoris/Signalements : ' . $e->getMessage());
                }
            }

            $view->with([
                'headerCartUnreadCount' => $headerCartUnreadCount,
                'headerFavUnreadCount' => $headerFavUnreadCount,
                'headerMessagesUnreadCount' => $sidebarUnreadMessagesCount,
                'sidebarCartTotalCount' => $sidebarCartTotalCount,
                'sidebarFavTotalCount' => $sidebarFavTotalCount,
                'sidebarAdCount' => $sidebarAdCount,
                'sidebarSignalementPendingCount' => $sidebarSignalementPendingCount,
                'sidebarUnreadMessagesCount' => $sidebarUnreadMessagesCount,
                'sidebarValidationNouveauCount' => $sidebarValidationNouveauCount,
                'sidebarMissingRib' => $sidebarMissingRib,
                'userFavoriIds' => $userFavoriIds,
                'userPanierQuantities' => $userPanierQuantities,
            ]);
        });

        // Partage des compteurs et catégories dynamiques pour l'interface Admin Glassmorphism
        View::composer([
            'layouts.admin',
            'components.dashboard.sidebar',
            'admin.dashboard',
            'admin.verifications',
            'admin.rapports',
            'admin.users',
            'admin.vendeurs',
            'admin.signalements',
            'admin.annonces',
            'admin.journal',
            'admin.portefeuille',
            'admin.transactions',
            'admin.retraits',
            'admin.litiges',
        ], function ($view) {
            $adminPendingKycCount = 0;
            $adminOpenSignalementsCount = 0;
            $adminPendingPayoutsCount = 0;
            $adminOpenLitigesCount = 0;
            $adminTotalAnnoncesCount = 0;
            $adminSidebarCategories = collect();
            $adminHeaderAlerts = collect();

            try {
                $adminPendingKycCount = (int) Verification::pending()->count();
                $adminOpenSignalementsCount = (int) Signalement::where('statut', 'en_attente')->count();
                $adminPendingPayoutsCount = (int) Payout::whereIn('statut', ['demande', 'approuve'])->count();
                $adminOpenLitigesCount = (int) Litige::where('statut', 'ouvert')->count();
                $adminTotalAnnoncesCount = (int) Annonce::count();
                $adminSidebarCategories = Annonce::selectRaw('categorie, COUNT(*) as total')
                    ->groupBy('categorie')
                    ->orderByDesc('total')
                    ->get();

                $recentKycAlerts = Verification::with('user')
                    ->pending()
                    ->latest('created_at')
                    ->limit(3)
                    ->get()
                    ->map(fn (Verification $v) => [
                        'type' => 'kyc',
                        'title' => __('KYC') . ' : ' . trim(($v->user?->prenom ?? '') . ' ' . ($v->user?->nom ?? __('Utilisateur') . " #{$v->user_id}")),
                        'sub' => __('En attente de validation'),
                        'url' => route('admin.verifications.index', ['status' => 'pending']),
                    ]);

                $recentSigAlerts = Signalement::with('annonce')
                    ->where('statut', 'en_attente')
                    ->latest()
                    ->limit(3)
                    ->get()
                    ->map(fn (Signalement $s) => [
                        'type' => 'signalement',
                        'title' => __('Signalement') . ' : ' . __($s->motif),
                        'sub' => $s->annonce ? $s->annonce->titre : __('Signalement général'),
                        'url' => route('admin.signalements.index', ['statut' => 'en_attente']),
                    ]);

                $adminHeaderAlerts = $recentKycAlerts->concat($recentSigAlerts);
            } catch (\Throwable $e) {
                Log::warning('Impossible de charger les indicateurs admin : ' . $e->getMessage());
            }

            $view->with([
                'adminPendingKycCount' => $adminPendingKycCount,
                'adminOpenSignalementsCount' => $adminOpenSignalementsCount,
                'adminPendingPayoutsCount' => $adminPendingPayoutsCount,
                'adminOpenLitigesCount' => $adminOpenLitigesCount,
                'adminTotalAnnoncesCount' => $adminTotalAnnoncesCount,
                'adminSidebarCategories' => $adminSidebarCategories,
                'adminHeaderAlerts' => $adminHeaderAlerts,
            ]);
        });
    }

    /**
     * Configure les limiteurs de débit (Rate Limiting) applicatifs sur TogoTroc.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('global-web', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth-sensitive', function (Request $request) {
            return Limit::perMinute(6)->by($request->ip());
        });

        RateLimiter::for('search', function (Request $request) {
            if ($request->filled('q') || $request->filled('categorie') || $request->filled('lieu')) {
                return Limit::perMinute(40)->by($request->user()?->id ?: $request->ip());
            }

            return Limit::none();
        });

        RateLimiter::for('messaging', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('reports', function (Request $request) {
            return Limit::perHour(8)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('listings-write', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('delivery-code', function (Request $request) {
            return [
                Limit::perMinute(20)->by((string) $request->ip()),
                Limit::perMinute(8)->by($request->ip() . '|' . (string) $request->route('delivery_token')),
            ];
        });

        RateLimiter::for('resend-validation-email', function (Request $request) {
            $userId = $request->user()?->id ?? $request->ip();
            $scParam = $request->route('sousCommande');
            $scId = is_object($scParam) ? $scParam->id : (string) $scParam;

            return Limit::perMinute(1)->by($userId . '|' . $scId);
        });
    }
}
