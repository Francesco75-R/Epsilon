<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class TelephonesAudit extends Command
{
    protected $signature = 'telephones:audit';
    protected $description = 'Liste (lecture seule) les comptes dont le téléphone n’est pas au format international valide';

    public function handle(): int
    {
        $total = 0;
        $mauvais = 0;
        User::query()->select(['id', 'telephone'])->orderBy('id')->chunkById(200, function ($lot) use (&$total, &$mauvais) {
            foreach ($lot as $u) {
                $total++;
                $t = (string) $u->telephone;
                if ($t === '' || preg_match('/^\+[1-9]\d{6,14}$/', $t)) {
                    continue;
                }
                $mauvais++;
                $this->line('compte #' . $u->id . ' : ' . (str_contains($t, '@') ? 'contient une adresse e-mail' : 'format non international'));
            }
        });
        $this->info("$mauvais compte(s) à corriger sur $total.");
        return self::SUCCESS;
    }
}
