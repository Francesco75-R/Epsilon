<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function view(User $user, Wallet $wallet): bool
    {
        return !$wallet->isPlateforme() && (int) $wallet->user_id === (int) $user->id;
    }

    public function viewPlatform(User $user): bool
    {
        return false; // Réservé exclusivement au guard auth('admin')
    }
}
