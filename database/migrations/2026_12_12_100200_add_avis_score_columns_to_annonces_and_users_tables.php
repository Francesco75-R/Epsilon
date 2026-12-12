<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('annonces', function (Blueprint $table) {
            $table->unsignedInteger('avis_count')->default(0);
            $table->decimal('avis_moyenne', 3, 2)->nullable();
            $table->decimal('score_classement', 6, 4)->nullable();

            $table->index('score_classement');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('vendeur_avis_count')->default(0);
            $table->decimal('vendeur_avis_moyenne', 3, 2)->nullable();
            $table->decimal('vendeur_score', 6, 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('annonces', function (Blueprint $table) {
            $table->dropIndex(['score_classement']);
            $table->dropColumn(['avis_count', 'avis_moyenne', 'score_classement']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['vendeur_avis_count', 'vendeur_avis_moyenne', 'vendeur_score']);
        });
    }
};
