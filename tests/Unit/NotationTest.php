<?php

namespace Tests\Unit;

use App\Support\Notation;
use PHPUnit\Framework\TestCase;

class NotationTest extends TestCase
{
    public function test_score_pondere_valeurs_attendues(): void
    {
        $moyenneGlobale = 4.2;
        $poidsPrior = 5;

        $this->assertSame(4.3333, Notation::scorePondere(1, 5, $moyenneGlobale, $poidsPrior));
        $this->assertSame(4.7333, Notation::scorePondere(40, 192, $moyenneGlobale, $poidsPrior));
        $this->assertSame(4.2, Notation::scorePondere(0, 0, $moyenneGlobale, $poidsPrior));
    }

    public function test_un_avis_a_cinq_reste_inferieur_a_quarante_avis_a_quatre_virgule_huit(): void
    {
        $moyenneGlobale = 4.2;
        $poidsPrior = 5;

        $unAvisCinq = Notation::scorePondere(1, 5, $moyenneGlobale, $poidsPrior);
        $quaranteAvisQuatreHuit = Notation::scorePondere(40, 192, $moyenneGlobale, $poidsPrior);

        $this->assertLessThan($quaranteAvisQuatreHuit, $unAvisCinq);
    }

    public function test_score_pondere_protege_denominateur_nul_ou_negatif(): void
    {
        $this->assertSame(4.2, Notation::scorePondere(0, 0, 4.2, 0));
    }

    public function test_moyenne_arithmetique(): void
    {
        $this->assertNull(Notation::moyenne(0, 0));
        $this->assertSame(4.33, Notation::moyenne(3, 13));
    }
}
