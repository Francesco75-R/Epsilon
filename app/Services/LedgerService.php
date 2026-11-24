<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\Litige;
use App\Models\Payout;
use App\Models\Remboursement;
use App\Models\SousCommande;
use App\Models\Transaction;
use App\Models\VendeurCompteBancaire;
use App\Models\Wallet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LedgerService
{
    public static function getOrCreatePlatformWalletLocked(): Wallet
    {
        $wallet = Wallet::where('type', 'plateforme')->lockForUpdate()->first();
        if ($wallet) {
            return $wallet;
        }

        return Wallet::create([
            'type' => 'plateforme',
            'user_id' => null,
            'solde_sequestre' => 0,
            'solde_disponible' => 0,
            'solde_retrait_en_cours' => 0,
            'fonds_sequestre' => 0,
            'commissions' => 0,
            'retraits_a_verser' => 0,
        ]);
    }

    public static function getOrCreateSellerWalletLocked(int $userId): Wallet
    {
        $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
        if ($wallet) {
            return $wallet;
        }

        return Wallet::create([
            'type' => 'vendeur',
            'user_id' => $userId,
            'solde_sequestre' => 0,
            'solde_disponible' => 0,
            'solde_retrait_en_cours' => 0,
            'fonds_sequestre' => 0,
            'commissions' => 0,
            'retraits_a_verser' => 0,
        ]);
    }

    private static function append(array $attributes): Transaction
    {
        $meta = $attributes['meta'] ?? [];
        if (!array_key_exists('frais_stripe', $meta)) {
            $meta['frais_stripe'] = null;
        }

        return Transaction::create([
            'reference' => Transaction::generateUniqueReference(),
            'partie' => $attributes['partie'],
            'user_id' => $attributes['user_id'] ?? null,
            'wallet_id' => $attributes['wallet_id'] ?? null,
            'type' => $attributes['type'],
            'sens' => $attributes['sens'],
            'compartiment' => $attributes['compartiment'],
            'montant' => (int) $attributes['montant'],
            'solde_apres' => array_key_exists('solde_apres', $attributes) ? $attributes['solde_apres'] : null,
            'commande_id' => $attributes['commande_id'] ?? null,
            'sous_commande_id' => $attributes['sous_commande_id'] ?? null,
            'remboursement_id' => $attributes['remboursement_id'] ?? null,
            'payout_id' => $attributes['payout_id'] ?? null,
            'stripe_ref' => $attributes['stripe_ref'] ?? null,
            'libelle' => $attributes['libelle'],
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }

    /**
     * Événement 1 : Paiement carte confirmé.
     */
    public static function enregistrerPaiementConfirme(Commande $commande, Collection $sousCommandes): void
    {
        if ($commande->legacy) {
            return;
        }

        $totalEncaisse = (int) $sousCommandes->sum('montant');
        if ($totalEncaisse <= 0) {
            return;
        }

        // 1. Écriture Client (sortie carte)
        self::append([
            'partie' => 'client',
            'user_id' => $commande->client_id,
            'wallet_id' => null,
            'type' => 'paiement_carte',
            'sens' => 'sortie',
            'compartiment' => 'carte',
            'montant' => $totalEncaisse,
            'solde_apres' => null,
            'commande_id' => $commande->id,
            'stripe_ref' => $commande->stripe_payment_intent,
            'libelle' => "Paiement par carte Stripe ({$commande->maskedCardLabel()}) • Commande {$commande->reference}",
            'meta' => [
                'card_brand' => $commande->stripe_card_brand,
                'card_last4' => $commande->stripe_card_last4,
                'session_id' => $commande->stripe_session_id,
            ],
        ]);

        // 2. Écriture Plateforme Epsilon (fonds_sequestre + totalEncaisse)
        $platformWallet = self::getOrCreatePlatformWalletLocked();
        $platformWallet->fonds_sequestre = (int) $platformWallet->fonds_sequestre + $totalEncaisse;
        $platformWallet->save();

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'sequestre_credit',
            'sens' => 'entree',
            'compartiment' => 'sequestre',
            'montant' => $totalEncaisse,
            'solde_apres' => $platformWallet->fonds_sequestre,
            'commande_id' => $commande->id,
            'stripe_ref' => $commande->stripe_payment_intent,
            'libelle' => "Mise sous séquestre Epsilon • Commande {$commande->reference}",
        ]);

        // 3. Écritures par Vendeur (solde_sequestre + montant_vendeur)
        foreach ($sousCommandes as $sc) {
            if ($sc->legacy || (int) $sc->montant_vendeur <= 0) {
                continue;
            }
            $sellerWallet = self::getOrCreateSellerWalletLocked((int) $sc->vendeur_id);
            $sellerWallet->solde_sequestre = (int) $sellerWallet->solde_sequestre + (int) $sc->montant_vendeur;
            $sellerWallet->save();

            self::append([
                'partie' => 'vendeur',
                'user_id' => $sc->vendeur_id,
                'wallet_id' => $sellerWallet->id,
                'type' => 'sequestre_credit',
                'sens' => 'entree',
                'compartiment' => 'sequestre',
                'montant' => (int) $sc->montant_vendeur,
                'solde_apres' => $sellerWallet->solde_sequestre,
                'commande_id' => $commande->id,
                'sous_commande_id' => $sc->id,
                'stripe_ref' => $commande->stripe_payment_intent,
                'libelle' => "Crédit sous séquestre • {$commande->reference}",
                'meta' => [
                    'montant_brut' => (int) $sc->montant,
                    'commission_epsilon' => (int) $sc->commission_epsilon,
                ],
            ]);
        }
    }

    /**
     * Événement 2 : Livraison signée (code 6 chiffres validé).
     */
    public static function enregistrerLivraisonConfirmee(SousCommande $sc): void
    {
        if ($sc->legacy) {
            return;
        }

        $sc->loadMissing('commande');
        $ref = $sc->commande?->reference ?? ('#' . $sc->commande_id);

        // 1. Vendeur : séquestre -> disponible
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $sc->vendeur_id);
        $sellerWallet->solde_sequestre = (int) $sellerWallet->solde_sequestre - (int) $sc->montant_vendeur;
        $sellerWallet->solde_disponible = (int) $sellerWallet->solde_disponible + (int) $sc->montant_vendeur;
        $sellerWallet->save();

        self::append([
            'partie' => 'vendeur',
            'user_id' => $sc->vendeur_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'livraison_confirmee',
            'sens' => 'sortie',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant_vendeur,
            'solde_apres' => $sellerWallet->solde_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'libelle' => "Sortie du séquestre après livraison • {$ref}",
        ]);

        self::append([
            'partie' => 'vendeur',
            'user_id' => $sc->vendeur_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'livraison_confirmee',
            'sens' => 'entree',
            'compartiment' => 'disponible',
            'montant' => (int) $sc->montant_vendeur,
            'solde_apres' => $sellerWallet->solde_disponible,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'libelle' => "Libération vers solde disponible • {$ref}",
        ]);

        // 2. Plateforme : fonds_sequestre - montant, commissions + commission_epsilon
        $platformWallet = self::getOrCreatePlatformWalletLocked();
        $platformWallet->fonds_sequestre = (int) $platformWallet->fonds_sequestre - (int) $sc->montant;
        $platformWallet->commissions = (int) $platformWallet->commissions + (int) $sc->commission_epsilon;
        $platformWallet->save();

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'livraison_confirmee',
            'sens' => 'sortie',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant,
            'solde_apres' => $platformWallet->fonds_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'libelle' => "Sortie séquestre Epsilon suite à livraison • {$ref}",
        ]);

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'commission',
            'sens' => 'entree',
            'compartiment' => 'commissions',
            'montant' => (int) $sc->commission_epsilon,
            'solde_apres' => $platformWallet->commissions,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'libelle' => "Commission Epsilon acquise • {$ref}",
        ]);

        // 3. Création automatique de la demande de virement vers le RIB si le vendeur en possède un
        $autoPayoutId = null;
        if ((int) $sc->montant_vendeur > 0) {
            $compte = VendeurCompteBancaire::where('user_id', $sc->vendeur_id)
                ->orderByDesc('id')
                ->first();

            $alreadyHasPayout = Payout::where('sous_commande_id', $sc->id)
                ->lockForUpdate()
                ->exists();

            if ($compte && !$alreadyHasPayout) {
                $payout = Payout::create([
                    'user_id' => $sc->vendeur_id,
                    'montant' => (int) $sc->montant_vendeur,
                    'compte_bancaire_id' => $compte->id,
                    'rib_snapshot' => (string) $compte->rib,
                    'statut' => 'demande',
                    'auto' => true,
                    'sous_commande_id' => $sc->id,
                ]);

                self::enregistrerRetraitDemande($payout);
                $autoPayoutId = $payout->id;
            }
        }

        $scId = $sc->id;
        DB::afterCommit(function () use ($scId, $autoPayoutId) {
            CommandeService::sendVirementEnCoursEmail($scId, $autoPayoutId);
        });
    }

    /**
     * Événement 3 : Remboursement sur carte Stripe (avant livraison ou rupture de stock).
     */
    public static function enregistrerRemboursement(SousCommande $sc, Remboursement $remb, bool $isOutOfStockAfterSkip = false): void
    {
        if ($sc->legacy) {
            return;
        }

        $sc->loadMissing('commande');
        $commande = $sc->commande;
        $ref = $commande?->reference ?? ('#' . $sc->commande_id);

        // 1. Client : entrée sur carte
        self::append([
            'partie' => 'client',
            'user_id' => $remb->user_id,
            'wallet_id' => null,
            'type' => 'remboursement_carte',
            'sens' => 'entree',
            'compartiment' => 'carte',
            'montant' => (int) $remb->montant,
            'solde_apres' => null,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'remboursement_id' => $remb->id,
            'stripe_ref' => $remb->stripe_refund_id,
            'libelle' => "Remboursement carte Stripe • {$ref}",
        ]);

        if ($isOutOfStockAfterSkip) {
            // Cas rupture de stock au moment de la finalisation avant crédit séquestre
            return;
        }

        // 2. Vendeur : sortie séquestre
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $sc->vendeur_id);
        $sellerWallet->solde_sequestre = (int) $sellerWallet->solde_sequestre - (int) $sc->montant_vendeur;
        $sellerWallet->save();

        self::append([
            'partie' => 'vendeur',
            'user_id' => $sc->vendeur_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'remboursement_carte',
            'sens' => 'sortie',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant_vendeur,
            'solde_apres' => $sellerWallet->solde_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'remboursement_id' => $remb->id,
            'stripe_ref' => $remb->stripe_refund_id,
            'libelle' => "Annulation séquestre suite à remboursement • {$ref}",
        ]);

        // 3. Plateforme : fonds_sequestre - montant
        $platformWallet = self::getOrCreatePlatformWalletLocked();
        $platformWallet->fonds_sequestre = (int) $platformWallet->fonds_sequestre - (int) $sc->montant;
        $platformWallet->save();

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'remboursement_carte',
            'sens' => 'sortie',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant,
            'solde_apres' => $platformWallet->fonds_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'remboursement_id' => $remb->id,
            'stripe_ref' => $remb->stripe_refund_id,
            'libelle' => "Sortie séquestre Epsilon (remboursement carte) • {$ref}",
        ]);
    }

    /**
     * Événement 4 : Litige ouvert (information + gel logique).
     */
    public static function enregistrerLitigeOuvert(SousCommande $sc, Litige $litige): void
    {
        $sc->loadMissing('commande');
        $clientId = $sc->commande?->client_id;
        $ref = $sc->commande?->reference ?? ('EPS-' . $sc->commande_id);
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $sc->vendeur_id);
        $platformWallet = self::getOrCreatePlatformWalletLocked();

        if ($clientId) {
            self::append([
                'partie' => 'client',
                'user_id' => $clientId,
                'wallet_id' => null,
                'type' => 'litige_gele',
                'sens' => 'transfert',
                'compartiment' => 'carte',
                'montant' => (int) $sc->montant,
                'solde_apres' => null,
                'commande_id' => $sc->commande_id,
                'sous_commande_id' => $sc->id,
                'libelle' => "Litige ouvert • Fonds gelés ({$ref})",
                'meta' => ['litige_id' => $litige->id, 'motif' => $litige->motif],
            ]);
        }

        self::append([
            'partie' => 'vendeur',
            'user_id' => $sc->vendeur_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'litige_gele',
            'sens' => 'transfert',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant_vendeur,
            'solde_apres' => $sellerWallet->solde_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'libelle' => "Litige ouvert • Séquestre gelé ({$ref})",
            'meta' => ['litige_id' => $litige->id, 'motif' => $litige->motif],
        ]);

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'litige_gele',
            'sens' => 'transfert',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant,
            'solde_apres' => $platformWallet->fonds_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'libelle' => "Litige ouvert • Fonds maintenus en séquestre ({$ref})",
            'meta' => ['litige_id' => $litige->id, 'motif' => $litige->motif],
        ]);
    }

    /**
     * Événement 5 : Litige résolu par l'admin.
     */
    public static function enregistrerLitigeResolu(SousCommande $sc, Litige $litige, string $issue, ?Remboursement $remb = null): void
    {
        $sc->loadMissing('commande');
        $clientId = $sc->commande?->client_id;
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $sc->vendeur_id);
        $platformWallet = self::getOrCreatePlatformWalletLocked();
        $issueLabel = $issue === 'resolu_remboursement' ? 'Remboursement client' : 'Libération vendeur';

        if ($clientId) {
            self::append([
                'partie' => 'client',
                'user_id' => $clientId,
                'wallet_id' => null,
                'type' => 'litige_resolu',
                'sens' => 'transfert',
                'compartiment' => 'carte',
                'montant' => (int) $sc->montant,
                'solde_apres' => null,
                'commande_id' => $sc->commande_id,
                'sous_commande_id' => $sc->id,
                'remboursement_id' => $remb?->id,
                'libelle' => "Litige #{$litige->id} résolu ({$issueLabel})",
                'meta' => ['litige_id' => $litige->id, 'issue' => $issue],
            ]);
        }

        self::append([
            'partie' => 'vendeur',
            'user_id' => $sc->vendeur_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'litige_resolu',
            'sens' => 'transfert',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant_vendeur,
            'solde_apres' => $sellerWallet->solde_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'remboursement_id' => $remb?->id,
            'libelle' => "Litige #{$litige->id} résolu ({$issueLabel})",
            'meta' => ['litige_id' => $litige->id, 'issue' => $issue],
        ]);

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'litige_resolu',
            'sens' => 'transfert',
            'compartiment' => 'sequestre',
            'montant' => (int) $sc->montant,
            'solde_apres' => $platformWallet->fonds_sequestre,
            'commande_id' => $sc->commande_id,
            'sous_commande_id' => $sc->id,
            'remboursement_id' => $remb?->id,
            'libelle' => "Litige #{$litige->id} résolu ({$issueLabel})",
            'meta' => ['litige_id' => $litige->id, 'issue' => $issue],
        ]);

        if ($issue === 'resolu_remboursement' && $remb) {
            self::enregistrerRemboursement($sc, $remb);
        } elseif ($issue === 'resolu_liberation') {
            self::enregistrerLivraisonConfirmee($sc);
        }
    }

    /**
     * Événement 6 : Demande de retrait bancaire (Vendeur).
     */
    public static function enregistrerRetraitDemande(Payout $payout): void
    {
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $payout->user_id);
        $montant = (int) $payout->montant;

        $sellerWallet->solde_disponible = (int) $sellerWallet->solde_disponible - $montant;
        $sellerWallet->solde_retrait_en_cours = (int) $sellerWallet->solde_retrait_en_cours + $montant;
        $sellerWallet->save();

        self::append([
            'partie' => 'vendeur',
            'user_id' => $payout->user_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'retrait_demande',
            'sens' => 'sortie',
            'compartiment' => 'disponible',
            'montant' => $montant,
            'solde_apres' => $sellerWallet->solde_disponible,
            'payout_id' => $payout->id,
            'libelle' => "Demande de retrait bancaire #{$payout->id}",
        ]);

        self::append([
            'partie' => 'vendeur',
            'user_id' => $payout->user_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'retrait_demande',
            'sens' => 'entree',
            'compartiment' => 'retrait_en_cours',
            'montant' => $montant,
            'solde_apres' => $sellerWallet->solde_retrait_en_cours,
            'payout_id' => $payout->id,
            'libelle' => "Fonds réservés pour virement bancaire #{$payout->id}",
        ]);
    }

    /**
     * Événement 7 : Approbation d'un retrait par l'Admin.
     */
    public static function enregistrerRetraitApprouve(Payout $payout, int $adminId): void
    {
        $montant = (int) $payout->montant;
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $payout->user_id);
        $platformWallet = self::getOrCreatePlatformWalletLocked();

        $platformWallet->retraits_a_verser = (int) $platformWallet->retraits_a_verser + $montant;
        $platformWallet->save();

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'retrait_approuve',
            'sens' => 'entree',
            'compartiment' => 'retrait_en_cours',
            'montant' => $montant,
            'solde_apres' => $platformWallet->retraits_a_verser,
            'payout_id' => $payout->id,
            'libelle' => "Retrait #{$payout->id} approuvé par Admin #{$adminId} (à virer)",
            'meta' => ['admin_id' => $adminId],
        ]);

        self::append([
            'partie' => 'vendeur',
            'user_id' => $payout->user_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'retrait_approuve',
            'sens' => 'transfert',
            'compartiment' => 'retrait_en_cours',
            'montant' => $montant,
            'solde_apres' => $sellerWallet->solde_retrait_en_cours,
            'payout_id' => $payout->id,
            'libelle' => "Demande de retrait #{$payout->id} approuvée par l'administration",
            'meta' => ['admin_id' => $adminId],
        ]);
    }

    /**
     * Événement 8 : Retrait marqué payé (virement bancaire effectué + reference_virement).
     */
    public static function enregistrerRetraitPaye(Payout $payout, int $adminId): void
    {
        $montant = (int) $payout->montant;
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $payout->user_id);
        $platformWallet = self::getOrCreatePlatformWalletLocked();

        $sellerWallet->solde_retrait_en_cours = (int) $sellerWallet->solde_retrait_en_cours - $montant;
        $sellerWallet->save();

        $platformWallet->retraits_a_verser = (int) $platformWallet->retraits_a_verser - $montant;
        $platformWallet->save();

        self::append([
            'partie' => 'vendeur',
            'user_id' => $payout->user_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'retrait_paye',
            'sens' => 'sortie',
            'compartiment' => 'retrait_en_cours',
            'montant' => $montant,
            'solde_apres' => $sellerWallet->solde_retrait_en_cours,
            'payout_id' => $payout->id,
            'libelle' => "Virement bancaire payé (#{$payout->id} • Réf. {$payout->reference_virement})",
            'meta' => ['admin_id' => $adminId, 'reference_virement' => $payout->reference_virement],
        ]);

        self::append([
            'partie' => 'plateforme',
            'user_id' => null,
            'wallet_id' => $platformWallet->id,
            'type' => 'retrait_paye',
            'sens' => 'sortie',
            'compartiment' => 'retrait_en_cours',
            'montant' => $montant,
            'solde_apres' => $platformWallet->retraits_a_verser,
            'payout_id' => $payout->id,
            'libelle' => "Sortie trésorerie Epsilon • Virement vendeur #{$payout->id} ({$payout->reference_virement})",
            'meta' => ['admin_id' => $adminId, 'reference_virement' => $payout->reference_virement],
        ]);
    }

    /**
     * Événement 9 : Retrait rejeté (restitution vers solde_disponible).
     */
    public static function enregistrerRetraitRejete(Payout $payout, string $previousStatut, int $adminId, string $motifRejet): void
    {
        $montant = (int) $payout->montant;
        $sellerWallet = self::getOrCreateSellerWalletLocked((int) $payout->user_id);
        $platformWallet = self::getOrCreatePlatformWalletLocked();

        $sellerWallet->solde_retrait_en_cours = (int) $sellerWallet->solde_retrait_en_cours - $montant;
        $sellerWallet->solde_disponible = (int) $sellerWallet->solde_disponible + $montant;
        $sellerWallet->save();

        self::append([
            'partie' => 'vendeur',
            'user_id' => $payout->user_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'retrait_rejete',
            'sens' => 'sortie',
            'compartiment' => 'retrait_en_cours',
            'montant' => $montant,
            'solde_apres' => $sellerWallet->solde_retrait_en_cours,
            'payout_id' => $payout->id,
            'libelle' => "Retrait #{$payout->id} rejeté ({$motifRejet})",
            'meta' => ['admin_id' => $adminId, 'motif_rejet' => $motifRejet],
        ]);

        self::append([
            'partie' => 'vendeur',
            'user_id' => $payout->user_id,
            'wallet_id' => $sellerWallet->id,
            'type' => 'retrait_rejete',
            'sens' => 'entree',
            'compartiment' => 'disponible',
            'montant' => $montant,
            'solde_apres' => $sellerWallet->solde_disponible,
            'payout_id' => $payout->id,
            'libelle' => "Restitution sur solde disponible suite au rejet du retrait #{$payout->id}",
            'meta' => ['admin_id' => $adminId, 'motif_rejet' => $motifRejet],
        ]);

        if ($previousStatut === 'approuve') {
            $platformWallet->retraits_a_verser = (int) $platformWallet->retraits_a_verser - $montant;
            $platformWallet->save();

            self::append([
                'partie' => 'plateforme',
                'user_id' => null,
                'wallet_id' => $platformWallet->id,
                'type' => 'retrait_rejete',
                'sens' => 'sortie',
                'compartiment' => 'retrait_en_cours',
                'montant' => $montant,
                'solde_apres' => $platformWallet->retraits_a_verser,
                'payout_id' => $payout->id,
                'libelle' => "Annulation d'engagement retrait #{$payout->id} rejeté par Admin #{$adminId}",
                'meta' => ['admin_id' => $adminId, 'motif_rejet' => $motifRejet],
            ]);
        } else {
            self::append([
                'partie' => 'plateforme',
                'user_id' => null,
                'wallet_id' => $platformWallet->id,
                'type' => 'retrait_rejete',
                'sens' => 'transfert',
                'compartiment' => 'retrait_en_cours',
                'montant' => $montant,
                'solde_apres' => $platformWallet->retraits_a_verser,
                'payout_id' => $payout->id,
                'libelle' => "Demande de retrait #{$payout->id} rejetée avant approbation",
                'meta' => ['admin_id' => $adminId, 'motif_rejet' => $motifRejet],
            ]);
        }
    }

    /**
     * Contrôle complet de cohérence financière (wallet:reconcile + Dashboard Admin).
     */
    public static function reconcileReport(): array
    {
        $discrepancies = [];

        $platformWallet = Wallet::where('type', 'plateforme')->first();
        $sellerWallets = Wallet::where('type', 'vendeur')->get();

        if (!$platformWallet) {
            $discrepancies[] = 'Portefeuille plateforme Epsilon introuvable.';
        }

        $sumSellerEscrow = (int) $sellerWallets->sum('solde_sequestre');
        $pendingCommissions = (int) DB::table('sous_commandes')
            ->where('legacy', false)
            ->whereIn('statut', ['en_preparation', 'en_livraison', 'litige'])
            ->sum('commission_epsilon');

        $expectedPlatformEscrow = $sumSellerEscrow + $pendingCommissions;
        $actualPlatformEscrow = $platformWallet ? (int) $platformWallet->fonds_sequestre : 0;

        if ($actualPlatformEscrow !== $expectedPlatformEscrow) {
            $discrepancies[] = "Écart fonds_sequestre : plateforme={$actualPlatformEscrow} FCFA vs attendu={$expectedPlatformEscrow} FCFA (vendeurs={$sumSellerEscrow} + commissions_en_attente={$pendingCommissions}).";
        }

        $expectedRetraitsAVerser = (int) Payout::where('statut', 'approuve')->sum('montant');
        $actualRetraitsAVerser = $platformWallet ? (int) $platformWallet->retraits_a_verser : 0;
        if ($actualRetraitsAVerser !== $expectedRetraitsAVerser) {
            $discrepancies[] = "Écart retraits_a_verser : plateforme={$actualRetraitsAVerser} FCFA vs payouts approuvés={$expectedRetraitsAVerser} FCFA.";
        }

        $sumSellerWithdrawPending = (int) $sellerWallets->sum('solde_retrait_en_cours');
        $expectedSellerWithdrawPending = (int) Payout::whereIn('statut', ['demande', 'approuve'])->sum('montant');
        if ($sumSellerWithdrawPending !== $expectedSellerWithdrawPending) {
            $discrepancies[] = "Écart solde_retrait_en_cours global : wallets={$sumSellerWithdrawPending} FCFA vs payouts en attente/approuvés={$expectedSellerWithdrawPending} FCFA.";
        }

        // Vérifier que pour chaque wallet, le solde de chaque compartiment == somme des écritures du journal
        $ledgerSums = Transaction::selectRaw("wallet_id, compartiment, SUM(CASE WHEN sens = 'entree' THEN montant WHEN sens = 'sortie' THEN -montant ELSE 0 END) as net")
            ->whereNotNull('wallet_id')
            ->groupBy('wallet_id', 'compartiment')
            ->get()
            ->groupBy('wallet_id');

        foreach (Wallet::all() as $wallet) {
            $rows = ($ledgerSums->get($wallet->id) ?? collect())->keyBy('compartiment');
            $net = fn (string $comp): int => (int) ($rows->get($comp)->net ?? 0);

            if ($wallet->isPlateforme()) {
                if ((int) $wallet->fonds_sequestre !== $net('sequestre')) {
                    $discrepancies[] = "Wallet Plateforme #{$wallet->id} fonds_sequestre ({$wallet->fonds_sequestre}) != journal ({$net('sequestre')}).";
                }
                if ((int) $wallet->commissions !== $net('commissions')) {
                    $discrepancies[] = "Wallet Plateforme #{$wallet->id} commissions ({$wallet->commissions}) != journal ({$net('commissions')}).";
                }
                if ((int) $wallet->retraits_a_verser !== $net('retrait_en_cours')) {
                    $discrepancies[] = "Wallet Plateforme #{$wallet->id} retraits_a_verser ({$wallet->retraits_a_verser}) != journal ({$net('retrait_en_cours')}).";
                }
            } else {
                if ((int) $wallet->solde_sequestre !== $net('sequestre')) {
                    $discrepancies[] = "Wallet Vendeur #{$wallet->id} (User #{$wallet->user_id}) solde_sequestre ({$wallet->solde_sequestre}) != journal ({$net('sequestre')}).";
                }
                if ((int) $wallet->solde_disponible !== $net('disponible')) {
                    $discrepancies[] = "Wallet Vendeur #{$wallet->id} (User #{$wallet->user_id}) solde_disponible ({$wallet->solde_disponible}) != journal ({$net('disponible')}).";
                }
                if ((int) $wallet->solde_retrait_en_cours !== $net('retrait_en_cours')) {
                    $discrepancies[] = "Wallet Vendeur #{$wallet->id} (User #{$wallet->user_id}) solde_retrait_en_cours ({$wallet->solde_retrait_en_cours}) != journal ({$net('retrait_en_cours')}).";
                }
            }
        }

        return [
            'ok' => empty($discrepancies),
            'discrepancies' => $discrepancies,
            'summary' => [
                'fonds_sequestre' => $actualPlatformEscrow,
                'somme_vendeurs_sequestre' => $sumSellerEscrow,
                'commissions' => $platformWallet ? (int) $platformWallet->commissions : 0,
                'retraits_a_verser' => $actualRetraitsAVerser,
                'wallets_verifies' => Wallet::count(),
                'transactions_totales' => Transaction::count(),
            ],
        ];
    }
}
