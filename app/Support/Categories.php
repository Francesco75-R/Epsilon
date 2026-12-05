<?php

namespace App\Support;

use App\Models\Annonce;
use Illuminate\Support\Str;

class Categories
{
    private static array $comptes = [];

    public static function liste(): array
    {
        return config('categories.liste');
    }

    public static function slugs(): array
    {
        return array_keys(self::liste());
    }

    private static function normaliser(?string $valeur): string
    {
        return Str::ascii(mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $valeur))));
    }

    public static function slugPour(?string $valeur): ?string
    {
        $v = self::normaliser($valeur);
        if ($v === '') {
            return null;
        }
        foreach (self::liste() as $slug => $c) {
            if ($v === self::normaliser($slug)) {
                return $slug;
            }
            foreach ($c['alias'] as $alias) {
                if ($v === self::normaliser($alias)) {
                    return $slug;
                }
            }
        }
        return null;
    }

    public static function libelle(?string $valeur): string
    {
        $slug = self::slugPour($valeur);
        return $slug ? __(self::liste()[$slug]['label']) : (string) $valeur;
    }

    public static function valeurStockee(string $slug): string
    {
        return self::liste()[$slug]['label'];
    }

    public static function valeursBrutes(string $slug): array
    {
        $c = self::liste()[$slug];
        return array_values(array_unique(array_merge([$c['label']], $c['alias'])));
    }

    public static function filtrer($requete, ?string $valeur)
    {
        if ($valeur === null || trim($valeur) === '') {
            return $requete;
        }
        $slug = self::slugPour($valeur);
        return $requete->whereIn('categorie', $slug ? self::valeursBrutes($slug) : [$valeur]);
    }

    public static function comptes(?int $vendeurId = null): array
    {
        $cle = $vendeurId ?? 0;
        if (isset(self::$comptes[$cle])) {
            return self::$comptes[$cle];
        }
        $requete = Annonce::query();
        if ($vendeurId !== null) {
            $requete->where('user_id', $vendeurId);
        }
        $brut = $requete
            ->selectRaw('categorie as valeur, COUNT(*) as n')
            ->groupBy('categorie')
            ->pluck('n', 'valeur');

        $c = array_fill_keys(self::slugs(), 0);
        $c['_autres'] = 0;
        $c['_total'] = 0;
        foreach ($brut as $valeur => $n) {
            $slug = self::slugPour((string) $valeur);
            $c[$slug ?? '_autres'] += (int) $n;
            $c['_total'] += (int) $n;
        }
        return self::$comptes[$cle] = $c;
    }
}
