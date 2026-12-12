<?php

namespace App\Console\Commands;

use App\Models\Annonce;
use App\Models\User;
use App\Services\AvisService;
use Illuminate\Console\Command;

class AvisRecalculer extends Command
{
    protected $signature = 'avis:recalculer';

    protected $description = 'Recalcule les compteurs, moyennes et scores des annonces et vendeurs ayant des avis publiés.';

    public function handle(AvisService $avisService): int
    {
        $annoncesRecalculees = 0;
        $vendeursRecalcules = 0;

        Annonce::query()
            ->where(function ($query): void {
                $query->whereHas('avis', fn ($sub) => $sub->publies())
                    ->orWhere('avis_count', '>', 0);
            })
            ->select('id')
            ->chunkById(200, function ($annonces) use ($avisService, &$annoncesRecalculees): void {
                foreach ($annonces as $annonce) {
                    $avisService->recalculerAnnonce((int) $annonce->id);
                    $annoncesRecalculees++;
                }
            });

        User::query()
            ->where(function ($query): void {
                $query->whereHas('avisRecus', fn ($sub) => $sub->publies())
                    ->orWhere('vendeur_avis_count', '>', 0);
            })
            ->select('id')
            ->chunkById(200, function ($vendeurs) use ($avisService, &$vendeursRecalcules): void {
                foreach ($vendeurs as $vendeur) {
                    $avisService->recalculerVendeur((int) $vendeur->id);
                    $vendeursRecalcules++;
                }
            });

        $this->info("Recalcul terminé : {$annoncesRecalculees} annonce(s), {$vendeursRecalcules} vendeur(s).");

        return self::SUCCESS;
    }
}
