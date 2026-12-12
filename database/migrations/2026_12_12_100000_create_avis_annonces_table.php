<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avis_annonces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sous_commande_id')->constrained('sous_commandes')->onDelete('cascade');
            $table->foreignId('commande_item_id')->constrained('commande_items')->onDelete('cascade');
            $table->foreignId('annonce_id')->constrained('annonces')->onDelete('cascade');
            $table->foreignId('vendeur_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('acheteur_id')->constrained('users')->onDelete('cascade');
            $table->unsignedTinyInteger('note');
            $table->text('commentaire')->nullable();
            $table->string('statut', 20)->default('publie');
            $table->unsignedBigInteger('masque_par')->nullable();
            $table->timestamp('masque_at')->nullable();
            $table->timestamps();

            $table->index('sous_commande_id');
            $table->unique('commande_item_id');
            $table->index('annonce_id');
            $table->index('vendeur_id');
            $table->index('acheteur_id');
            $table->index('statut');
            $table->index(['annonce_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avis_annonces');
    }
};
