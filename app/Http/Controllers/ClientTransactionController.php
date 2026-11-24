<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ClientTransactionController extends Controller
{
    /**
     * Journal « Mes transactions » accessible à tout membre connecté (client ou vendeur).
     * Affiche uniquement les mouvements propres au rôle acheteur de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Transaction::with(['commande', 'sousCommande.vendeur', 'remboursement'])
            ->where('partie', 'client')
            ->where('user_id', $user->id)
            ->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->query('date_to'));
        }

        if ($request->query('export') === 'csv') {
            $rows = $query->limit(2000)->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Reference', 'Date', 'Type', 'Sens', 'Montant FCFA', 'Libelle', 'Ref Stripe'], ';');
                foreach ($rows as $tx) {
                    fputcsv($out, [
                        $tx->reference,
                        $tx->created_at?->format('Y-m-d H:i:s'),
                        $tx->type,
                        $tx->sens,
                        $tx->montant,
                        $tx->libelle,
                        $tx->stripe_ref ?? '',
                    ], ';');
                }
                fclose($out);
            }, 'mes-transactions-epsilon-' . now()->format('Ymd-His') . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $transactions = $query->paginate(20)->withQueryString();

        $totaux = [
            'paiements' => (int) Transaction::where('partie', 'client')->where('user_id', $user->id)->where('type', 'paiement_carte')->sum('montant'),
            'remboursements' => (int) Transaction::where('partie', 'client')->where('user_id', $user->id)->where('type', 'remboursement_carte')->sum('montant'),
            'count' => (int) Transaction::where('partie', 'client')->where('user_id', $user->id)->count(),
        ];

        $types = ['paiement_carte', 'remboursement_carte', 'litige_gele', 'litige_resolu'];

        return view('transactions.index', compact('user', 'transactions', 'totaux', 'types'));
    }

    /**
     * Détail d'une transaction personnelle (contrôlé par TransactionPolicy pour bloquer tout IDOR).
     */
    public function show(Transaction $transaction)
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['commande', 'sousCommande.vendeur', 'remboursement']);

        return response()->json([
            'id' => $transaction->id,
            'reference' => $transaction->reference,
            'type' => $transaction->type,
            'sens' => $transaction->sens,
            'compartiment' => $transaction->compartiment,
            'montant' => $transaction->montant,
            'solde_apres' => $transaction->solde_apres,
            'stripe_ref' => $transaction->stripe_ref,
            'libelle' => $transaction->libelle,
            'created_at' => $transaction->created_at?->toIso8601String(),
        ]);
    }
}
