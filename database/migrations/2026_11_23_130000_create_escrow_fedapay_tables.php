<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'solde_en_attente') || !Schema::hasColumn('users', 'solde_disponible')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'solde_en_attente')) {
                    $table->decimal('solde_en_attente', 15, 2)->default(0)->after('langue');
                }
                if (!Schema::hasColumn('users', 'solde_disponible')) {
                    $table->decimal('solde_disponible', 15, 2)->default(0)->after('solde_en_attente');
                }
            });
        }

        if (!Schema::hasTable('vendeur_payout_methods')) {
            Schema::create('vendeur_payout_methods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('type', 25); // flooz, tmoney, banque
                $table->string('numero_telephone', 35)->nullable();
                $table->string('nom_titulaire', 120);
                $table->string('rib_iban', 120)->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->index(['user_id', 'is_default']);
            });
        }

        if (!Schema::hasTable('commandes')) {
            Schema::create('commandes', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 60)->unique();
                $table->foreignId('client_id')->constrained('users')->onDelete('cascade');
                $table->decimal('montant_total', 15, 2);
                $table->string('fedapay_transaction_id', 80)->nullable()->unique();
                $table->string('statut_paiement', 25)->default('en_attente'); // en_attente, payee, echouee
                $table->boolean('email_envoye')->default(false);
                $table->string('cart_hash', 100)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['client_id', 'statut_paiement']);
                $table->index(['client_id', 'cart_hash']);
            });
        }

        if (!Schema::hasTable('sous_commandes')) {
            Schema::create('sous_commandes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('commande_id')->constrained('commandes')->onDelete('cascade');
                $table->foreignId('vendeur_id')->constrained('users')->onDelete('cascade');
                $table->decimal('montant_vendeur', 15, 2);
                $table->string('statut', 25)->default('payee'); // payee, en_livraison, livree, remboursee, litige
                $table->string('delivery_code', 10)->unique();
                $table->string('delivery_token', 80)->unique();
                $table->integer('code_attempts')->default(0);
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();

                $table->index(['vendeur_id', 'statut']);
                $table->index(['commande_id', 'statut']);
            });
        }

        if (!Schema::hasTable('commande_items')) {
            Schema::create('commande_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sous_commande_id')->constrained('sous_commandes')->onDelete('cascade');
                $table->foreignId('annonce_id')->nullable()->constrained('annonces')->nullOnDelete();
                $table->integer('quantite');
                $table->decimal('prix_unitaire', 15, 2);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('remboursements')) {
            Schema::create('remboursements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sous_commande_id')->constrained('sous_commandes')->onDelete('cascade');
                $table->foreignId('client_id')->constrained('users')->onDelete('cascade');
                $table->decimal('montant', 15, 2);
                $table->string('operateur', 25); // flooz, tmoney
                $table->string('numero_reception', 35);
                $table->string('statut', 25)->default('en_attente'); // en_attente, traite, refuse
                $table->string('fedapay_payout_id', 80)->nullable();
                $table->timestamps();

                $table->index(['client_id', 'statut']);
                $table->index('sous_commande_id');
            });
        }

        if (!Schema::hasTable('payouts')) {
            Schema::create('payouts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendeur_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('payout_method_id')->nullable()->constrained('vendeur_payout_methods')->nullOnDelete();
                $table->decimal('montant', 15, 2);
                $table->string('statut', 25)->default('en_attente'); // en_attente, envoye, echoue
                $table->string('fedapay_payout_id', 80)->nullable();
                $table->timestamps();

                $table->index(['vendeur_id', 'statut']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('remboursements');
        Schema::dropIfExists('commande_items');
        Schema::dropIfExists('sous_commandes');
        Schema::dropIfExists('commandes');
        Schema::dropIfExists('vendeur_payout_methods');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'solde_disponible')) {
                $table->dropColumn('solde_disponible');
            }
            if (Schema::hasColumn('users', 'solde_en_attente')) {
                $table->dropColumn('solde_en_attente');
            }
        });
    }
};
