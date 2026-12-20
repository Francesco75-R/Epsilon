<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\AnnonceVue;
use App\Models\Favori;
use App\Models\Message;
use App\Models\Panier;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Contrôleur principal de l'espace d'administration Glassmorphism TogoTroc.
 * Connecté en direct aux tables `users`, `annonces`, `verifications` et `signalements`.
 */
class AdminDashboardController extends Controller
{
    /**
     * Vue d'ensemble principale (/admin/dashboard).
     */
    public function index(Request $request)
    {
        $analytics = $this->buildAnalyticsPayload();

        $recentKyc = Verification::with('user')
            ->pending()
            ->latest('created_at')
            ->limit(6)
            ->get();

        $urgentSignalements = Signalement::with(['user', 'annonce'])
            ->where('statut', 'en_attente')
            ->latest()
            ->limit(4)
            ->get();

        $clientUsers = $this->nonAdminUsersQuery()
            ->where('profil', 'client')
            ->whereHas('verifications', fn ($vq) => $vq->approved())
            ->orderBy('prenom')
            ->orderBy('nom')
            ->get(['id', 'nom', 'prenom', 'email', 'telephone', 'photo', 'created_at']);

        return view('admin.dashboard', array_merge($analytics, [
            'recentKyc' => $recentKyc,
            'urgentSignalements' => $urgentSignalements,
            'clientUsers' => $clientUsers,
        ]));
    }

    /**
     * Assigne manuellement le statut 'vendeur' uniquement si l'utilisateur n'est pas admin
     * et dispose déjà d'un dossier KYC validé (aucune promotion directe sans KYC).
     */
    public function assignVendeur(Request $request, $id = null)
    {
        if ($id !== null) {
            $request->merge(['user_id' => $id]);
        }

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ], [
            'user_id.required' => __('Veuillez sélectionner un utilisateur à promouvoir en Vendeur.'),
            'user_id.exists' => __("L'utilisateur sélectionné est introuvable."),
        ]);

        try {
            /** @var User $user */
            $user = User::findOrFail($validated['user_id']);

            if ($this->isAdminUser($user) || (Auth::guard('web')->check() && (int) Auth::guard('web')->id() === (int) $user->id)) {
                return back()->with('error', __('Action interdite sur un compte administrateur.'));
            }

            if (strtolower((string) $user->profil) === 'vendeur') {
                return back()->with('info', __("L'utilisateur « :name » possède déjà le statut Vendeur.", [
                    'name' => trim("{$user->prenom} {$user->nom}"),
                ]));
            }

            $approvedVerification = Verification::where('user_id', $user->id)
                ->approved()
                ->latest('created_at')
                ->first();

            if (!$approvedVerification) {
                return back()->with('error', __("Promotion impossible : cet utilisateur doit d'abord soumettre et faire valider son dossier dans Vérifications KYC."));
            }

            DB::beginTransaction();

            $user->profil = 'vendeur';
            if (Schema::hasColumn('users', 'carte') && !empty($approvedVerification->carte)) {
                $user->carte = $approvedVerification->carte;
            }
            $user->save();

            DB::commit();

            $emailSent = VerificationController::sendApprovalEmail($user);

            $message = __("Le compte de « :name » a été activé en Vendeur avec succès.", [
                'name' => trim("{$user->prenom} {$user->nom}"),
            ]);
            if ($emailSent) {
                $message .= ' ' . __('Un e-mail de confirmation lui a été envoyé.');
            }

            return back()->with('success', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur assignation vendeur : ' . $e->getMessage(), ['exception' => $e]);

            return back()->with('error', __("Une erreur est survenue lors de l'assignation du statut Vendeur."));
        }
    }

    /**
     * Liste complète et filtrable des vérifications KYC (/admin/verifications).
     */
    public function verifications(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('q', ''));

        $query = Verification::with('user')->latest('created_at');

        if ($statusFilter === 'pending') {
            $query->pending();
        } elseif ($statusFilter === 'approved') {
            $query->approved();
        } elseif ($statusFilter === 'rejected') {
            $query->whereRaw('LOWER(TRIM(status)) IN (?, ?, ?, ?, ?)', Verification::REJECTED_STATUSES);
        }

        if ($search !== '') {
            $query->whereHas('user', function ($uq) use ($search) {
                $uq->where('nom', 'like', "%{$search}%")
                    ->orWhere('prenom', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        $verifications = $query->get();

        $stats = [
            'total' => Verification::count(),
            'pending' => Verification::pending()->count(),
            'approved' => Verification::approved()->count(),
            'rejected' => Verification::whereRaw('LOWER(TRIM(status)) IN (?, ?, ?, ?, ?)', Verification::REJECTED_STATUSES)->count(),
        ];

        return view('admin.verifications', compact('verifications', 'statusFilter', 'search', 'stats'));
    }

    /**
     * Approuve un dossier KYC (`status = 'approved'`, `verified_at = now()`, `user->profil = 'vendeur'`).
     */
    public function approveVerification($id)
    {
        try {
            $verification = Verification::with('user')->findOrFail($id);

            DB::beginTransaction();
            $verification->valider('approved');

            $user = $verification->user;
            if ($user && !$this->isAdminUser($user)) {
                $user->profil = 'vendeur';
                if (Schema::hasColumn('users', 'carte') && !empty($verification->carte)) {
                    $user->carte = $verification->carte;
                }
                $user->save();
            }
            DB::commit();

            $emailSent = $user ? VerificationController::sendApprovalEmail($user) : false;

            $message = 'Dossier KYC approuvé : l\'utilisateur dispose désormais du statut Vendeur.';
            if ($emailSent) {
                $message .= ' Un e-mail d\'acceptation lui a été envoyé.';
            }

            return back()->with('success', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur approbation KYC ID ' . $id . ' : ' . $e->getMessage(), ['exception' => $e]);

            return back()->with('error', 'Impossible d\'approuver ce dossier KYC pour le moment.');
        }
    }

    /**
     * Rejette ou révoque un dossier KYC (`status = 'Rejeté'`, `verified_at = null`, `user->profil = 'client'`).
     */
    public function rejectVerification(Request $request, $id)
    {
        try {
            $verification = Verification::with('user')->findOrFail($id);

            DB::beginTransaction();
            $verification->status = 'Rejeté';
            $verification->verified_at = null;
            $verification->save();

            $user = $verification->user;
            if ($user && !$this->isAdminUser($user)) {
                $user->profil = 'client';
                $user->save();
            }
            DB::commit();

            $motif = trim((string) $request->input(
                'motif',
                "La photo de la pièce d'identité ou le selfie fourni ne répond pas à nos critères de conformité."
            ));
            $emailSent = $user ? VerificationController::sendRejectionEmail($user, $motif) : false;

            $message = 'Le dossier KYC a été rejeté et le compte reste en profil Client.';
            if ($emailSent) {
                $message .= ' Un e-mail explicatif a été envoyé.';
            }

            return back()->with('info', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur rejet KYC ID ' . $id . ' : ' . $e->getMessage(), ['exception' => $e]);

            return back()->with('error', 'Impossible de rejeter ce dossier KYC.');
        }
    }

    /**
     * Page Rapports & Statistiques détaillées (/admin/rapports).
     */
    public function rapports()
    {
        $analytics = $this->buildAnalyticsPayload();

        $topVendeurs = User::where('profil', 'vendeur')
            ->withCount('annonces')
            ->orderByDesc('annonces_count')
            ->limit(6)
            ->get();

        $signalementStats = [
            'total' => Signalement::count(),
            'en_attente' => Signalement::where('statut', 'en_attente')->count(),
            'en_cours' => Signalement::where('statut', 'en_cours')->count(),
            'traite' => Signalement::whereIn('statut', ['traite', 'resolu'])->count(),
            'rejete' => Signalement::where('statut', 'rejete')->count(),
        ];

        return view('admin.rapports', array_merge($analytics, [
            'topVendeurs' => $topVendeurs,
            'signalementStats' => $signalementStats,
        ]));
    }

    /**
     * Annuaire complet des utilisateurs (/admin/users), strictement limité aux Clients et Vendeurs.
     */
    public function users(Request $request)
    {
        $profilFilter = trim((string) $request->query('profil', 'all'));
        if (!in_array($profilFilter, ['all', 'client', 'vendeur'], true)) {
            $profilFilter = 'all';
        }
        $search = trim((string) $request->query('q', ''));

        $query = $this->nonAdminUsersQuery()
            ->withCount('annonces')
            ->with([
                'verification',
                'verifications' => fn ($vq) => $vq->pending()->latest('created_at'),
            ])
            ->latest('created_at');

        if (in_array($profilFilter, ['client', 'vendeur'], true)) {
            $query->whereRaw("LOWER(TRIM(COALESCE(profil, 'client'))) = ?", [$profilFilter]);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('prenom', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        $users = $query->get();

        $baseCountQuery = $this->nonAdminUsersQuery();
        $vendeursCount = (clone $baseCountQuery)->whereRaw("LOWER(TRIM(COALESCE(profil, ''))) = ?", ['vendeur'])->count();
        $clientsCount = (clone $baseCountQuery)->whereRaw("LOWER(TRIM(COALESCE(profil, 'client'))) = ?", ['client'])->count();

        $counts = [
            'total' => $vendeursCount + $clientsCount,
            'vendeurs' => $vendeursCount,
            'clients' => $clientsCount,
        ];

        return view('admin.users', compact('users', 'profilFilter', 'search', 'counts'));
    }

    /**
     * Rétrograde un vendeur vers client depuis la gestion des utilisateurs.
     */
    public function revokeVendeur($id)
    {
        $user = User::findOrFail($id);

        if ($this->isAdminUser($user) || (Auth::guard('web')->check() && (int) Auth::guard('web')->id() === (int) $user->id)) {
            return back()->with('error', __('Action interdite sur un compte administrateur.'));
        }

        $user->profil = 'client';
        $user->save();

        Verification::where('user_id', $user->id)
            ->approved()
            ->update([
                'status' => 'Rejeté',
                'verified_at' => null,
            ]);

        return back()->with('info', __('Le statut Vendeur de « :name » a été retiré.', [
            'name' => trim("{$user->prenom} {$user->nom}"),
        ]));
    }

    /**
     * Supprime un compte utilisateur non-admin et ses ressources associées (safe MyISAM/InnoDB).
     */
    public function destroyUser($id)
    {
        $user = User::findOrFail($id);

        if ($this->isAdminUser($user) || (Auth::guard('web')->check() && (int) Auth::guard('web')->id() === (int) $user->id)) {
            return back()->with('error', __('Action interdite sur un compte administrateur.'));
        }

        try {
            $annonces = Annonce::where('user_id', $user->id)->get();
            foreach ($annonces as $annonce) {
                $this->cleanupAnnonceAssetsAndRelations($annonce);
                $annonce->delete();
            }

            Panier::where('user_id', $user->id)->delete();
            Favori::where('user_id', $user->id)->delete();
            Signalement::where('user_id', $user->id)->orWhere('reported_user_id', $user->id)->delete();
            Message::where('sender_id', $user->id)->orWhere('receiver_id', $user->id)->delete();
            Verification::where('user_id', $user->id)->delete();

            $nomComplet = trim("{$user->prenom} {$user->nom}");
            $user->delete();

            return back()->with('success', __('Le compte de « :name » a été supprimé avec succès.', ['name' => $nomComplet]));
        } catch (\Throwable $e) {
            Log::error('Erreur suppression utilisateur ID ' . $id . ' : ' . $e->getMessage(), ['exception' => $e]);

            return back()->with('error', __("Une erreur est survenue lors de la suppression de l'utilisateur."));
        }
    }

    /**
     * Liste des vendeurs vérifiés (/admin/vendeurs).
     */
    public function vendeurs(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $query = $this->nonAdminUsersQuery()
            ->where('profil', 'vendeur')
            ->withCount('annonces')
            ->with('verification')
            ->latest('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('prenom', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        $vendeurs = $query->get();

        $clientUsers = $this->nonAdminUsersQuery()
            ->where('profil', 'client')
            ->whereHas('verifications', fn ($vq) => $vq->approved())
            ->orderBy('prenom')
            ->orderBy('nom')
            ->get(['id', 'nom', 'prenom', 'email', 'telephone']);

        return view('admin.vendeurs', compact('vendeurs', 'search', 'clientUsers'));
    }

    /**
     * Gestion des signalements utilisateurs (/admin/signalements).
     */
    public function signalements(Request $request)
    {
        $statutFilter = trim((string) $request->query('statut', 'all'));
        $search = trim((string) $request->query('q', ''));

        $query = Signalement::with(['user', 'annonce.user', 'reportedUser'])->latest();

        if (in_array($statutFilter, ['en_attente', 'en_cours', 'traite', 'resolu', 'rejete'], true)) {
            if ($statutFilter === 'traite') {
                $query->whereIn('statut', ['traite', 'resolu']);
            } else {
                $query->where('statut', $statutFilter);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('motif', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('nom', 'like', "%{$search}%")
                            ->orWhere('prenom', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('reportedUser', function ($ruq) use ($search) {
                        $ruq->where('nom', 'like', "%{$search}%")
                            ->orWhere('prenom', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('annonce', function ($aq) use ($search) {
                        $aq->where('titre', 'like', "%{$search}%");
                    });
            });
        }

        $signalements = $query->get();

        $annonceIds = $signalements->pluck('annonce_id')->filter()->unique()->values();
        $annonceReportStats = collect();

        if ($annonceIds->isNotEmpty()) {
            $annonceReportStats = Signalement::selectRaw('annonce_id, COUNT(*) as total_reports, COUNT(DISTINCT user_id) as distinct_reporters')
                ->whereIn('annonce_id', $annonceIds)
                ->groupBy('annonce_id')
                ->get()
                ->keyBy('annonce_id');
        }

        $stats = [
            'total' => Signalement::count(),
            'en_attente' => Signalement::where('statut', 'en_attente')->count(),
            'en_cours' => Signalement::where('statut', 'en_cours')->count(),
            'traite' => Signalement::whereIn('statut', ['traite', 'resolu'])->count(),
            'rejete' => Signalement::where('statut', 'rejete')->count(),
        ];

        return view('admin.signalements', compact('signalements', 'statutFilter', 'search', 'stats', 'annonceReportStats'));
    }

    /**
     * Envoie un message d'avertissement officiel dans la messagerie du vendeur / utilisateur visé.
     */
    public function warnSeller(Request $request, $id)
    {
        $validated = $request->validate([
            'message' => 'required|string|min:10|max:2000',
        ], [
            'message.required' => __('Veuillez saisir le message d\'avertissement à envoyer.'),
            'message.min' => __('Le message d\'avertissement doit contenir au moins 10 caractères.'),
        ]);

        $signalement = Signalement::with(['annonce.user', 'reportedUser'])->findOrFail($id);
        $vendeur = $signalement->annonce?->user ?? $signalement->reportedUser;

        if (!$vendeur) {
            return back()->with('error', __('Impossible d\'identifier le vendeur ou l\'utilisateur destinataire pour ce signalement.'));
        }

        try {
            $sender = $this->resolveModerationSenderUser((int) $vendeur->id);

            Message::create([
                'sender_id' => $sender->id,
                'receiver_id' => $vendeur->id,
                'annonce_id' => $signalement->annonce ? $signalement->annonce_id : null,
                'contenu' => trim((string) $validated['message']),
                'lu' => false,
            ]);

            return back()->with('success', __("Un avertissement officiel a été envoyé dans la messagerie de :name.", [
                'name' => trim("{$vendeur->prenom} {$vendeur->nom}"),
            ]));
        } catch (\Throwable $e) {
            Log::error('Erreur envoi avertissement signalement ID ' . $id . ' : ' . $e->getMessage(), ['exception' => $e]);

            return back()->with('error', __('Impossible d\'envoyer le message d\'avertissement pour le moment.'));
        }
    }

    /**
     * Résout un utilisateur expéditeur valide dans la table `users` pour les avertissements admin.
     */
    private function resolveModerationSenderUser(int $excludeUserId): User
    {
        $webUser = Auth::guard('web')->user();
        if (
            $webUser
            && (int) $webUser->id !== $excludeUserId
            && $this->isAdminUser($webUser)
        ) {
            return $webUser;
        }

        $existingAdminUser = User::where('email', 'moderation@epsilon.local')
            ->where('id', '!=', $excludeUserId)
            ->first()
            ?? User::where('profil', 'admin')
                ->where('id', '!=', $excludeUserId)
                ->first();

        if ($existingAdminUser) {
            return $existingAdminUser;
        }

        return User::create([
            'nom' => 'TogoTroc',
            'prenom' => 'Administration',
            'email' => 'moderation@epsilon.local',
            'profil' => 'admin',
            'langue' => app()->getLocale() ?: 'fr',
            'email_verified_at' => now(),
            'password' => Hash::make(Str::random(32)),
        ]);
    }

    /**
     * Requête de base pour lister uniquement les membres non administrateurs (Clients & Vendeurs).
     */
    private function nonAdminUsersQuery()
    {
        $query = User::query()
            ->whereRaw("LOWER(TRIM(COALESCE(profil, 'client'))) IN (?, ?)", ['client', 'vendeur']);

        if (Schema::hasColumn('users', 'is_admin')) {
            $query->where(function ($q) {
                $q->whereNull('is_admin')->orWhere('is_admin', false);
            });
        }

        if (Auth::guard('web')->check()) {
            $query->where('id', '!=', Auth::guard('web')->id());
        }

        return $query;
    }

    /**
     * Vérifie si un utilisateur possède un rôle d'administrateur protégé.
     */
    private function isAdminUser(User $user): bool
    {
        $role = strtolower(trim((string) ($user->profil ?? '')));

        return in_array($role, ['admin', 'administrateur', 'superadmin'], true)
            || (bool) ($user->is_admin ?? false);
    }

    /**
     * Traite un signalement (changement de statut + réponse administrative).
     */
    public function updateSignalement(Request $request, $id)
    {
        $validated = $request->validate([
            'statut' => 'required|in:en_attente,en_cours,traite,resolu,rejete',
            'reponse_admin' => 'nullable|string|max:2000',
        ], [
            'statut.required' => 'Veuillez sélectionner un statut.',
            'statut.in' => 'Le statut sélectionné est invalide.',
        ]);

        $signalement = Signalement::findOrFail($id);
        $signalement->statut = $validated['statut'];
        $signalement->reponse_admin = $validated['reponse_admin'] !== null ? trim($validated['reponse_admin']) : null;
        $signalement->save();

        return back()->with('success', "Le signalement #{$signalement->id} a été mis à jour avec succès.");
    }

    /**
     * Catalogue administrateur des annonces avec filtre par catégorie (/admin/annonces).
     */
    public function annonces(Request $request)
    {
        $categorieFilter = trim((string) $request->query('categorie', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Annonce::with('user')->latest();

        if ($categorieFilter !== '' && strtolower($categorieFilter) !== 'all') {
            $query->where('categorie', $categorieFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('titre', 'like', "%{$search}%")
                    ->orWhere('lieu', 'like', "%{$search}%")
                    ->orWhere('categorie', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $annonces = $query->get();

        $categoriesDisponibles = Annonce::select('categorie')
            ->distinct()
            ->orderBy('categorie')
            ->pluck('categorie');

        return view('admin.annonces', compact('annonces', 'categorieFilter', 'search', 'categoriesDisponibles'));
    }

    /**
     * Supprime une annonce depuis la console d'administration.
     */
    public function destroyAnnonce($id)
    {
        $annonce = Annonce::findOrFail($id);
        $titre = $annonce->titre;

        try {
            $this->cleanupAnnonceAssetsAndRelations($annonce);
            $annonce->delete();

            return back()->with('success', "L'annonce « {$titre} » a été supprimée du catalogue.");
        } catch (\Throwable $e) {
            Log::error('Erreur suppression annonce admin ID ' . $id . ' : ' . $e->getMessage(), ['exception' => $e]);

            return back()->with('error', 'Erreur lors de la suppression de l\'annonce.');
        }
    }

    /**
     * Journal d'activité chronologique assemblé en direct depuis la base MySQL (/admin/journal).
     */
    public function journal(Request $request)
    {
        $typeFilter = trim((string) $request->query('type', 'all'));
        $events = collect();

        if ($typeFilter === 'all' || $typeFilter === 'users') {
            User::latest('created_at')->limit(20)->get()->each(function (User $u) use ($events) {
                $events->push([
                    'type' => 'user',
                    'icon' => $u->profil === 'vendeur' ? 'store' : 'person_add',
                    'accent' => $u->profil === 'vendeur' ? 'emerald' : 'blue',
                    'title' => __('Inscription') . " : {$u->prenom} {$u->nom}",
                    'detail' => __('Profil') . ' ' . __(ucfirst((string) $u->profil)) . " • {$u->email}",
                    'timestamp' => $u->created_at,
                ]);
            });
        }

        if ($typeFilter === 'all' || $typeFilter === 'annonces') {
            Annonce::with('user')->latest('created_at')->limit(20)->get()->each(function (Annonce $a) use ($events) {
                $auteur = $a->user ? trim("{$a->user->prenom} {$a->user->nom}") : __('Utilisateur');
                $events->push([
                    'type' => 'annonce',
                    'icon' => 'inventory_2',
                    'accent' => 'blue',
                    'title' => __('Publication') . " : {$a->titre}",
                    'detail' => \App\Support\Categories::libelle((string) $a->categorie) . " • " . number_format($a->prix, 0, ',', ' ') . " FCFA • " . __('par') . " {$auteur}",
                    'timestamp' => $a->created_at,
                ]);
            });
        }

        if ($typeFilter === 'all' || $typeFilter === 'kyc') {
            Verification::with('user')->latest('created_at')->limit(20)->get()->each(function (Verification $v) use ($events) {
                $nom = $v->user ? trim("{$v->user->prenom} {$v->user->nom}") : __('Utilisateur') . " #{$v->user_id}";
                $statutText = $v->isVerifiedStatus() ? __('Approuvé') : ($v->isRejectedStatus() ? __('Rejeté') : __('En attente'));
                $events->push([
                    'type' => 'kyc',
                    'icon' => 'verified_user',
                    'accent' => $v->isVerifiedStatus() ? 'emerald' : ($v->isRejectedStatus() ? 'rose' : 'amber'),
                    'title' => __('Dossier KYC') . " ({$statutText}) : {$nom}",
                    'detail' => $v->verified_at ? __('Validé le') . ' ' . $v->verified_at->format('d/m/Y H:i') : __('En attente de décision administrative'),
                    'timestamp' => $v->verified_at ?? $v->created_at,
                ]);
            });
        }

        if ($typeFilter === 'all' || $typeFilter === 'signalements') {
            Signalement::with(['user', 'annonce'])->latest('created_at')->limit(20)->get()->each(function (Signalement $s) use ($events) {
                $auteur = $s->user ? trim("{$s->user->prenom} {$s->user->nom}") : __('Utilisateur') . " #{$s->user_id}";
                $cible = $s->annonce ? $s->annonce->titre : __('Signalement général');
                $badge = $s->statutBadge();
                $events->push([
                    'type' => 'signalement',
                    'icon' => 'flag',
                    'accent' => 'rose',
                    'title' => __('Signalement') . ' (' . __($s->motif) . ')',
                    'detail' => __('Par') . " {$auteur} • " . __('Cible :') . " {$cible} • " . __('Statut :') . ' ' . __($badge['label']),
                    'timestamp' => $s->updated_at ?? $s->created_at,
                ]);
            });
        }

        $timeline = $events
            ->filter(fn ($e) => !empty($e['timestamp']))
            ->sortByDesc(fn ($e) => $e['timestamp']->timestamp)
            ->values();

        return view('admin.journal', compact('timeline', 'typeFilter'));
    }

    /**
     * Calcule les KPIs et les 3 séries de graphiques dynamiques depuis la BDD.
     *
     * @return array<string, mixed>
     */
    private function buildAnalyticsPayload(): array
    {
        $now = Carbon::now();
        $currentYear = (int) $now->year;
        $currentMonth = (int) $now->month;

        // 1. KPIs Utilisateurs (Clients & Vendeurs uniquement, hors administrateurs)
        $vendeursCount = (clone $this->nonAdminUsersQuery())->whereRaw("LOWER(TRIM(COALESCE(profil, ''))) = ?", ['vendeur'])->count();
        $clientsCount = (clone $this->nonAdminUsersQuery())->whereRaw("LOWER(TRIM(COALESCE(profil, 'client'))) = ?", ['client'])->count();
        $totalUsers = $vendeursCount + $clientsCount;
        $usersThisMonth = (clone $this->nonAdminUsersQuery())
            ->whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->count();

        $prevMonthDate = $now->copy()->subMonth();
        $usersLastMonth = (clone $this->nonAdminUsersQuery())
            ->whereYear('created_at', (int) $prevMonthDate->year)
            ->whereMonth('created_at', (int) $prevMonthDate->month)
            ->count();

        if ($usersLastMonth > 0) {
            $usersGrowthPct = round((($usersThisMonth - $usersLastMonth) / $usersLastMonth) * 100, 1);
        } elseif ($totalUsers > 0) {
            $usersGrowthPct = round(($usersThisMonth / $totalUsers) * 100, 1);
        } else {
            $usersGrowthPct = 0.0;
        }

        // 2. KPIs Annonces & Stock global
        $totalAnnonces = Annonce::count();
        $totalStock = (int) Annonce::sum('stock');

        // 3. KPIs KYC & Signalements ouverts
        $pendingKycCount = Verification::pending()->count();
        $openSignalementsCount = Signalement::where('statut', 'en_attente')->count();

        // 4. Graphique 1 : Annonces publiées chaque mois (année en cours + 6 derniers mois)
        $frenchMonths = [
            1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juil', 8 => 'Août',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc',
        ];

        $rawMonthCounts = Annonce::whereYear('created_at', $currentYear)
            ->selectRaw('MONTH(created_at) as mois, COUNT(*) as total')
            ->groupBy('mois')
            ->pluck('total', 'mois')
            ->toArray();

        $yearlyLabels = [];
        $yearlyCounts = [];
        for ($m = 1; $m <= 12; $m++) {
            $yearlyLabels[] = $frenchMonths[$m];
            $yearlyCounts[] = (int) ($rawMonthCounts[$m] ?? 0);
        }

        $sixMonthsLabels = [];
        $sixMonthsCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $target = $now->copy()->subMonths($i);
            $cnt = Annonce::whereYear('created_at', (int) $target->year)
                ->whereMonth('created_at', (int) $target->month)
                ->count();
            $sixMonthsLabels[] = $frenchMonths[(int) $target->month];
            $sixMonthsCounts[] = $cnt;
        }

        $currentYearAnnonces = array_sum($yearlyCounts);
        $prevYearAnnonces = Annonce::whereYear('created_at', $currentYear - 1)->count();
        $annoncesMonthlyAverage = round($currentYearAnnonces / 12, 1);
        $annoncesYoYPct = $prevYearAnnonces > 0
            ? round((($currentYearAnnonces - $prevYearAnnonces) / $prevYearAnnonces) * 100, 1)
            : ($currentYearAnnonces > 0 ? 100.0 : 0.0);

        // 5. Graphique 2 : Vendeurs vs Non-vendeurs (hors administrateurs)
        $ratioTotal = max(1, $vendeursCount + $clientsCount);
        $vendeursPct = (int) round(($vendeursCount / $ratioTotal) * 100);
        $clientsPct = ($vendeursCount + $clientsCount) > 0 ? max(0, 100 - $vendeursPct) : 0;

        // 6. Graphique 3 : Détail des annonces par catégorie
        $palette = ['#10B981', '#1D4ED8', '#3B82F6', '#38BDF8', '#6366F1', '#059669'];
        $rawCategories = Annonce::selectRaw('categorie, COUNT(*) as total')
            ->groupBy('categorie')
            ->orderByDesc('total')
            ->get();

        $categoriesBreakdown = $rawCategories->values()->map(function ($row, int $idx) use ($totalAnnonces, $palette) {
            $count = (int) $row->total;
            $pct = $totalAnnonces > 0 ? (int) round(($count / $totalAnnonces) * 100) : 0;

            return [
                'categorie' => $row->categorie ?: __('Non classé'),
                'total' => $count,
                'percentage' => $pct,
                'color' => $palette[$idx % count($palette)],
            ];
        });

        return [
            'totalUsers' => $totalUsers,
            'usersThisMonth' => $usersThisMonth,
            'usersGrowthPct' => $usersGrowthPct,
            'totalAnnonces' => $totalAnnonces,
            'totalStock' => $totalStock,
            'pendingKycCount' => $pendingKycCount,
            'openSignalementsCount' => $openSignalementsCount,
            'currentYear' => $currentYear,
            'currentMonthIndex' => $currentMonth - 1,
            'currentMonthLabel' => $frenchMonths[$currentMonth],
            'currentMonthAnnoncesCount' => (int) ($rawMonthCounts[$currentMonth] ?? 0),
            'yearlyLabels' => $yearlyLabels,
            'yearlyCounts' => $yearlyCounts,
            'sixMonthsLabels' => $sixMonthsLabels,
            'sixMonthsCounts' => $sixMonthsCounts,
            'annoncesMonthlyAverage' => $annoncesMonthlyAverage,
            'annoncesYoYPct' => $annoncesYoYPct,
            'vendeursCount' => $vendeursCount,
            'clientsCount' => $clientsCount,
            'vendeursPct' => $vendeursPct,
            'clientsPct' => $clientsPct,
            'categoriesBreakdown' => $categoriesBreakdown,
        ];
    }

    /**
     * Supprime les fichiers physiques et enregistrements liés à une annonce.
     */
    private function cleanupAnnonceAssetsAndRelations(Annonce $annonce): void
    {
        if (is_array($annonce->photos)) {
            foreach ($annonce->photos as $path) {
                if (str_contains((string) $path, 'default.png')) {
                    continue;
                }
                if (!str_starts_with((string) $path, 'http')) {
                    Storage::disk(config('filesystems.media_disk'))->delete(ltrim((string) $path, '/'));
                }
            }
        }

        Panier::where('annonce_id', $annonce->id)->delete();
        Favori::where('annonce_id', $annonce->id)->delete();
        AnnonceVue::where('annonce_id', $annonce->id)->delete();
        Message::where('annonce_id', $annonce->id)->update(['annonce_id' => null]);

        $signalements = Signalement::where('annonce_id', $annonce->id)->get();
        foreach ($signalements as $sig) {
            if ($sig->preuve && !str_starts_with($sig->preuve, 'http')) {
                $preuvePath = ltrim($sig->preuve, '/');
                if (str_starts_with($preuvePath, 'storage/')) {
                    $preuvePath = substr($preuvePath, strlen('storage/'));
                }
                Storage::disk(config('filesystems.media_disk'))->delete($preuvePath);
            }
        }
        Signalement::where('annonce_id', $annonce->id)->delete();
    }
}
