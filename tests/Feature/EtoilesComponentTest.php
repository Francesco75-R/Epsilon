<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class EtoilesComponentTest extends TestCase
{
    public function test_rendu_francais_note_et_demi_etoile(): void
    {
        app()->setLocale('fr');

        $html = Blade::render('<x-avis.etoiles :moyenne="3.5" :nombre="53" />');

        $this->assertStringContainsString('3,5', $html);
        $this->assertStringContainsString('(53)', $html);
        $this->assertStringContainsString('--pct: 70%', $html);

        $trouve = preg_match('/aria-label="([^"]*)"/', $html, $matches);
        $this->assertSame(1, $trouve);
        $this->assertStringContainsString('53', $matches[1]);
    }

    public function test_rendu_anglais_separateur_point(): void
    {
        app()->setLocale('en');

        $html = Blade::render('<x-avis.etoiles :moyenne="3.5" :nombre="53" />');

        $this->assertStringContainsString('3.5', $html);
        $this->assertStringContainsString('(53)', $html);
    }

    public function test_sans_avis_affiche_libelle(): void
    {
        app()->setLocale('fr');

        $html = Blade::render('<x-avis.etoiles :moyenne="null" :nombre="0" />');

        $this->assertStringContainsString(e(__("Pas encore d'avis")), $html);
    }

    public function test_arrondi_notes_extremes_et_demi_etoile(): void
    {
        app()->setLocale('fr');

        $cinq = Blade::render('<x-avis.etoiles :moyenne="4.96" :nombre="12" />');
        $this->assertStringContainsString('5,0', $cinq);
        $this->assertStringContainsString('--pct: 100%', $cinq);

        $trois = Blade::render('<x-avis.etoiles :moyenne="3.2" :nombre="4" />');
        $this->assertStringContainsString('3,2', $trois);
        $this->assertStringContainsString('--pct: 60%', $trois);
    }

    public function test_vide_false_n_affiche_rien_quand_aucun_avis(): void
    {
        app()->setLocale('fr');

        $html = Blade::render('<x-avis.etoiles :moyenne="null" :nombre="0" :vide="false" />');
        $sansStyle = trim((string) preg_replace('#<style.*?</style>#s', '', $html));

        $this->assertSame('', $sansStyle);
    }
}
