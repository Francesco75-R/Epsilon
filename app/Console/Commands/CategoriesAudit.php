<?php

namespace App\Console\Commands;

use App\Models\Annonce;
use App\Support\Categories;
use Illuminate\Console\Command;

class CategoriesAudit extends Command
{
    protected $signature = 'categories:audit';
    protected $description = 'Liste (lecture seule) les valeurs de catégorie des annonces et leur rattachement';

    public function handle(): int
    {
        $lignes = Annonce::query()->selectRaw('categorie as valeur, COUNT(*) as n')->groupBy('categorie')->orderByDesc('n')->get();
        $rows = [];
        foreach ($lignes as $l) {
            $slug = Categories::slugPour((string) $l->valeur);
            $rows[] = [$l->valeur === null ? '(vide)' : $l->valeur, $l->n, $slug ?? 'NON RECONNU'];
        }
        $this->table(['Valeur en base', 'Annonces', 'Catégorie officielle'], $rows);
        return self::SUCCESS;
    }
}
