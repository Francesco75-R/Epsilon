<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute la colonne `langue` (défaut 'fr') à la table `users`.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'langue')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('langue', 5)->default('fr')->after('profil');
            });
        }
    }

    /**
     * Supprime la colonne `langue` de la table `users`.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'langue')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('langue');
            });
        }
    }
};
