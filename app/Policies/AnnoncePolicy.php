<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Annonce;
use App\Models\User;

class AnnoncePolicy
{
    public function manage(User $user, Annonce $annonce): bool
    {
        return (int) $user->id === (int) $annonce->user_id;
    }

    public function update(User $user, Annonce $annonce): bool
    {
        return $this->manage($user, $annonce);
    }

    public function delete(User $user, Annonce $annonce): bool
    {
        return $this->manage($user, $annonce);
    }
}
