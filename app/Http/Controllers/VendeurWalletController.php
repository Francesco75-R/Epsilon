<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Models\SousCommande;
use App\Models\User;
use App\Models\VendeurPayoutMethod;
use App\Services\FedaPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VendeurWalletController extends Controller
{
    /**
     * Vérifie que l'utilisateur connecté est bien un vendeur certifié (KYC validé).
     */
    private function ensureVerifiedVendeur(): User
    {
        /** @var User $user */
        $user = Auth::user();
        $user->syncVerificationStatus();

        if (($user->profil ?? 'client') !== 'vendeur') {
            abort(403, __('Cet espace financier est strictement réservé aux Vendeurs certifiés (KYC validé).'));
        }

        return $user;
    }

    /**
     * Affiche le portefeuille vendeur (Solde séquestre, Solde disponible, Coordonnées Flooz/TMoney/Banque, Retraits).
     */
    public function index()
    {
        $user = $this->ensureVerifiedVendeur();

        $payoutMethods = VendeurPayoutMethod::where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        $payouts = Payout::with('payoutMethod')
            ->where('vendeur_id', $user->id)
            ->latest()
            ->get();

        $sousCommandes = SousCommande::with(['commande.client', 'items.annonce'])
            ->where('vendeur_id', $user->id)
            ->whereHas('commande', fn ($q) => $q->where('statut_paiement', 'payee'))
            ->latest()
            ->get();

        return view('portefeuille.index', compact('user', 'payoutMethods', 'payouts', 'sousCommandes'));
    }

    /**
     * Enregistre ou met à jour une méthode de paiement vendeur (Flooz, TMoney ou Virement Bancaire).
     */
    public function storeMethod(Request $request)
    {
        $user = $this->ensureVerifiedVendeur();

        $type = (string) $request->input('type');

        $rules = [
            'type' => 'required|in:flooz,tmoney,banque',
            'nom_titulaire' => 'required|string|min:2|max:120',
            'is_default' => 'nullable|boolean',
        ];

        if (in_array($type, ['flooz', 'tmoney'], true)) {
            $rules['numero_telephone'] = ['required', 'string', 'regex:/^\+228\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}$/'];
        } else {
            $rules['rib_iban'] = 'required|string|min:8|max:120';
        }

        $request->validate($rules, [
            'type.required' => __('Veuillez sélectionner un mode de réception.'),
            'type.in' => __('Le mode de réception choisi est invalide.'),
            'nom_titulaire.required' => __('Veuillez indiquer le nom complet du titulaire du compte.'),
            'numero_telephone.required' => __('Le numéro de téléphone Mobile Money est obligatoire.'),
            'numero_telephone.regex' => __('Le numéro de téléphone doit respecter le format togolais strict (+228XXXXXXXX).'),
            'rib_iban.required' => __('Veuillez renseigner votre RIB ou IBAN bancaire.'),
            'rib_iban.min' => __('Le RIB / IBAN doit contenir au moins 8 caractères.'),
        ]);

        $cleanPhone = in_array($type, ['flooz', 'tmoney'], true)
            ? FedaPayService::normalizeTogoPhone($request->input('numero_telephone'))
            : null;

        DB::transaction(function () use ($user, $request, $type, $cleanPhone) {
            VendeurPayoutMethod::where('user_id', $user->id)->update(['is_default' => false]);

            VendeurPayoutMethod::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'type' => $type,
                ],
                [
                    'nom_titulaire' => trim((string) $request->input('nom_titulaire')),
                    'numero_telephone' => $cleanPhone,
                    'rib_iban' => $type === 'banque' ? strtoupper(trim((string) $request->input('rib_iban'))) : null,
                    'is_default' => true,
                ]
            );
        });

        return redirect()->route('portefeuille.index')
            ->with('success', __('Vos coordonnées de paiement (:type) ont été enregistrées avec succès.', [
                'type' => strtoupper($type),
            ]));
    }

    /**
     * Déclenche un retrait du solde disponible vers la méthode de paiement choisie via FedaPay Payout Sandbox.
     */
    public function withdraw(Request $request)
    {
        $user = $this->ensureVerifiedVendeur();

        $request->validate([
            'payout_method_id' => 'required|integer|exists:vendeur_payout_methods,id',
            'montant' => 'required|numeric|min:100',
        ], [
            'payout_method_id.required' => __('Veuillez sélectionner un compte de réception pour votre retrait.'),
            'montant.required' => __('Veuillez indiquer le montant à retirer.'),
            'montant.min' => __('Le montant minimum de retrait est de 100 FCFA.'),
        ]);

        $method = VendeurPayoutMethod::where('id', $request->input('payout_method_id'))
            ->where('user_id', $user->id)
            ->firstOrFail();

        $montant = round((float) $request->input('montant'), 2);

        $result = DB::transaction(function () use ($user, $method, $montant) {
            /** @var User $lockedVendeur */
            $lockedVendeur = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if ((float) $lockedVendeur->solde_disponible < $montant) {
                return [
                    'ok' => false,
                    'message' => __('Solde disponible insuffisant pour ce retrait (disponible : :bal FCFA).', [
                        'bal' => number_format((float) $lockedVendeur->solde_disponible, 0, ',', ' '),
                    ]),
                ];
            }

            $lockedVendeur->solde_disponible = max(0, (float) $lockedVendeur->solde_disponible - $montant);
            $lockedVendeur->saveQuietly();

            $payoutRes = FedaPayService::createAndSendPayout(
                $lockedVendeur,
                $montant,
                $method->type,
                $method->numero_telephone,
                "Retrait Vendeur #{$lockedVendeur->id}"
            );

            $payout = Payout::create([
                'vendeur_id' => $lockedVendeur->id,
                'payout_method_id' => $method->id,
                'montant' => $montant,
                'statut' => 'envoye',
                'fedapay_payout_id' => $payoutRes['payout_id'],
                'payout_reference' => $payoutRes['payout_id'],
            ]);

            return [
                'ok' => true,
                'payout' => $payout,
                'message' => __('Retrait de :amount FCFA envoyé avec succès vers :method !', [
                    'amount' => number_format($montant, 0, ',', ' '),
                    'method' => $method->typeLabel() . ($method->numero_telephone ? ' (' . $method->numero_telephone . ')' : ''),
                ]),
            ];
        });

        if (!$result['ok']) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->route('portefeuille.index')
            ->with('success', $result['message']);
    }
}
