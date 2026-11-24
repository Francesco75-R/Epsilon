<?php

namespace App\Policies;

use App\Models\SousCommande;
use App\Models\User;

class SousCommandePolicy
{
    public function viewBuyer(User $user, SousCommande $sousCommande): bool
    {
        $sousCommande->loadMissing('commande');

        return $sousCommande->commande && (int) $sousCommande->commande->client_id === (int) $user->id;
    }

    public function viewSeller(User $user, SousCommande $sousCommande): bool
    {
        return (int) $sousCommande->vendeur_id === (int) $user->id;
    }

    public function openDispute(User $user, SousCommande $sousCommande): bool
    {
        return $this->viewBuyer($user, $sousCommande) || $this->viewSeller($user, $sousCommande);
    }
}
