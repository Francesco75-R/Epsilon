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
        if (!Schema::hasColumn('annonces', 'vues')) {
            Schema::table('annonces', function (Blueprint $table) {
                $table->integer('vues')->default(0)->after('stock');
            });
        }

        Schema::create('annonce_vues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annonce_id')->constrained('annonces')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['annonce_id', 'ip_address', 'created_at'], 'idx_annonce_vues_dedup');
            $table->index(['annonce_id', 'created_at'], 'idx_annonce_vues_period');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('receiver_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('annonce_id')->nullable()->constrained('annonces')->nullOnDelete();
            $table->text('contenu');
            $table->boolean('lu')->default(false);
            $table->timestamps();

            $table->index(['receiver_id', 'lu'], 'idx_messages_receiver_unread');
            $table->index(['sender_id', 'receiver_id', 'created_at'], 'idx_messages_thread');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('annonce_vues');

        if (Schema::hasColumn('annonces', 'vues')) {
            Schema::table('annonces', function (Blueprint $table) {
                $table->dropColumn('vues');
            });
        }
    }
};
