<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Contrôleur gérant les signalements des utilisateurs dans le dashboard et depuis les annonces publiques.
 */
class SignalementController extends Controller
{
    /**
     * Affiche l'historique des signalements de l'utilisateur connecté et le formulaire d'envoi.
     */
    public function index(Request $request)
    {
        try {
            $userId = Auth::id();

            $signalements = Signalement::with(['annonce', 'reportedUser'])
                ->where('user_id', $userId)
                ->orderByDesc('created_at')
                ->get();

            $pendingCount = (int) $signalements->where('statut', 'en_attente')->count();

            $annoncesDisponibles = Annonce::where('user_id', '!=', $userId)
                ->orderByDesc('created_at')
                ->limit(100)
                ->get(['id', 'titre', 'categorie', 'lieu']);

            $utilisateursSignalables = User::where('id', '!=', $userId)
                ->orderBy('prenom')
                ->limit(100)
                ->get(['id', 'nom', 'prenom', 'profil']);

            $preselectedAnnonceId = $request->query('annonce_id', $request->query('annonce'));
            $preselectedUserId = $request->query('user_id', $request->query('vendeur_id'));

            return view('dashboard.signalements', compact(
                'signalements',
                'pendingCount',
                'annoncesDisponibles',
                'utilisateursSignalables',
                'preselectedAnnonceId',
                'preselectedUserId'
            ));
        } catch (\Throwable $e) {
            Log::error('Erreur chargement des signalements : ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->route('dashboard')
                ->with('error', 'Une erreur est survenue lors du chargement de vos signalements.');
        }
    }

    /**
     * Enregistre un nouveau signalement après vérification des règles métier.
     */
    public function store(Request $request)
    {
        $request->validate([
            'annonce_id' => 'nullable|integer|exists:annonces,id',
            'reported_user_id' => 'nullable|integer|exists:users,id',
            'motif' => 'required|string|max:100',
            'description' => 'required|string|min:10|max:2000',
            'preuve' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ], [
            'annonce_id.integer' => 'L\'identifiant de l\'annonce est invalide.',
            'annonce_id.exists' => 'L\'annonce sélectionnée est introuvable ou a été supprimée.',
            'reported_user_id.integer' => 'L\'identifiant de l\'utilisateur signalé est invalide.',
            'reported_user_id.exists' => 'L\'utilisateur sélectionné est introuvable.',
            'motif.required' => 'Veuillez sélectionner un motif de signalement.',
            'motif.max' => 'Le motif ne doit pas dépasser 100 caractères.',
            'description.required' => 'Veuillez décrire le problème rencontré.',
            'description.min' => 'La description doit contenir au moins 10 caractères.',
            'description.max' => 'La description ne peut pas dépasser 2000 caractères.',
            'preuve.image' => 'La preuve doit être une image valide (JPG, PNG ou WEBP).',
            'preuve.mimes' => 'Format d\'image non autorisé. Utilisez uniquement JPEG, JPG, PNG ou WEBP.',
            'preuve.max' => 'La taille de la preuve ne doit pas dépasser 5 Mo.',
        ]);

        $userId = Auth::id();
        $annonceId = $request->filled('annonce_id') ? (int) $request->input('annonce_id') : null;
        $reportedUserId = $request->filled('reported_user_id') ? (int) $request->input('reported_user_id') : null;

        if ($reportedUserId !== null && $reportedUserId === (int) $userId) {
            return $this->errorResponse($request, 422, __('Vous ne pouvez pas vous signaler vous-même.'));
        }

        if ($annonceId !== null) {
            $annonce = Annonce::find($annonceId);

            if (!$annonce) {
                return $this->errorResponse($request, 404, __('L\'annonce sélectionnée est introuvable ou a été supprimée.'));
            }

            if ((int) $annonce->user_id === (int) $userId) {
                return $this->errorResponse($request, 422, __('Vous ne pouvez pas signaler votre propre annonce.'));
            }

            if ($reportedUserId === null) {
                $reportedUserId = (int) $annonce->user_id;
            }

            $dejaSignale = Signalement::where('user_id', $userId)
                ->where('annonce_id', $annonceId)
                ->count();

            if ($dejaSignale >= 2) {
                return $this->errorResponse(
                    $request,
                    422,
                    __('Vous avez atteint la limite maximale de 2 signalements pour cette annonce.')
                );
            }
        }

        $preuvePath = null;
        $storedRelative = null;

        try {
            if ($request->hasFile('preuve') && $request->file('preuve')->isValid()) {
                $file = $request->file('preuve');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $filename = 'sig_' . $userId . '_' . time() . '_' . uniqid() . '.' . $ext;
                $storedPath = Storage::disk(config('filesystems.media_disk'))->putFileAs('signalements', $file, $filename);
                if ($storedPath === false) {
                    throw new \RuntimeException('Impossible d’enregistrer la preuve du signalement.');
                }
                $storedRelative = 'signalements/' . $filename;
                $preuvePath = 'storage/signalements/' . $filename;
            }

            $signalement = Signalement::create([
                'user_id' => $userId,
                'annonce_id' => $annonceId,
                'reported_user_id' => $reportedUserId,
                'motif' => trim((string) $request->input('motif')),
                'description' => trim((string) $request->input('description')),
                'preuve' => $preuvePath,
                'statut' => 'en_attente',
            ]);

            if ($request->expectsJson()) {
                $pendingCount = (int) Signalement::where('user_id', $userId)
                    ->where('statut', 'en_attente')
                    ->count();

                return response()->json([
                    'status' => 'success',
                    'code' => 201,
                    'message' => __('Votre signalement a été envoyé avec succès. Notre équipe va l\'examiner.'),
                    'data' => $signalement,
                    'pending_count' => $pendingCount,
                ], 201);
            }

            return redirect()->back()
                ->with('success', __('Votre signalement a été envoyé avec succès. Notre équipe va l\'examiner.'));
        } catch (\Throwable $e) {
            if ($storedRelative) {
                Storage::disk(config('filesystems.media_disk'))->delete($storedRelative);
            }

            Log::error('Erreur enregistrement signalement : ' . $e->getMessage(), ['exception' => $e]);

            return $this->errorResponse(
                $request,
                500,
                'Une erreur inattendue est survenue lors de l\'envoi de votre signalement.'
            );
        }
    }

    /**
     * Réponse d'erreur homogène (JSON ou redirection avec message flash).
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

        return redirect()->back()
            ->withInput($request->except('preuve'))
            ->with('error', $message);
    }
}
