<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Contrôleur gérant la messagerie Acheteur <-> Vendeur avec mention d'articles.
 */
class MessageController extends Controller
{
    /**
     * Affiche la boîte de messagerie du dashboard client (2 colonnes) et marque
     * automatiquement les messages reçus de la conversation ouverte comme lus.
     */
    public function index(Request $request)
    {
        try {
            $meId = (int) Auth::id();
            $requestedUserId = $request->filled('user') ? (int) $request->query('user') : null;
            $requestedAnnonceId = $request->filled('annonce') ? (int) $request->query('annonce') : null;

            $allMessages = Message::with(['sender', 'receiver', 'annonce'])
                ->where(function ($q) use ($meId) {
                    $q->where('sender_id', $meId)
                        ->orWhere('receiver_id', $meId);
                })
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            $conversations = collect();
            $seenPartners = [];

            foreach ($allMessages as $msg) {
                $partnerId = ((int) $msg->sender_id === $meId) ? (int) $msg->receiver_id : (int) $msg->sender_id;
                if ($partnerId <= 0 || isset($seenPartners[$partnerId])) {
                    continue;
                }

                $partner = ((int) $msg->sender_id === $meId) ? $msg->receiver : $msg->sender;
                if (!$partner) {
                    continue;
                }

                $unreadFromPartner = $allMessages->filter(function (Message $m) use ($partnerId, $meId) {
                    return (int) $m->sender_id === $partnerId
                        && (int) $m->receiver_id === $meId
                        && !$m->lu;
                })->count();

                $seenPartners[$partnerId] = true;
                $conversations->push([
                    'partner' => $partner,
                    'last_message' => $msg,
                    'unread_count' => $unreadFromPartner,
                    'last_at' => $msg->created_at,
                ]);
            }

            $activePartner = null;
            $selfContactAttempt = false;

            if ($requestedUserId) {
                if ($requestedUserId === $meId) {
                    $selfContactAttempt = true;
                } else {
                    $activePartner = User::find($requestedUserId);
                }
            }

            if (!$activePartner && $conversations->isNotEmpty()) {
                $activePartner = $conversations->first()['partner'];
            }

            if ($activePartner && !isset($seenPartners[(int) $activePartner->id])) {
                $conversations->prepend([
                    'partner' => $activePartner,
                    'last_message' => null,
                    'unread_count' => 0,
                    'last_at' => now(),
                ]);
            }

            $threadMessages = collect();
            $mentionableAnnonces = collect();

            // Dès l'ouverture de la messagerie, marquer tous les messages reçus non lus comme lus
            // afin de faire disparaître la pastille de notification du header et de la sidebar.
            Message::where('receiver_id', $meId)
                ->where('lu', false)
                ->update(['lu' => true]);

            if ($activePartner) {
                $partnerId = (int) $activePartner->id;

                // Synchroniser la pastille non-lue de la conversation ouverte dans la liste gauche
                $conversations = $conversations->map(function ($conv) use ($partnerId) {
                    if ((int) $conv['partner']->id === $partnerId) {
                        $conv['unread_count'] = 0;
                    }
                    return $conv;
                });

                $threadMessages = Message::with(['sender', 'annonce.user'])
                    ->where(function ($q) use ($meId, $partnerId) {
                        $q->where('sender_id', $meId)->where('receiver_id', $partnerId);
                    })
                    ->orWhere(function ($q) use ($meId, $partnerId) {
                        $q->where('sender_id', $partnerId)->where('receiver_id', $meId);
                    })
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get();

                // Articles mentionnables : catalogue de l'interlocuteur + mes annonces
                $mentionableAnnonces = Annonce::with('user')
                    ->whereIn('user_id', [$partnerId, $meId])
                    ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [$partnerId])
                    ->latest()
                    ->get(['id', 'user_id', 'titre', 'prix', 'photos', 'categorie', 'lieu']);
            }

            $preselectedAnnonce = null;
            if ($requestedAnnonceId) {
                $preselectedAnnonce = Annonce::with('user')->find($requestedAnnonceId);
                if ($preselectedAnnonce && !$mentionableAnnonces->contains('id', $preselectedAnnonce->id)) {
                    $mentionableAnnonces->prepend($preselectedAnnonce);
                }
            }

            return view('dashboard.messages', compact(
                'conversations',
                'activePartner',
                'threadMessages',
                'mentionableAnnonces',
                'preselectedAnnonce',
                'selfContactAttempt'
            ));
        } catch (\Throwable $e) {
            Log::error('Erreur chargement messagerie : ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->route('dashboard')
                ->with('error', 'Une erreur est survenue lors du chargement de la messagerie.');
        }
    }

    /**
     * Enregistre un nouveau message (avec mention d'article optionnelle).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'receiver_id' => 'required|integer|exists:users,id',
            'annonce_id' => 'nullable|integer|exists:annonces,id',
            'contenu' => 'required|string|min:1|max:3000',
        ], [
            'receiver_id.required' => 'Le destinataire est obligatoire.',
            'receiver_id.exists' => 'Le destinataire sélectionné est introuvable.',
            'annonce_id.exists' => 'L\'article mentionné est introuvable.',
            'contenu.required' => 'Veuillez saisir un message avant d\'envoyer.',
            'contenu.max' => 'Le message ne doit pas dépasser 3000 caractères.',
        ]);

        $senderId = (int) Auth::id();
        $receiverId = (int) $validated['receiver_id'];

        if ($senderId === $receiverId) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Vous ne pouvez pas vous envoyer un message à vous-même.',
                ], 422);
            }

            return redirect()->route('dashboard.messages')
                ->with('error', 'Vous ne pouvez pas vous envoyer un message à vous-même.');
        }

        try {
            $message = Message::create([
                'sender_id' => $senderId,
                'receiver_id' => $receiverId,
                'annonce_id' => $request->filled('annonce_id') ? (int) $validated['annonce_id'] : null,
                'contenu' => trim($validated['contenu']),
                'lu' => false,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Message envoyé avec succès.',
                    'data' => $message->load(['sender', 'annonce']),
                ], 201);
            }

            return redirect()->to(route('dashboard.messages', ['user' => $receiverId]) . '#chat-bottom');
        } catch (\Throwable $e) {
            Log::error('Erreur envoi message : ' . $e->getMessage(), ['exception' => $e]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Impossible d\'envoyer le message pour le moment.',
                ], 500);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de l\'envoi du message.');
        }
    }
}
