<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('commandes') && !Schema::hasColumn('commandes', 'transaction_id')) {
            Schema::table('commandes', function (Blueprint $table) {
                $table->string('transaction_id', 90)->nullable()->after('montant_total')->index();
                $table->string('payment_method', 30)->nullable()->after('transaction_id');
            });

            DB::table('commandes')
                ->whereNull('transaction_id')
                ->whereNotNull('fedapay_transaction_id')
                ->update(['transaction_id' => DB::raw('fedapay_transaction_id')]);
        }

        if (Schema::hasTable('payouts') && !Schema::hasColumn('payouts', 'payout_reference')) {
            Schema::table('payouts', function (Blueprint $table) {
                $table->string('payout_reference', 90)->nullable()->after('statut')->index();
            });

            DB::table('payouts')
                ->whereNull('payout_reference')
                ->whereNotNull('fedapay_payout_id')
                ->update(['payout_reference' => DB::raw('fedapay_payout_id')]);
        }

        if (Schema::hasTable('remboursements') && !Schema::hasColumn('remboursements', 'payout_reference')) {
            Schema::table('remboursements', function (Blueprint $table) {
                $table->string('payout_reference', 90)->nullable()->after('statut')->index();
            });

            DB::table('remboursements')
                ->whereNull('payout_reference')
                ->whereNotNull('fedapay_payout_id')
                ->update(['payout_reference' => DB::raw('fedapay_payout_id')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('commandes')) {
            Schema::table('commandes', function (Blueprint $table) {
                if (Schema::hasColumn('commandes', 'payment_method')) {
                    $table->dropColumn('payment_method');
                }
                if (Schema::hasColumn('commandes', 'transaction_id')) {
                    $table->dropColumn('transaction_id');
                }
            });
        }

        if (Schema::hasTable('payouts') && Schema::hasColumn('payouts', 'payout_reference')) {
            Schema::table('payouts', function (Blueprint $table) {
                $table->dropColumn('payout_reference');
            });
        }

        if (Schema::hasTable('remboursements') && Schema::hasColumn('remboursements', 'payout_reference')) {
            Schema::table('remboursements', function (Blueprint $table) {
                $table->dropColumn('payout_reference');
            });
        }
    }
};
