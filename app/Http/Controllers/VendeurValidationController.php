<?php

namespace App\Http\Controllers;

use App\Models\SousCommande;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VendeurValidationController extends Controller
{
    /**
     * Espace « Validation » du vendeur :
     * - Onglet « Nouveau » : sous-commandes en_preparation / en_livraison
     * - Onglet « Déjà validé » : sous-commandes livree
     * Jamais de code à 6 chiffres exposé au vendeur.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (($user->profil ?? 'client') !== 'vendeur') {
            abort(403, __('Espace réservé aux vendeurs vérifiés.'));
        }

        $onglet = $request->query('onglet') === 'valide' ? 'valide' : 'nouveau';
        $search = trim((string) $request->query('q', ''));

        $baseQuery = SousCommande::with(['commande.client', 'items.annonce'])
            ->where('vendeur_id', $user->id)
            ->nonLegacy();

        if ($search !== '') {
            $baseQuery->whereHas('commande.client', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nom', 'like', "%{$search}%")
                        ->orWhere('prenom', 'like', "%{$search}%");
                });
            });
        }

        $nouveauCount = SousCommande::where('vendeur_id', $user->id)
            ->nonLegacy()
            ->whereIn('statut', ['en_preparation', 'en_livraison'])
            ->count();

        $valideCount = SousCommande::where('vendeur_id', $user->id)
            ->nonLegacy()
            ->where('statut', 'livree')
            ->count();

        $itemsQuery = clone $baseQuery;
        if ($onglet === 'valide') {
            $itemsQuery->where('statut', 'livree')->orderByDesc('livree_at');
        } else {
            $itemsQuery->whereIn('statut', ['en_preparation', 'en_livraison'])->orderByDesc('id');
        }

        $sousCommandes = $itemsQuery->paginate(12)->withQueryString();

        return view('validation.index', compact(
            'user',
            'onglet',
            'search',
            'nouveauCount',
            'valideCount',
            'sousCommandes'
        ));
    }

    /**
     * Régénère le jeton secret de validation livreur et invalide immédiatement l'ancien lien.
     */
    public function regenerateToken(Request $request, SousCommande $sousCommande)
    {
        Gate::authorize('viewSeller', $sousCommande);

        if ($sousCommande->legacy) {
            abort(404);
        }

        $regenerated = DB::transaction(function () use ($sousCommande) {
            $locked = SousCommande::where('id', $sousCommande->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->statut, ['en_preparation', 'en_livraison'], true)) {
                return false;
            }

            $locked->delivery_token = SousCommande::generateUniqueDeliveryToken();
            $locked->save();

            return true;
        });

        if (!$regenerated) {
            return redirect()->route('validation.index')
                ->with('warning', __('Ce lien ne peut plus être régénéré depuis son statut actuel.'));
        }

        return redirect()->route('validation.index', ['onglet' => 'nouveau'])
            ->with('success', __('Nouveau lien de validation livreur généré. L\'ancien lien est désormais invalide.'));
    }

    /**
     * Renvoie l'e-mail contenant le lien de validation au vendeur (limité à 1 envoi par minute).
     */
    public function resendEmail(SousCommande $sousCommande)
    {
        Gate::authorize('viewSeller', $sousCommande);

        if ($sousCommande->legacy || !in_array($sousCommande->statut, ['en_preparation', 'en_livraison'], true) || empty($sousCommande->delivery_token)) {
            return redirect()->route('validation.index')
                ->with('warning', __('Cette commande ne permet pas le renvoi d\'e-mail de validation.'));
        }

        $sent = \App\Services\CommandeService::sendSellerValidationEmailForSubOrder($sousCommande, true);

        if (!$sent) {
            return redirect()->route('validation.index', ['onglet' => 'nouveau'])
                ->with('error', __('Impossible de renvoyer l\'e-mail pour le moment. Vérifiez la configuration SMTP.'));
        }

        return redirect()->route('validation.index', ['onglet' => 'nouveau'])
            ->with('success', __('E-mail contenant le lien de validation renvoyé à votre adresse.'));
    }
}
