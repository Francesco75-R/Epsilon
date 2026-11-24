<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        if ($transaction->partie === 'plateforme' || is_null($transaction->user_id)) {
            return false;
        }

        return (int) $transaction->user_id === (int) $user->id;
    }
}
