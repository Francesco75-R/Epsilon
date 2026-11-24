<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sous_commandes') && !Schema::hasColumn('sous_commandes', 'vendeur_notifie_at')) {
            Schema::table('sous_commandes', function (Blueprint $table) {
                $table->timestamp('vendeur_notifie_at')->nullable()->after('livree_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sous_commandes') && Schema::hasColumn('sous_commandes', 'vendeur_notifie_at')) {
            Schema::table('sous_commandes', function (Blueprint $table) {
                $table->dropColumn('vendeur_notifie_at');
            });
        }
    }
};
