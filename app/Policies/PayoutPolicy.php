<?php

namespace App\Policies;

use App\Models\Payout;
use App\Models\User;

class PayoutPolicy
{
    public function view(User $user, Payout $payout): bool
    {
        return (int) $payout->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return ($user->profil ?? 'client') === 'vendeur';
    }
}
