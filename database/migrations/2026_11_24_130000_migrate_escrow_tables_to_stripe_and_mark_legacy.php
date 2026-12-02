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
        // 1. Adapter `commandes` : ajouter colonnes Stripe + legacy, mapper statuts historiques, puis neutraliser
        if (Schema::hasTable('commandes')) {
            Schema::table('commandes', function (Blueprint $table) {
                if (!Schema::hasColumn('commandes', 'statut')) {
                    $table->string('statut', 30)->default('en_attente_paiement')->after('montant_total')->index();
                }
                if (!Schema::hasColumn('commandes', 'stripe_session_id')) {
                    $table->string('stripe_session_id', 140)->nullable()->unique()->after('statut');
                }
                if (!Schema::hasColumn('commandes', 'stripe_payment_intent')) {
                    $table->string('stripe_payment_intent', 140)->nullable()->index()->after('stripe_session_id');
                }
                if (!Schema::hasColumn('commandes', 'stripe_card_brand')) {
                    $table->string('stripe_card_brand', 30)->nullable()->after('stripe_payment_intent');
                }
                if (!Schema::hasColumn('commandes', 'stripe_card_last4')) {
                    $table->string('stripe_card_last4', 4)->nullable()->after('stripe_card_brand');
                }
                if (!Schema::hasColumn('commandes', 'payee_at')) {
                    $table->timestamp('payee_at')->nullable()->after('montant_total');
                }
                if (!Schema::hasColumn('commandes', 'legacy')) {
                    $table->boolean('legacy')->default(false)->after('payee_at')->index();
                }
            });

            if (Schema::hasColumn('commandes', 'statut_paiement')) {
                DB::table('commandes')->update([
                    'statut' => DB::raw("CASE WHEN statut_paiement = 'payee' THEN 'payee' WHEN statut_paiement = 'echouee' THEN 'annulee' ELSE 'en_attente_paiement' END"),
                    'payee_at' => Schema::hasColumn('commandes', 'paid_at') ? DB::raw('paid_at') : null,
                ]);
            }

            // Marquer toutes les commandes existantes comme legacy = true et statut = annulee
            DB::table('commandes')->update([
                'legacy' => true,
                'statut' => 'annulee',
            ]);

            $oldCommandeCols = ['fedapay_transaction_id', 'transaction_id', 'payment_method', 'statut_paiement', 'paid_at'];
            $toDropCmd = array_values(array_filter($oldCommandeCols, fn ($c) => Schema::hasColumn('commandes', $c)));
            if (!empty($toDropCmd)) {
                $this->dropExistingForeignKeysForColumns('commandes', $toDropCmd);
                $this->dropExistingIndexesForColumns('commandes', $toDropCmd);

                Schema::table('commandes', function (Blueprint $table) use ($toDropCmd) {
                    $table->dropColumn($toDropCmd);
                });
            }

            Schema::table('commandes', function (Blueprint $table) {
                if (DB::getDriverName() !== 'mysql') {
                    $table->index(['client_id', 'statut'], 'commandes_client_id_statut_index');
                } else {
                    $dbName = DB::getDatabaseName();
                    $existsIdx = DB::select(
                        'SELECT 1 FROM information_schema.statistics WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
                        [$dbName, 'commandes', 'commandes_client_id_statut_index']
                    );
                    if (empty($existsIdx)) {
                        $table->index(['client_id', 'statut'], 'commandes_client_id_statut_index');
                    }
                }
            });
        }

        // 2. Adapter `sous_commandes`
        if (Schema::hasTable('sous_commandes')) {
            $this->dropExistingIndexesForColumns('sous_commandes', ['delivery_code']);

            Schema::table('sous_commandes', function (Blueprint $table) {
                if (!Schema::hasColumn('sous_commandes', 'montant')) {
                    $table->bigInteger('montant')->default(0)->after('vendeur_id');
                }
                if (!Schema::hasColumn('sous_commandes', 'commission_epsilon')) {
                    $table->bigInteger('commission_epsilon')->default(0)->after('montant');
                }
                if (!Schema::hasColumn('sous_commandes', 'en_livraison_at')) {
                    $table->timestamp('en_livraison_at')->nullable()->after('statut');
                }
                if (!Schema::hasColumn('sous_commandes', 'livree_at')) {
                    $table->timestamp('livree_at')->nullable()->after('en_livraison_at');
                }
                if (!Schema::hasColumn('sous_commandes', 'legacy')) {
                    $table->boolean('legacy')->default(false)->after('livree_at')->index();
                }
            });

            DB::statement('UPDATE sous_commandes SET montant = ROUND(montant_vendeur), commission_epsilon = 0');
            if (Schema::hasColumn('sous_commandes', 'delivered_at')) {
                DB::table('sous_commandes')->update(['livree_at' => DB::raw('delivered_at')]);
            }

            if (Schema::hasColumn('sous_commandes', 'code_attempts') && !Schema::hasColumn('sous_commandes', 'tentatives_code')) {
                Schema::table('sous_commandes', function (Blueprint $table) {
                    $table->renameColumn('code_attempts', 'tentatives_code');
                });
            } elseif (!Schema::hasColumn('sous_commandes', 'tentatives_code')) {
                Schema::table('sous_commandes', function (Blueprint $table) {
                    $table->integer('tentatives_code')->default(0)->after('delivery_token');
                });
            }

            Schema::table('sous_commandes', function (Blueprint $table) {
                $table->text('delivery_code')->nullable()->change();
                $table->string('delivery_token', 80)->nullable()->change();
                $table->bigInteger('montant_vendeur')->default(0)->change();
                if (Schema::hasColumn('sous_commandes', 'delivered_at')) {
                    $table->dropColumn('delivered_at');
                }
            });

            DB::table('sous_commandes')->update([
                'legacy' => true,
                'statut' => 'annulee',
                'delivery_code' => null,
                'delivery_token' => null,
            ]);
        }

        // 3. Adapter `remboursements`
        if (Schema::hasTable('remboursements')) {
            if (Schema::hasColumn('remboursements', 'client_id') && !Schema::hasColumn('remboursements', 'user_id')) {
                $this->dropExistingForeignKeysForColumns('remboursements', ['client_id']);
                $this->dropExistingIndexesForColumns('remboursements', ['client_id']);

                Schema::table('remboursements', function (Blueprint $table) {
                    $table->renameColumn('client_id', 'user_id');
                });

                Schema::table('remboursements', function (Blueprint $table) {
                    $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                    $table->index(['user_id', 'statut'], 'remboursements_user_id_statut_index');
                });
            }

            Schema::table('remboursements', function (Blueprint $table) {
                if (!Schema::hasColumn('remboursements', 'stripe_refund_id')) {
                    $table->string('stripe_refund_id', 140)->nullable()->after('montant')->index();
                }
                if (!Schema::hasColumn('remboursements', 'motif')) {
                    $table->text('motif')->nullable()->after('stripe_refund_id');
                }
                if (!Schema::hasColumn('remboursements', 'legacy')) {
                    $table->boolean('legacy')->default(false)->after('statut')->index();
                }
                $table->bigInteger('montant')->default(0)->change();
            });

            DB::table('remboursements')->update([
                'legacy' => true,
                'statut' => 'annulee',
            ]);

            $oldRembCols = ['operateur', 'numero_reception', 'fedapay_payout_id', 'payout_reference'];
            $toDropRemb = array_values(array_filter($oldRembCols, fn ($c) => Schema::hasColumn('remboursements', $c)));
            if (!empty($toDropRemb)) {
                $this->dropExistingForeignKeysForColumns('remboursements', $toDropRemb);
                $this->dropExistingIndexesForColumns('remboursements', $toDropRemb);
                Schema::table('remboursements', function (Blueprint $table) use ($toDropRemb) {
                    $table->dropColumn($toDropRemb);
                });
            }
        }
    }

    public function down(): void
    {
        // Migration non destructive vers le nouveau schéma Stripe
    }
};
