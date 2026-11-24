<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payouts')) {
            Schema::table('payouts', function (Blueprint $table) {
                if (!Schema::hasColumn('payouts', 'auto')) {
                    $table->boolean('auto')->default(false)->after('statut');
                }
                if (!Schema::hasColumn('payouts', 'sous_commande_id')) {
                    $table->foreignId('sous_commande_id')
                        ->nullable()
                        ->after('auto')
                        ->unique('payouts_sous_commande_id_unique')
                        ->constrained('sous_commandes')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('payouts', 'notification_payee_at')) {
                    $table->timestamp('notification_payee_at')->nullable()->after('motif_rejet');
                }
            });
        }

        if (Schema::hasTable('sous_commandes')) {
            Schema::table('sous_commandes', function (Blueprint $table) {
                if (!Schema::hasColumn('sous_commandes', 'virement_en_cours_notifie_at')) {
                    $table->timestamp('virement_en_cours_notifie_at')->nullable()->after('vendeur_notifie_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payouts')) {
            Schema::table('payouts', function (Blueprint $table) {
                if (Schema::hasColumn('payouts', 'sous_commande_id')) {
                    $table->dropForeign(['sous_commande_id']);
                    $table->dropUnique('payouts_sous_commande_id_unique');
                    $table->dropColumn('sous_commande_id');
                }
                if (Schema::hasColumn('payouts', 'auto')) {
                    $table->dropColumn('auto');
                }
                if (Schema::hasColumn('payouts', 'notification_payee_at')) {
                    $table->dropColumn('notification_payee_at');
                }
            });
        }

        if (Schema::hasTable('sous_commandes')) {
            Schema::table('sous_commandes', function (Blueprint $table) {
                if (Schema::hasColumn('sous_commandes', 'virement_en_cours_notifie_at')) {
                    $table->dropColumn('virement_en_cours_notifie_at');
                }
            });
        }
    }
};
