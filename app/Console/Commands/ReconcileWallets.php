<?php

namespace App\Console\Commands;

use App\Services\LedgerService;
use Illuminate\Console\Command;

class ReconcileWallets extends Command
{
    protected $signature = 'wallet:reconcile';

    protected $description = 'Vérifie la cohérence mathématique entre le portefeuille TogoTroc, les portefeuilles vendeurs, les payouts et le journal de transactions.';

    public function handle(): int
    {
        $report = LedgerService::reconcileReport();

        $this->info('=== Rapport de réconciliation TogoTroc Wallet ===');
        foreach ($report['summary'] as $key => $val) {
            $this->line(" - {$key}: {$val}");
        }

        if ($report['ok']) {
            $this->info('OK : Aucun écart détecté (0 différence).');

            return self::SUCCESS;
        }

        $this->error('ALERTE : Écarts détectés !');
        foreach ($report['discrepancies'] as $err) {
            $this->error('  * ' . $err);
        }

        return self::FAILURE;
    }
}
