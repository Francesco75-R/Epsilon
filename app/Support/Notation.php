<?php

namespace App\Support;

class Notation
{
    public static function scorePondere(int $nombre, int $somme, float $moyenneGlobale, int $poidsPrior): float
    {
        $denominateur = $poidsPrior + $nombre;

        if ($denominateur <= 0) {
            return round($moyenneGlobale, 4);
        }

        return round(($poidsPrior * $moyenneGlobale + $somme) / $denominateur, 4);
    }

    public static function moyenne(int $nombre, int $somme): ?float
    {
        if ($nombre <= 0) {
            return null;
        }

        return round($somme / $nombre, 2);
    }
}
