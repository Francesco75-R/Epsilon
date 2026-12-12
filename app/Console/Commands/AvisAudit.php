<?php

namespace App\Console\Commands;

use App\Models\Annonce;
use App\Models\AvisAnnonce;
use App\Models\AvisVendeur;
use App\Models\User;
use App\Services\AvisService;
use App\Support\Notation;
use Illuminate\Console\Command;

class AvisAudit extends Command
{
    protected $signature = 'avis:audit';

    protected $description = 'Audite (lecture seule) les avis, moyennes globales et la cohérence des scores stockés.';

    public function handle(AvisService $avisService): int
    {
        $totalAnnonces = AvisAnnonce::query()->count();
        $publiesAnnonces = AvisAnnonce::query()->publies()->count();
        $totalVendeurs = AvisVendeur::query()->count();
        $publiesVendeurs = AvisVendeur::query()->publies()->count();

        $moyenneGlobaleAnnonces = $avisService->moyenneGlobale(AvisAnnonce::class);
        $moyenneGlobaleVendeurs = $avisService->moyenneGlobale(AvisVendeur::class);
        $poidsPrior = (int) config('avis.poids_prior', 5);

        $annoncesNoteesStockees = Annonce::query()->where('avis_count', '>', 0)->count();
        $annoncesNoteesReelles = AvisAnnonce::query()->publies()->distinct('annonce_id')->count('annonce_id');

        $vendeursNotesStockes = User::query()->where('vendeur_avis_count', '>', 0)->count();
        $vendeursNotesReels = AvisVendeur::query()->publies()->distinct('vendeur_id')->count('vendeur_id');

        $this->info('=== Audit du système d\'avis (lecture seule) ===');
        $this->table(
            ['Table', 'Total', 'Publiés', 'Moyenne globale appliquée', 'Notés (stockés / réels)'],
            [
                ['avis_annonces', $totalAnnonces, $publiesAnnonces, number_format($moyenneGlobaleAnnonces, 4), "{$annoncesNoteesStockees} / {$annoncesNoteesReelles}"],
                ['avis_vendeurs', $totalVendeurs, $publiesVendeurs, number_format($moyenneGlobaleVendeurs, 4), "{$vendeursNotesStockes} / {$vendeursNotesReels}"],
            ]
        );

        $incoherences = [];

        Annonce::query()
            ->where(function ($query): void {
                $query->whereHas('avis', fn ($sub) => $sub->publies())
                    ->orWhere('avis_count', '>', 0)
                    ->orWhereNotNull('avis_moyenne')
                    ->orWhereNotNull('score_classement');
            })
            ->select(['id', 'avis_count', 'avis_moyenne', 'score_classement'])
            ->chunkById(200, function ($annonces) use ($moyenneGlobaleAnnonces, $poidsPrior, &$incoherences): void {
                $ids = $annonces->pluck('id')->all();
                $stats = AvisAnnonce::query()
                    ->publies()
                    ->whereIn('annonce_id', $ids)
                    ->groupBy('annonce_id')
                    ->selectRaw('annonce_id, COUNT(*) as total, COALESCE(SUM(note), 0) as somme')
                    ->get()
                    ->keyBy('annonce_id');

                foreach ($annonces as $annonce) {
                    $row = $stats->get($annonce->id);
                    $nombre = (int) ($row->total ?? 0);
                    $somme = (int) ($row->somme ?? 0);

                    $attenduMoyenne = Notation::moyenne($nombre, $somme);
                    $attenduScore = $nombre > 0
                        ? Notation::scorePondere($nombre, $somme, $moyenneGlobaleAnnonces, $poidsPrior)
                        : null;

                    $stockeMoyenne = $annonce->avis_moyenne !== null ? (float) $annonce->avis_moyenne : null;
                    $stockeScore = $annonce->score_classement !== null ? (float) $annonce->score_classement : null;

                    if (
                        (int) $annonce->avis_count !== $nombre
                        || $this->floatsDiffer($stockeMoyenne, $attenduMoyenne)
                        || $this->floatsDiffer($stockeScore, $attenduScore)
                    ) {
                        $incoherences[] = sprintf(
                            'Annonce #%d : stocké(count=%d, moy=%s, score=%s) != réel(count=%d, moy=%s, score=%s)',
                            $annonce->id,
                            (int) $annonce->avis_count,
                            $stockeMoyenne ?? 'null',
                            $stockeScore ?? 'null',
                            $nombre,
                            $attenduMoyenne ?? 'null',
                            $attenduScore ?? 'null'
                        );
                    }
                }
            });

        User::query()
            ->where(function ($query): void {
                $query->whereHas('avisRecus', fn ($sub) => $sub->publies())
                    ->orWhere('vendeur_avis_count', '>', 0)
                    ->orWhereNotNull('vendeur_avis_moyenne')
                    ->orWhereNotNull('vendeur_score');
            })
            ->select(['id', 'vendeur_avis_count', 'vendeur_avis_moyenne', 'vendeur_score'])
            ->chunkById(200, function ($vendeurs) use ($moyenneGlobaleVendeurs, $poidsPrior, &$incoherences): void {
                $ids = $vendeurs->pluck('id')->all();
                $stats = AvisVendeur::query()
                    ->publies()
                    ->whereIn('vendeur_id', $ids)
                    ->groupBy('vendeur_id')
                    ->selectRaw('vendeur_id, COUNT(*) as total, COALESCE(SUM(note), 0) as somme')
                    ->get()
                    ->keyBy('vendeur_id');

                foreach ($vendeurs as $vendeur) {
                    $row = $stats->get($vendeur->id);
                    $nombre = (int) ($row->total ?? 0);
                    $somme = (int) ($row->somme ?? 0);

                    $attenduMoyenne = Notation::moyenne($nombre, $somme);
                    $attenduScore = $nombre > 0
                        ? Notation::scorePondere($nombre, $somme, $moyenneGlobaleVendeurs, $poidsPrior)
                        : null;

                    $stockeMoyenne = $vendeur->vendeur_avis_moyenne !== null ? (float) $vendeur->vendeur_avis_moyenne : null;
                    $stockeScore = $vendeur->vendeur_score !== null ? (float) $vendeur->vendeur_score : null;

                    if (
                        (int) $vendeur->vendeur_avis_count !== $nombre
                        || $this->floatsDiffer($stockeMoyenne, $attenduMoyenne)
                        || $this->floatsDiffer($stockeScore, $attenduScore)
                    ) {
                        $incoherences[] = sprintf(
                            'Vendeur #%d : stocké(count=%d, moy=%s, score=%s) != réel(count=%d, moy=%s, score=%s)',
                            $vendeur->id,
                            (int) $vendeur->vendeur_avis_count,
                            $stockeMoyenne ?? 'null',
                            $stockeScore ?? 'null',
                            $nombre,
                            $attenduMoyenne ?? 'null',
                            $attenduScore ?? 'null'
                        );
                    }
                }
            });

        if (count($incoherences) === 0) {
            $this->info('OK : Aucune incohérence détectée.');

            return self::SUCCESS;
        }

        $this->error(count($incoherences) . ' incohérence(s) détectée(s) :');
        foreach ($incoherences as $ligne) {
            $this->warn(' - ' . $ligne);
        }

        return self::FAILURE;
    }

    private function floatsDiffer(?float $a, ?float $b): bool
    {
        if ($a === null && $b === null) {
            return false;
        }

        if ($a === null || $b === null) {
            return true;
        }

        return abs($a - $b) > 0.0001;
    }
}
