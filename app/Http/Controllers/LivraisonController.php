<?php

namespace App\Http\Controllers;

use App\Models\SousCommande;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LivraisonController extends Controller
{
    public const MAX_ATTEMPTS = 5;

    /**
     * Affiche la page publique sécurisée par token pour valider la livraison (Code 6 chiffres + Scanner QR).
     */
    public function show(string $deliveryToken)
    {
        $sousCommande = SousCommande::with([
            'commande.client',
            'vendeur',
            'items.annonce',
        ])
            ->where('delivery_token', $deliveryToken)
            ->firstOrFail();

        return view('livraison.valider', compact('sousCommande'));
    }

    /**
     * Valide le code à 6 chiffres (saisi manuellement ou scanné via QR Code).
     * Limite stricte à 5 tentatives maximum.
     */
    public function validateCode(Request $request, string $deliveryToken)
    {
        $request->validate([
            'delivery_code' => 'required|string|max:120',
        ], [
            'delivery_code.required' => __('Veuillez saisir ou scanner le code de livraison à 6 chiffres.'),
        ]);

        // Extraction intelligente des 6 chiffres (accepte "123456" ou le payload QR "EPS:...|CODE:123456")
        $rawInput = trim((string) $request->input('delivery_code'));
        $extractedCode = '';
        if (preg_match('/CODE:(\d{6})\b/i', $rawInput, $matches)) {
            $extractedCode = $matches[1];
        } elseif (preg_match('/\b(\d{6})\b/', $rawInput, $matches)) {
            $extractedCode = $matches[1];
        } else {
            $digitsOnly = preg_replace('/[^0-9]/', '', $rawInput);
            if (strlen($digitsOnly) === 6) {
                $extractedCode = $digitsOnly;
            }
        }

        if (strlen($extractedCode) !== 6) {
            return $this->respond($request, false, 422, __('Le code de confirmation doit comporter exactement 6 chiffres.'));
        }

        $outcome = DB::transaction(function () use ($deliveryToken, $extractedCode) {
            /** @var SousCommande $sc */
            $sc = SousCommande::with('commande')
                ->where('delivery_token', $deliveryToken)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$sc->commande || $sc->commande->statut_paiement !== 'payee') {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => __('Cette commande n\'a pas encore été payée.'),
                ];
            }

            if ($sc->statut === 'livree') {
                return [
                    'ok' => true,
                    'already_delivered' => true,
                    'status' => 200,
                    'message' => __('Livraison confirmée ✅ (cette commande avait déjà été validée).'),
                ];
            }

            if ($sc->statut === 'remboursee') {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => __('Livraison refusée : cette sous-commande a déjà été remboursée au client.'),
                ];
            }

            if ((int) $sc->code_attempts >= self::MAX_ATTEMPTS) {
                if ($sc->statut !== 'litige') {
                    $sc->statut = 'litige';
                    $sc->save();
                }

                return [
                    'ok' => false,
                    'status' => 429,
                    'message' => __('Nombre maximal de 5 tentatives atteint. La validation de cette livraison est bloquée par sécurité.'),
                ];
            }

            if (!hash_equals((string) $sc->delivery_code, $extractedCode)) {
                $sc->code_attempts = (int) $sc->code_attempts + 1;
                $remaining = max(0, self::MAX_ATTEMPTS - (int) $sc->code_attempts);

                if ($sc->code_attempts >= self::MAX_ATTEMPTS) {
                    $sc->statut = 'litige';
                    $sc->save();

                    return [
                        'ok' => false,
                        'status' => 429,
                        'message' => __('Code incorrect. Nombre maximal de 5 tentatives atteint : la sous-commande est verrouillée.'),
                    ];
                }

                $sc->save();

                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => __('Code de livraison incorrect. Il vous reste :count tentative(s) sur 5.', ['count' => $remaining]),
                ];
            }

            // Code valide -> Passage à 'livree' et transfert de solde_en_attente vers solde_disponible
            $sc->statut = 'livree';
            $sc->delivered_at = now();
            $sc->save();

            /** @var User|null $vendeur */
            $vendeur = User::where('id', $sc->vendeur_id)->lockForUpdate()->first();
            if ($vendeur) {
                $montant = (float) $sc->montant_vendeur;
                $vendeur->solde_en_attente = max(0, (float) ($vendeur->solde_en_attente ?? 0) - $montant);
                $vendeur->solde_disponible = (float) ($vendeur->solde_disponible ?? 0) + $montant;
                $vendeur->saveQuietly();
            }

            return [
                'ok' => true,
                'status' => 200,
                'message' => __('Livraison confirmée ✅ Les fonds (:amount FCFA) ont été libérés dans le solde disponible du vendeur.', [
                    'amount' => number_format((float) $sc->montant_vendeur, 0, ',', ' '),
                ]),
            ];
        });

        return $this->respond($request, $outcome['ok'], $outcome['status'], $outcome['message']);
    }

    /**
     * Permet au vendeur de marquer une sous-commande comme étant "en_livraison".
     */
    public function markInDelivery(Request $request, int $id)
    {
        $sc = SousCommande::where('id', $id)
            ->where('vendeur_id', Auth::id())
            ->firstOrFail();

        if ($sc->statut !== 'payee') {
            return back()->with('error', __('Seule une sous-commande au statut « Payée » peut être passée en livraison.'));
        }

        $sc->statut = 'en_livraison';
        $sc->save();

        return back()->with('success', __('La sous-commande #:id est maintenant marquée « En livraison ».', ['id' => $sc->id]));
    }

    private function respond(Request $request, bool $ok, int $httpStatus, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => $ok ? 'success' : 'error',
                'code' => $httpStatus,
                'message' => $message,
            ], $httpStatus);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
