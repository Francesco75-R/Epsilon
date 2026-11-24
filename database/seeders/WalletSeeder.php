<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

class WalletSeeder extends Seeder
{
    public function run(): void
    {
        Wallet::firstOrCreate(
            ['type' => 'plateforme', 'user_id' => null],
            [
                'solde_sequestre' => 0,
                'solde_disponible' => 0,
                'solde_retrait_en_cours' => 0,
                'fonds_sequestre' => 0,
                'commissions' => 0,
                'retraits_a_verser' => 0,
            ]
        );

        User::query()->select('id')->chunkById(100, function ($users) {
            foreach ($users as $u) {
                Wallet::firstOrCreate(
                    ['user_id' => $u->id],
                    [
                        'type' => 'vendeur',
                        'solde_sequestre' => 0,
                        'solde_disponible' => 0,
                        'solde_retrait_en_cours' => 0,
                        'fonds_sequestre' => 0,
                        'commissions' => 0,
                        'retraits_a_verser' => 0,
                    ]
                );
            }
        });
    }
}
