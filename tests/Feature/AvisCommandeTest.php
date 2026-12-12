<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\AvisVendeur;
use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\SousCommande;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AvisCommandeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $app = require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';
        $app->make(Kernel::class)->bootstrap();

        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Base non SQLite');
        }

        parent::setUp();
    }

    public function test_creation_avis_vendeur_et_article_recalcule_les_scores_sans_modifier_annonce_updated_at(): void
    {
        $scenario = $this->scenario();
        $updatedAt = $scenario['annonce']->updated_at->toDateTimeString();

        $this->actingAs($scenario['acheteur'])
            ->post(route('avis.store', $scenario['sousCommande']), [
                'vendeur_note' => 5,
                'vendeur_commentaire' => 'Vendeur sérieux',
                'items' => [
                    $scenario['item']->id => [
                        'note' => 4,
                        'commentaire' => 'Article conforme',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('avis_vendeurs', [
            'sous_commande_id' => $scenario['sousCommande']->id,
            'vendeur_id' => $scenario['vendeur']->id,
            'acheteur_id' => $scenario['acheteur']->id,
            'note' => 5,
        ]);
        $this->assertDatabaseHas('avis_annonces', [
            'commande_item_id' => $scenario['item']->id,
            'annonce_id' => $scenario['annonce']->id,
            'note' => 4,
        ]);

        $annonce = $scenario['annonce']->refresh();
        $vendeur = $scenario['vendeur']->refresh();

        $this->assertSame($updatedAt, $annonce->updated_at->toDateTimeString());
        $this->assertSame(1, $annonce->avis_count);
        $this->assertSame(4.0, $annonce->avis_moyenne);
        $this->assertEqualsWithDelta(4.0, (float) $annonce->score_classement, 0.0001);
        $this->assertSame(1, $vendeur->vendeur_avis_count);
        $this->assertSame(5.0, $vendeur->vendeur_avis_moyenne);
        $this->assertEqualsWithDelta(4.1667, (float) $vendeur->vendeur_score, 0.0001);
    }

    public function test_refuse_un_avis_dun_autre_utilisateur(): void
    {
        $scenario = $this->scenario();
        $autreAcheteur = $this->user('Autre acheteur', 'client');

        $this->actingAs($autreAcheteur)
            ->post(route('avis.store', $scenario['sousCommande']), ['vendeur_note' => 5])
            ->assertSessionHasErrors(['avis']);
    }

    public function test_refuse_les_statuts_non_livres(): void
    {
        foreach (['litige', 'annulee', 'en_livraison'] as $statut) {
            $scenario = $this->scenario($statut);

            $this->actingAs($scenario['acheteur'])
                ->post(route('avis.store', $scenario['sousCommande']), ['vendeur_note' => 5])
                ->assertSessionHasErrors(['avis']);
        }
    }

    public function test_refuse_un_avis_duplique(): void
    {
        $scenario = $this->scenario();
        $payload = ['vendeur_note' => 5];

        $this->actingAs($scenario['acheteur'])
            ->post(route('avis.store', $scenario['sousCommande']), $payload)
            ->assertRedirect();

        $this->post(route('avis.store', $scenario['sousCommande']), $payload)
            ->assertSessionHasErrors(['avis']);
    }

    public function test_refuse_un_article_dune_autre_sous_commande(): void
    {
        $scenario = $this->scenario();
        $autreCommande = $this->scenario();

        $this->actingAs($scenario['acheteur'])
            ->post(route('avis.store', $scenario['sousCommande']), [
                'vendeur_note' => 5,
                'items' => [
                    $autreCommande['item']->id => ['note' => 4],
                ],
            ])
            ->assertSessionHasErrors(['items']);

        $this->assertDatabaseMissing('avis_vendeurs', [
            'sous_commande_id' => $scenario['sousCommande']->id,
        ]);
    }

    public function test_modification_autorisee_sous_sept_jours_et_refusee_apres(): void
    {
        $scenario = $this->scenario();
        $this->actingAs($scenario['acheteur'])
            ->post(route('avis.store', $scenario['sousCommande']), ['vendeur_note' => 2])
            ->assertRedirect();

        $avis = AvisVendeur::query()
            ->where('sous_commande_id', $scenario['sousCommande']->id)
            ->firstOrFail();
        $avis->forceFill(['created_at' => now()->subDays(6)])->save();

        $this->put(route('avis.update', $scenario['sousCommande']), ['vendeur_note' => 5])
            ->assertRedirect();
        $this->assertDatabaseHas('avis_vendeurs', [
            'id' => $avis->id,
            'note' => 5,
        ]);

        $avis->forceFill(['created_at' => now()->subDays(8)])->save();

        $this->put(route('avis.update', $scenario['sousCommande']), ['vendeur_note' => 3])
            ->assertSessionHasErrors(['avis']);
        $this->assertDatabaseHas('avis_vendeurs', [
            'id' => $avis->id,
            'note' => 5,
        ]);
    }

    private function scenario(string $statut = 'livree'): array
    {
        $acheteur = $this->user('Acheteur', 'client');
        $vendeur = $this->user('Vendeur', 'vendeur');
        $commande = Commande::query()->create([
            'reference' => 'EPS-' . strtoupper(bin2hex(random_bytes(5))),
            'client_id' => $acheteur->id,
            'montant_total' => 1000,
            'statut' => 'payee',
            'payee_at' => now(),
            'legacy' => false,
        ]);
        $sousCommande = SousCommande::query()->create([
            'commande_id' => $commande->id,
            'vendeur_id' => $vendeur->id,
            'montant' => 1000,
            'commission_epsilon' => 0,
            'montant_vendeur' => 1000,
            'statut' => $statut,
            'livree_at' => now()->subDays(3),
            'legacy' => false,
        ]);
        $annonce = Annonce::query()->create([
            'user_id' => $vendeur->id,
            'titre' => 'Article de test',
            'categorie' => 'Test',
            'etat' => 'neuf',
            'lieu' => 'Lomé',
            'photos' => [],
            'prix' => 1000,
            'description' => 'Annonce créée pour le test.',
        ]);
        $item = CommandeItem::query()->create([
            'sous_commande_id' => $sousCommande->id,
            'annonce_id' => $annonce->id,
            'quantite' => 1,
            'prix_unitaire' => 1000,
        ]);

        return compact('acheteur', 'vendeur', 'commande', 'sousCommande', 'annonce', 'item');
    }

    private function user(string $name, string $profil): User
    {
        return User::query()->create([
            'nom' => $name,
            'prenom' => 'Test',
            'email' => strtolower(str_replace(' ', '.', $name)) . '.' . bin2hex(random_bytes(4)) . '@example.test',
            'profil' => $profil,
            'password' => Hash::make('password'),
        ]);
    }
}
