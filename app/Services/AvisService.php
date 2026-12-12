<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\AvisAnnonce;
use App\Models\AvisVendeur;
use App\Models\Commande;
use App\Models\SousCommande;
use App\Models\User;
use App\Support\Notation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AvisService
{
    public function moyenneGlobale(string $modele): float
    {
        if (! is_subclass_of($modele, Model::class)) {
            throw new InvalidArgumentException("Modèle d'avis invalide : {$modele}");
        }

        $agregat = $modele::query()
            ->publies()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(note), 0) as somme')
            ->first();

        $total = (int) ($agregat->total ?? 0);
        $somme = (int) ($agregat->somme ?? 0);
        $seuil = (int) config('avis.seuil_moyenne_globale', 10);

        if ($total < $seuil || $total <= 0) {
            return (float) config('avis.moyenne_defaut', 4.0);
        }

        return (float) ($somme / $total);
    }

    public function recalculerAnnonce(int $annonceId): void
    {
        DB::transaction(function () use ($annonceId): void {
            Annonce::query()->whereKey($annonceId)->lockForUpdate()->value('id');

            $agregat = AvisAnnonce::query()
                ->publies()
                ->where('annonce_id', $annonceId)
                ->selectRaw('COUNT(*) as total, COALESCE(SUM(note), 0) as somme')
                ->first();

            $nombre = (int) ($agregat->total ?? 0);
            $somme = (int) ($agregat->somme ?? 0);

            if ($nombre === 0) {
                Annonce::query()
                    ->whereKey($annonceId)
                    ->toBase()
                    ->update([
                        'avis_count' => 0,
                        'avis_moyenne' => null,
                        'score_classement' => null,
                    ]);

                return;
            }

            $moyenneGlobale = $this->moyenneGlobale(AvisAnnonce::class);
            $poidsPrior = (int) config('avis.poids_prior', 5);

            Annonce::query()
                ->whereKey($annonceId)
                ->toBase()
                ->update([
                    'avis_count' => $nombre,
                    'avis_moyenne' => Notation::moyenne($nombre, $somme),
                    'score_classement' => Notation::scorePondere($nombre, $somme, $moyenneGlobale, $poidsPrior),
                ]);
        });
    }

    public function recalculerVendeur(int $vendeurId): void
    {
        DB::transaction(function () use ($vendeurId): void {
            User::query()->whereKey($vendeurId)->lockForUpdate()->value('id');

            $agregat = AvisVendeur::query()
                ->publies()
                ->where('vendeur_id', $vendeurId)
                ->selectRaw('COUNT(*) as total, COALESCE(SUM(note), 0) as somme')
                ->first();

            $nombre = (int) ($agregat->total ?? 0);
            $somme = (int) ($agregat->somme ?? 0);

            if ($nombre === 0) {
                User::query()
                    ->whereKey($vendeurId)
                    ->toBase()
                    ->update([
                        'vendeur_avis_count' => 0,
                        'vendeur_avis_moyenne' => null,
                        'vendeur_score' => null,
                    ]);

                return;
            }

            $moyenneGlobale = $this->moyenneGlobale(AvisVendeur::class);
            $poidsPrior = (int) config('avis.poids_prior', 5);

            User::query()
                ->whereKey($vendeurId)
                ->toBase()
                ->update([
                    'vendeur_avis_count' => $nombre,
                    'vendeur_avis_moyenne' => Notation::moyenne($nombre, $somme),
                    'vendeur_score' => Notation::scorePondere($nombre, $somme, $moyenneGlobale, $poidsPrior),
                ]);
        });
    }

    public function raisonRefus($user, $sousCommande): ?string
    {
        if (! $user || ! $sousCommande) {
            return 'Cette commande ne peut pas être notée.';
        }

        $commande = $sousCommande->commande
            ?? (isset($sousCommande->commande_id) ? Commande::query()->find($sousCommande->commande_id) : null);

        if (! $commande || (int) $commande->client_id !== (int) $user->id) {
            return 'Cette commande ne peut pas être notée.';
        }

        if ((int) $sousCommande->vendeur_id === (int) $user->id) {
            return 'Vous ne pouvez pas noter votre propre boutique.';
        }

        if ((bool) ($sousCommande->legacy ?? false) || (bool) ($commande->legacy ?? false)) {
            return 'Cette commande ne peut pas être notée.';
        }

        if (($sousCommande->statut ?? null) !== 'livree') {
            return 'Seule une livraison validée peut être notée.';
        }

        if (empty($sousCommande->livree_at)) {
            return 'Seule une livraison validée peut être notée.';
        }

        $livreeAt = $sousCommande->livree_at instanceof \DateTimeInterface
            ? Carbon::instance($sousCommande->livree_at)
            : Carbon::parse($sousCommande->livree_at);

        $delaiJours = (int) config('avis.delai_notation_jours', 30);

        if (now()->gt($livreeAt->copy()->addDays($delaiJours))) {
            return 'Le délai pour noter cette commande est dépassé.';
        }

        $dejaNotee = AvisVendeur::query()
            ->where('sous_commande_id', $sousCommande->id)
            ->exists();

        if ($dejaNotee) {
            return 'Vous avez déjà noté cette commande.';
        }

        return null;
    }

    public function raisonRefusModification($user, SousCommande $sousCommande, ?AvisVendeur $avisVendeur): ?string
    {
        $sousCommande->loadMissing('commande');

        if (! $user || ! $sousCommande->commande || (int) $sousCommande->commande->client_id !== (int) $user->id) {
            return 'Cette commande ne peut pas être notée.';
        }
        if (! $avisVendeur || (int) $avisVendeur->sous_commande_id !== (int) $sousCommande->id || (int) $avisVendeur->acheteur_id !== (int) $user->id) {
            return 'Aucun avis trouvé pour cette commande.';
        }
        if ($avisVendeur->statut !== 'publie') {
            return 'Cet avis ne peut pas être modifié.';
        }
        if ($avisVendeur->created_at && $avisVendeur->created_at->lt(now()->subDays((int) config('avis.delai_modification_jours')))) {
            return 'Le délai de modification de cet avis est dépassé.';
        }

        return null;
    }

    public function enregistrerAvis($user, SousCommande $sousCommande, array $data): void
    {
        $sousCommande->loadMissing(['commande', 'items']);

        $refus = $this->raisonRefus($user, $sousCommande);
        if ($refus !== null) {
            throw ValidationException::withMessages([
                'avis' => __($refus),
            ]);
        }

        DB::transaction(function () use ($user, $sousCommande, $data) {
            if (AvisVendeur::query()->where('sous_commande_id', $sousCommande->id)->exists()) {
                throw ValidationException::withMessages([
                    'avis' => __('Vous avez déjà noté cette commande.'),
                ]);
            }

            $vendeurCommentaire = isset($data['vendeur_commentaire']) ? trim((string) $data['vendeur_commentaire']) : null;
            $vendeurCommentaire = $vendeurCommentaire !== '' ? $vendeurCommentaire : null;

            AvisVendeur::create([
                'sous_commande_id' => $sousCommande->id,
                'vendeur_id'       => $sousCommande->vendeur_id,
                'acheteur_id'      => $user->id,
                'note'             => (int) $data['vendeur_note'],
                'commentaire'      => $vendeurCommentaire,
                'statut'           => 'publie',
            ]);

            $validItems = $sousCommande->items->keyBy('id');
            $annoncesARecalculer = [];

            foreach ($data['items'] ?? [] as $itemId => $itemData) {
                $id = (int) $itemId;
                if (! $validItems->has($id)) {
                    throw ValidationException::withMessages([
                        'items' => __('Article invalide pour cette commande.'),
                    ]);
                }

                $note = $itemData['note'] ?? null;
                $commentaire = isset($itemData['commentaire']) ? trim((string) $itemData['commentaire']) : null;
                $commentaire = $commentaire !== '' ? $commentaire : null;

                if ($note === null || $note === '') {
                    if ($commentaire !== null) {
                        throw ValidationException::withMessages([
                            "items.{$id}.note" => __('Veuillez attribuer une note en étoiles pour accompagner votre commentaire.'),
                        ]);
                    }
                    continue;
                }

                $commandeItem = $validItems->get($id);

                AvisAnnonce::create([
                    'sous_commande_id' => $sousCommande->id,
                    'commande_item_id' => $commandeItem->id,
                    'annonce_id'       => $commandeItem->annonce_id,
                    'vendeur_id'       => $sousCommande->vendeur_id,
                    'acheteur_id'      => $user->id,
                    'note'             => (int) $note,
                    'commentaire'      => $commentaire,
                    'statut'           => 'publie',
                ]);

                $annoncesARecalculer[(int) $commandeItem->annonce_id] = true;
            }

            $this->recalculerVendeur((int) $sousCommande->vendeur_id);

            foreach (array_keys($annoncesARecalculer) as $annonceId) {
                $this->recalculerAnnonce((int) $annonceId);
            }
        });
    }

    public function modifierAvis($user, SousCommande $sousCommande, array $data): void
    {
        $sousCommande->loadMissing(['commande', 'items']);

        $avisVendeur = AvisVendeur::query()
            ->where('sous_commande_id', $sousCommande->id)
            ->first();

        $refus = $this->raisonRefusModification($user, $sousCommande, $avisVendeur);
        if ($refus !== null) {
            throw ValidationException::withMessages([
                'avis' => __($refus),
            ]);
        }

        DB::transaction(function () use ($user, $sousCommande, $avisVendeur, $data) {
            $vendeurCommentaire = isset($data['vendeur_commentaire']) ? trim((string) $data['vendeur_commentaire']) : null;
            $vendeurCommentaire = $vendeurCommentaire !== '' ? $vendeurCommentaire : null;

            $avisVendeur->update([
                'note'        => (int) $data['vendeur_note'],
                'commentaire' => $vendeurCommentaire,
            ]);

            $validItems = $sousCommande->items->keyBy('id');
            $existingItemAvis = AvisAnnonce::query()
                ->where('sous_commande_id', $sousCommande->id)
                ->where('acheteur_id', $user->id)
                ->get()
                ->keyBy('commande_item_id');

            $annoncesARecalculer = [];

            foreach ($data['items'] ?? [] as $itemId => $itemData) {
                $id = (int) $itemId;
                if (! $validItems->has($id)) {
                    throw ValidationException::withMessages([
                        'items' => __('Article invalide pour cette commande.'),
                    ]);
                }

                $commandeItem = $validItems->get($id);
                $note = $itemData['note'] ?? null;
                $commentaire = isset($itemData['commentaire']) ? trim((string) $itemData['commentaire']) : null;
                $commentaire = $commentaire !== '' ? $commentaire : null;

                $existant = $existingItemAvis->get($commandeItem->id);

                if ($existant) {
                    if ($existant->statut !== 'publie') {
                        continue;
                    }
                    if ($note !== null && $note !== '') {
                        $existant->update([
                            'note'        => (int) $note,
                            'commentaire' => $commentaire,
                        ]);
                        $annoncesARecalculer[(int) $commandeItem->annonce_id] = true;
                    }
                } elseif ($note !== null && $note !== '') {
                    AvisAnnonce::create([
                        'sous_commande_id' => $sousCommande->id,
                        'commande_item_id' => $commandeItem->id,
                        'annonce_id'       => $commandeItem->annonce_id,
                        'vendeur_id'       => $sousCommande->vendeur_id,
                        'acheteur_id'      => $user->id,
                        'note'             => (int) $note,
                        'commentaire'      => $commentaire,
                        'statut'           => 'publie',
                    ]);
                    $annoncesARecalculer[(int) $commandeItem->annonce_id] = true;
                } elseif ($commentaire !== null) {
                    throw ValidationException::withMessages([
                        "items.{$id}.note" => __('Veuillez attribuer une note en étoiles pour accompagner votre commentaire.'),
                    ]);
                }
            }

            $this->recalculerVendeur((int) $sousCommande->vendeur_id);

            foreach (array_keys($annoncesARecalculer) as $annonceId) {
                $this->recalculerAnnonce((int) $annonceId);
            }
        });
    }
}
