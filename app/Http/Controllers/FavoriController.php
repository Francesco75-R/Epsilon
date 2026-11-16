<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Favori;
use App\Models\Panier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Contrôleur gérant les favoris de l'utilisateur (consultation, bascule cœur,
 * suppression) et la mise à jour des badges de notification.
 */
class FavoriController extends Controller
{
    /**
     * Affiche la page "Mes favoris" dans le dashboard et marque tous les favoris
     * de l'utilisateur comme vus (vu = true) pour masquer la pastille du header.
     */
    public function index()
    {
        try {
            $userId = Auth::id();

            // Nettoyage des lignes orphelines éventuelles (MyISAM)
            Favori::where('user_id', $userId)->doesntHave('annonce')->delete();

            // Dès consultation de "Mes favoris", toutes les entrées passent à vu = true
            Favori::where('user_id', $userId)
                ->where('vu', false)
                ->update(['vu' => true]);

            $favoris = Favori::with('annonce.user')
                ->where('user_id', $userId)
                ->whereHas('annonce')
                ->orderByDesc('created_at')
                ->get();

            $panierQuantities = Panier::where('user_id', $userId)
                ->pluck('quantite', 'annonce_id')
                ->toArray();

            return view('favoris.index', compact('favoris', 'panierQuantities'));
        } catch (\Throwable $e) {
            Log::error('Erreur chargement favoris : ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->route('dashboard')
                ->with('error', 'Une erreur est survenue lors du chargement de vos favoris.');
        }
    }

    /**
     * Ajoute ou retire une annonce des favoris.
     * Lors d'un ajout, vu = false réactive/incrémente la pastille verte du header.
     */
    public function toggle(Request $request)
    {
        $request->validate([
            'annonce_id' => 'required|integer|exists:annonces,id',
        ], [
            'annonce_id.required' => 'L\'identifiant de l\'article est requis.',
            'annonce_id.exists' => 'Cet article est introuvable.',
        ]);

        try {
            $userId = Auth::id();
            $annonce = Annonce::find($request->annonce_id);

            if (!$annonce) {
                return $this->errorResponse($request, 404, 'Cet article est introuvable ou a été supprimé.');
            }

            $existing = Favori::where('user_id', $userId)
                ->where('annonce_id', $annonce->id)
                ->first();

            if ($existing) {
                $existing->delete();
                $isFavorite = false;
                $statusCode = 200;
                $message = 'Article retiré de vos favoris.';
            } else {
                Favori::create([
                    'user_id' => $userId,
                    'annonce_id' => $annonce->id,
                    'vu' => false,
                ]);
                $isFavorite = true;
                $statusCode = 201;
                $message = 'Article « ' . $annonce->titre . ' » ajouté à vos favoris !';
            }

            $counts = $this->getFavCounts($userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'code' => $statusCode,
                    'is_favorite' => $isFavorite,
                    'annonce_id' => (int) $annonce->id,
                    'message' => $message,
                    'header_unread_count' => $counts['unread'],
                    'sidebar_total_count' => $counts['total'],
                ], $statusCode);
            }

            return redirect()->back()->with('success', $message);
        } catch (\Throwable $e) {
            Log::error('Erreur toggle favori : ' . $e->getMessage(), ['exception' => $e]);

            return $this->errorResponse($request, 500, 'Une erreur est survenue lors de la gestion des favoris.');
        }
    }

    /**
     * Supprime un favori précis depuis le dashboard.
     */
    public function destroy(Request $request, $id)
    {
        try {
            $userId = Auth::id();
            $favori = Favori::find($id);

            if (!$favori) {
                return $this->errorResponse($request, 404, 'Ce favori est introuvable.');
            }

            if ($favori->user_id !== $userId) {
                return $this->errorResponse($request, 403, 'Action non autorisée.');
            }

            $favori->delete();

            $counts = $this->getFavCounts($userId);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'Article retiré de vos favoris.',
                    'header_unread_count' => $counts['unread'],
                    'sidebar_total_count' => $counts['total'],
                ], 200);
            }

            return redirect()->route('favoris.index')
                ->with('success', 'Article retiré de vos favoris.');
        } catch (\Throwable $e) {
            Log::error('Erreur suppression favori : ' . $e->getMessage(), ['exception' => $e]);

            return $this->errorResponse($request, 500, 'Une erreur est survenue lors de la suppression du favori.');
        }
    }

    /**
     * Calcule les compteurs non-lus (header) et totaux (sidebar) pour les favoris.
     */
    private function getFavCounts(int $userId): array
    {
        $baseQuery = Favori::where('user_id', $userId)->whereHas('annonce');

        return [
            'unread' => (int) (clone $baseQuery)->where('vu', false)->count(),
            'total' => (int) (clone $baseQuery)->count(),
        ];
    }

    /**
     * Retourne une réponse d'erreur uniforme (JSON pour AJAX ou redirection avec flash).
     */
    private function errorResponse(Request $request, int $status, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'code' => $status,
                'message' => $message,
            ], $status);
        }

        return redirect()->back()->with('error', $message);
    }
}
