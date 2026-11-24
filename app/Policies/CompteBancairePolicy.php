<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendeurCompteBancaire;

class CompteBancairePolicy
{
    public function view(User $user, VendeurCompteBancaire $compte): bool
    {
        return (int) $compte->user_id === (int) $user->id;
    }

    public function manage(User $user, VendeurCompteBancaire $compte): bool
    {
        return (int) $compte->user_id === (int) $user->id
            && ($user->profil ?? 'client') === 'vendeur';
    }
}
