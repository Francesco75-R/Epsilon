<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function dropExistingIndexesForColumns(string $table, array $columns): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $indexRows = DB::select("PRAGMA index_list(\"{$table}\")");

            foreach ($indexRows as $indexRow) {
                $indexName = $indexRow->name;
                $columnRows = DB::select("PRAGMA index_info(\"{$indexName}\")");
                $indexColumns = array_map(fn ($row) => $row->name, $columnRows);

                if (array_intersect($columns, $indexColumns)) {
                    DB::statement("DROP INDEX \"{$indexName}\"");
                }
            }

            return;
        }

        if ($driver !== 'mysql') {
            return;
        }

        $dbName = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT DISTINCT INDEX_NAME FROM information_schema.statistics WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME IN (' . implode(',', array_fill(0, count($columns), '?')) . ') AND INDEX_NAME <> ?',
            array_merge([$dbName, $table], $columns, ['PRIMARY'])
        );

        foreach ($rows as $row) {
            $idx = $row->INDEX_NAME;
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$idx}`");
        }
    }

    private function dropExistingForeignKeysForColumns(string $table, array $columns): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $dbName = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT DISTINCT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME IN (' . implode(',', array_fill(0, count($columns), '?')) . ') AND REFERENCED_TABLE_NAME IS NOT NULL',
            array_merge([$dbName, $table], $columns)
        );

        foreach ($rows as $row) {
            $fk = $row->CONSTRAINT_NAME;
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk}`");
        }
    }

    public function up(): void
    {
        if (!Schema::hasTable('wallets')) {
            Schema::create('wallets', function (Blueprint $table) {
                $table->id();
                $table->string('type', 20)->index(); // vendeur, plateforme
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
                $table->bigInteger('solde_sequestre')->default(0);
                $table->bigInteger('solde_disponible')->default(0);
                $table->bigInteger('solde_retrait_en_cours')->default(0);
                $table->bigInteger('fonds_sequestre')->default(0);
                $table->bigInteger('commissions')->default(0);
                $table->bigInteger('retraits_a_verser')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vendeur_comptes_bancaires')) {
            Schema::create('vendeur_comptes_bancaires', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('titulaire', 120);
                $table->string('nom_banque', 120);
                $table->text('rib');
                $table->string('rib_last4', 8)->nullable();
                $table->string('pays', 60)->default('Togo');
                $table->timestamp('verifie_at')->nullable();
                $table->timestamps();

                $table->index('user_id');
            });
        }

        if (Schema::hasTable('payouts')) {
            $this->dropExistingForeignKeysForColumns('payouts', ['vendeur_id', 'payout_method_id', 'user_id']);
            $this->dropExistingIndexesForColumns('payouts', ['vendeur_id', 'payout_method_id', 'fedapay_payout_id', 'payout_reference']);

            if (Schema::hasColumn('payouts', 'vendeur_id') && !Schema::hasColumn('payouts', 'user_id')) {
                Schema::table('payouts', function (Blueprint $table) {
                    $table->renameColumn('vendeur_id', 'user_id');
                });
            }

            $oldPayoutCols = array_values(array_filter(['payout_method_id', 'fedapay_payout_id', 'payout_reference'], fn ($c) => Schema::hasColumn('payouts', $c)));
            if (!empty($oldPayoutCols) && DB::getDriverName() !== 'sqlite') {
                Schema::table('payouts', function (Blueprint $table) use ($oldPayoutCols) {
                    $table->dropColumn($oldPayoutCols);
                });
            }

            Schema::table('payouts', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->bigInteger('montant')->default(0)->change();
                $table->string('statut', 25)->default('demande')->change();

                if (!Schema::hasColumn('payouts', 'compte_bancaire_id')) {
                    $table->foreignId('compte_bancaire_id')->nullable()->after('montant')->constrained('vendeur_comptes_bancaires')->nullOnDelete();
                }
                if (!Schema::hasColumn('payouts', 'rib_snapshot')) {
                    $table->text('rib_snapshot')->after('compte_bancaire_id');
                }
                if (!Schema::hasColumn('payouts', 'reference_virement')) {
                    $table->string('reference_virement', 120)->nullable()->after('statut');
                }
                if (!Schema::hasColumn('payouts', 'traite_par')) {
                    $table->unsignedBigInteger('traite_par')->nullable()->after('reference_virement');
                }
                if (!Schema::hasColumn('payouts', 'traite_at')) {
                    $table->timestamp('traite_at')->nullable()->after('traite_par');
                }
                if (!Schema::hasColumn('payouts', 'motif_rejet')) {
                    $table->text('motif_rejet')->nullable()->after('traite_at');
                }

                $table->index(['user_id', 'statut'], 'payouts_user_id_statut_index');
            });
        }

        Schema::dropIfExists('vendeur_payout_methods');

        if (!Schema::hasTable('litiges')) {
            Schema::create('litiges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sous_commande_id')->constrained('sous_commandes')->onDelete('cascade');
                $table->foreignId('ouvert_par_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('ouvert_par', 25);
                $table->text('motif');
                $table->string('statut', 30)->default('ouvert')->index();
                $table->text('resolution')->nullable();
                $table->unsignedBigInteger('resolu_par_admin_id')->nullable();
                $table->timestamp('resolu_at')->nullable();
                $table->timestamps();

                $table->index(['sous_commande_id', 'statut']);
            });
        }

        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 60)->unique();
                $table->string('partie', 20)->index();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
                $table->string('type', 40)->index();
                $table->string('sens', 20);
                $table->string('compartiment', 30);
                $table->bigInteger('montant');
                $table->bigInteger('solde_apres')->nullable();
                $table->foreignId('commande_id')->nullable()->constrained('commandes')->nullOnDelete();
                $table->foreignId('sous_commande_id')->nullable()->constrained('sous_commandes')->nullOnDelete();
                $table->foreignId('remboursement_id')->nullable()->constrained('remboursements')->nullOnDelete();
                $table->foreignId('payout_id')->nullable()->constrained('payouts')->nullOnDelete();
                $table->string('stripe_ref', 140)->nullable()->index();
                $table->string('libelle', 255);
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['user_id', 'partie', 'created_at']);
                $table->index(['wallet_id', 'compartiment']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('litiges');
        Schema::dropIfExists('vendeur_comptes_bancaires');
        Schema::dropIfExists('wallets');
    }
};
