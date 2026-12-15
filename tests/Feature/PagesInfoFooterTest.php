<?php

namespace Tests\Feature;

use App\Support\Categories;
use ReflectionProperty;
use Tests\TestCase;

class PagesInfoFooterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $prop = new ReflectionProperty(Categories::class, 'comptes');
        $prop->setAccessible(true);
        $prop->setValue(null, [
            0 => array_fill_keys(Categories::slugs(), 0) + ['_autres' => 0, '_total' => 0],
        ]);
    }

    protected function tearDown(): void
    {
        $prop = new ReflectionProperty(Categories::class, 'comptes');
        $prop->setAccessible(true);
        $prop->setValue(null, []);

        parent::tearDown();
    }
    public function test_page_a_propos_repond_200_avec_les_quatre_ancres_et_le_fondateur(): void
    {
        app()->setLocale('fr');

        $response = $this->get('/a-propos');

        $response->assertStatus(200);
        $response->assertSee('id="qui-sommes-nous"', false);
        $response->assertSee('id="carrieres-recrutement"', false);
        $response->assertSee('id="espace-presse"', false);
        $response->assertSee('id="engagements-rse"', false);
        $response->assertSee('Gil Francesco AMENOUGLO');
        $response->assertSee("Licence en Développement d'Applications");
    }

    public function test_page_securite_conseils_repond_200_avec_les_quatre_ancres(): void
    {
        app()->setLocale('fr');

        $response = $this->get('/securite-conseils');

        $response->assertStatus(200);
        $response->assertSee('id="conseils-achat"', false);
        $response->assertSee('id="eviter-arnaques"', false);
        $response->assertSee('id="garantie-paiement"', false);
        $response->assertSee('id="centre-aide-faq"', false);
    }

    public function test_footer_contient_tous_les_liens_ancres_categories_idees_et_whatsapp(): void
    {
        app()->setLocale('fr');

        $html = view('layouts.footer')->render();

        $this->assertStringContainsString(route('pages.a-propos'), $html);
        $this->assertStringContainsString(route('pages.a-propos') . '#qui-sommes-nous', $html);
        $this->assertStringContainsString(route('pages.a-propos') . '#carrieres-recrutement', $html);
        $this->assertStringContainsString(route('pages.a-propos') . '#espace-presse', $html);
        $this->assertStringContainsString(route('pages.a-propos') . '#engagements-rse', $html);

        $this->assertStringContainsString(route('pages.securite-conseils'), $html);
        $this->assertStringContainsString(route('pages.securite-conseils') . '#conseils-achat', $html);
        $this->assertStringContainsString(route('pages.securite-conseils') . '#eviter-arnaques', $html);
        $this->assertStringContainsString(route('pages.securite-conseils') . '#garantie-paiement', $html);
        $this->assertStringContainsString(route('pages.securite-conseils') . '#centre-aide-faq', $html);

        foreach (['vehicules', 'immobilier', 'electronique', 'mode-beaute', 'services'] as $slug) {
            $this->assertStringContainsString(route('home', ['categorie' => $slug]) . '#listing-feed', $html);
        }

        $this->assertStringContainsString('Nous fournir des idées de développement', $html);
        $this->assertStringContainsString('https://wa.me/22870756785', $html);
        $this->assertStringNotContainsString('Signaler un abus', $html);
    }
}
