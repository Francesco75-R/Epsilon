<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Panier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Contrôleur gérant le panier utilisateur (ajout, limite de stock, consultation,
 * mise à jour de quantité, suppression) et les compteurs de notification.
 */
class PanierController extends Controller
{
    /**
     * Affiche la page "Mon panier" dans le dashboard et marque tous les articles
     * du panier de l'utilisateur comme vus (vu = true) pour masquer la pastille du header.
     */
    public function index()
    {
        try {
            $userId = Auth::id();

            // Nettoyage des éventuelles lignes orphelines (MyISAM n'applique pas ON DELETE CASCADE)
            Panier::where('user_id', $userId)->doesntHave('annonce')->delete();

            // Dès consultation de "Mon panier", toutes les entrées passent à vu = true
            Panier::where('user_id', $userId)
                ->where('vu', false)
                ->update(['vu' => true]);

            $paniers = Panier::with('annonce.user')
                ->where('user_id', $userId)
                ->whereHas('annonce')
                ->orderByDesc('updated_at')
                ->get();

            $totalQuantite = (int) $paniers->sum('quantite');
            $sousTotal = (int) $paniers->sum(function ($item) {
                return (int) $item->quantite * (int) $item->annonce->prix;
            });

            return view('panier.index', compact('paniers', 'totalQuantite', 'sousTotal'));
        } catch (\Throwable $e) {
            Log::error('Erreur chargement panier : ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->route('dashboard')
                ->with('error', 'Une erreur est survenue lors du chargement de votre panier.');
        }
    }

    /**
     * Ajoute un article au panier (ou incrémente sa quantité) en vérifiant la limite de stock.
     * Définit vu = false afin d'activer/incrémenter la pastille verte du header.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'annonce_id' => 'required|integer|exists:annonces,id',
            'quantite' => 'nullable|integer|min:1',
        ], [
            'annonce_id.required' => 'L\'identifiant de l\'article est requis.',
            'annonce_id.exists' => 'Cet article est introuvable ou n\'est plus disponible.',
            'quantite.integer' => 'La quantité doit être un nombre entier valide.',
            'quantite.min' => 'La quantité doit être d\'au moins 1.',
        ]);

        if (!Auth::check()) {
            $annonce = Annonce::findOrFail($validated['annonce_id']);
            $returnUrl = route('annonces.show', ['id' => $annonce->id], false);
            redirect()->setIntendedUrl($returnUrl);

            return redirect()->route('login', [
                'annonce_id' => $annonce->id,
                'cart_login_prompt' => 1,
                'quantite' => $validated['quantite'] ?? 1,
            ]);
        }

        try {
            $userId = Auth::id();
            $annonce = Annonce::find($request->annonce_id);

            if (!$annonce) {
                return $this->errorResponse($request, 404, 'Cet article est introuvable ou a été supprimé.');
            }

            $stockDisponible = max(0, (int) $annonce->stock);
            if ($stockDisponible < 1) {
                return $this->errorResponse($request, 422, 'Cet article est actuellement en rupture de stock.');
            }

            $quantiteAjoutee = max(1, (int) $request->input('quantite', 1));
            $panierItem = Panier::where('user_id', $userId)
                ->where('annonce_id', $annonce->id)
                ->first();

            $quantiteActuelle = $panierItem ? (int) $panierItem->quantite : 0;
            $nouvelleQuantite = $quantiteActuelle + $quantiteAjoutee;

            if ($nouvelleQuantite > $stockDisponible) {
                return $this->errorResponse(
                    $request,
                    422,
                    'Quantité maximale disponible atteinte pour cet article (stock disponible : ' . $stockDisponible . ').',
                    [
                        'stock_disponible' => $stockDisponible,
                        'quantite_actuelle' => $quantiteActuelle,
                    ]
                );
            }

            $isNew = !$panierItem;
            if ($panierItem) {
                $panierItem->quantite = $nouvelleQuantite;
                $panierItem->vu = false;
                $panierItem->save();
            } else {
                $panierItem = Panier::create([
                    'user_id' => $userId,
                    'annonce_id' => $annonce->id,
                    'quantite' => $nouvelleQuantite,
                    'vu' => false,
                ]);
            }

            $counts = $this->getCartCounts($userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'code' => $isNew ? 201 : 200,
                    'message' => 'Article « ' . $annonce->titre . ' » ajouté au panier (' . $nouvelleQuantite . '/' . $stockDisponible . ').',
                    'item_quantite' => $nouvelleQuantite,
                    'stock_disponible' => $stockDisponible,
                    'header_unread_count' => $counts['unread'],
                    'sidebar_total_count' => $counts['total'],
                ], $isNew ? 201 : 200);
            }

            return redirect()->back()
                ->with('success', 'Article « ' . $annonce->titre . ' » ajouté au panier.');
        } catch (\Throwable $e) {
            Log::error('Erreur ajout panier : ' . $e->getMessage(), ['exception' => $e]);

            return $this->errorResponse($request, 500, 'Une erreur est survenue lors de l\'ajout au panier.');
        }
    }

    /**
     * Met à jour la quantité d'un article depuis la page "Mon panier" (- / +)
     * tout en respectant strictement la limite de stock du vendeur.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'action' => 'nullable|in:increment,decrement',
            'quantite' => 'nullable|integer|min:1',
        ], [
            'action.in' => 'Action de mise à jour invalide.',
            'quantite.integer' => 'La quantité doit être un nombre entier.',
            'quantite.min' => 'La quantité minimale est de 1.',
        ]);

        try {
            $userId = Auth::id();
            $panierItem = Panier::with('annonce')->find($id);

            if (!$panierItem || !$panierItem->annonce) {
                return $this->errorResponse($request, 404, 'Cet article du panier est introuvable.');
            }

            if ($panierItem->user_id !== $userId) {
                return $this->errorResponse($request, 403, 'Action non autorisée sur ce panier.');
            }

            $stockDisponible = max(0, (int) $panierItem->annonce->stock);
            if ($stockDisponible < 1) {
                return $this->errorResponse($request, 422, 'Cet article est malheureusement en rupture de stock.');
            }

            $action = $request->input('action');
            if ($action === 'increment') {
                $nouvelleQuantite = (int) $panierItem->quantite + 1;
            } elseif ($action === 'decrement') {
                $nouvelleQuantite = (int) $panierItem->quantite - 1;
            } else {
                $nouvelleQuantite = (int) $request->input('quantite', $panierItem->quantite);
            }

            if ($nouvelleQuantite < 1) {
                return $this->errorResponse(
                    $request,
                    422,
                    'La quantité minimale est 1. Utilisez le bouton supprimer pour retirer cet article.',
                    [
                        'quantite' => (int) $panierItem->quantite,
                        'stock_disponible' => $stockDisponible,
                    ]
                );
            }

            if ($nouvelleQuantite > $stockDisponible) {
                return $this->errorResponse(
                    $request,
                    422,
                    'Quantité maximale disponible atteinte pour cet article (stock disponible : ' . $stockDisponible . ').',
                    [
                        'quantite' => (int) $panierItem->quantite,
                        'stock_disponible' => $stockDisponible,
                    ]
                );
            }

            $panierItem->quantite = $nouvelleQuantite;
            $panierItem->vu = true;
            $panierItem->save();

            $counts = $this->getCartCounts($userId);
            $sousTotalGlobal = $this->computeCartSubtotal($userId);
            $ligneTotal = $nouvelleQuantite * (int) $panierItem->annonce->prix;

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'Quantité mise à jour.',
                    'item_id' => $panierItem->id,
                    'annonce_id' => $panierItem->annonce_id,
                    'quantite' => $nouvelleQuantite,
                    'stock_disponible' => $stockDisponible,
                    'ligne_total' => $ligneTotal,
                    'sous_total' => $sousTotalGlobal,
                    'header_unread_count' => $counts['unread'],
                    'sidebar_total_count' => $counts['total'],
                ], 200);
            }

            return redirect()->route('panier.index')
                ->with('success', 'Quantité mise à jour.');
        } catch (\Throwable $e) {
            Log::error('Erreur mise à jour panier : ' . $e->getMessage(), ['exception' => $e]);

            return $this->errorResponse($request, 500, 'Une erreur est survenue lors de la mise à jour du panier.');
        }
    }

    /**
     * Supprime une ligne précise du panier.
     */
    public function destroy(Request $request, $id)
    {
        try {
            $userId = Auth::id();
            $panierItem = Panier::find($id);

            if (!$panierItem) {
                return $this->errorResponse($request, 404, 'Cet article du panier est introuvable.');
            }

            if ($panierItem->user_id !== $userId) {
                return $this->errorResponse($request, 403, 'Action non autorisée.');
            }

            $panierItem->delete();

            $counts = $this->getCartCounts($userId);
            $sousTotalGlobal = $this->computeCartSubtotal($userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'Article retiré de votre panier.',
                    'sous_total' => $sousTotalGlobal,
                    'header_unread_count' => $counts['unread'],
                    'sidebar_total_count' => $counts['total'],
                ], 200);
            }

            return redirect()->route('panier.index')
                ->with('success', 'Article retiré de votre panier.');
        } catch (\Throwable $e) {
            Log::error('Erreur suppression panier : ' . $e->getMessage(), ['exception' => $e]);

            return $this->errorResponse($request, 500, 'Une erreur est survenue lors de la suppression de l\'article.');
        }
    }

    /**
     * Vide entièrement le panier de l'utilisateur connecté.
     */
    public function clear(Request $request)
    {
        try {
            $userId = Auth::id();
            Panier::where('user_id', $userId)->delete();

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'Votre panier a été vidé.',
                    'sous_total' => 0,
                    'header_unread_count' => 0,
                    'sidebar_total_count' => 0,
                ], 200);
            }

            return redirect()->route('panier.index')
                ->with('success', 'Votre panier a été vidé.');
        } catch (\Throwable $e) {
            Log::error('Erreur vidage panier : ' . $e->getMessage(), ['exception' => $e]);

            return $this->errorResponse($request, 500, 'Une erreur est survenue lors du vidage du panier.');
        }
    }

    /**
     * Calcule les compteurs non-lus (header) et totaux (sidebar) pour le panier.
     */
    private function getCartCounts(int $userId): array
    {
        $baseQuery = Panier::where('user_id', $userId)->whereHas('annonce');

        return [
            'unread' => (int) (clone $baseQuery)->where('vu', false)->sum('quantite'),
            'total' => (int) (clone $baseQuery)->sum('quantite'),
        ];
    }

    /**
     * Calcule le montant total actuel du panier de l'utilisateur.
     */
    private function computeCartSubtotal(int $userId): int
    {
        return (int) Panier::with('annonce')
            ->where('user_id', $userId)
            ->whereHas('annonce')
            ->get()
            ->sum(fn ($item) => (int) $item->quantite * (int) $item->annonce->prix);
    }

    /**
     * Retourne une réponse d'erreur uniforme (JSON pour AJAX ou redirection avec message flash).
     */
    private function errorResponse(Request $request, int $status, string $message, array $extra = [])
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'status' => 'error',
                'code' => $status,
                'message' => $message,
            ], $extra), $status);
        }

        return redirect()->back()->with('error', $message);
    }
}
