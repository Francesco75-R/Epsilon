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
        if (Schema::hasColumn('users', 'carte')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('carte');
            });
        }

        if (!Schema::hasColumn('users', 'profil')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('profil', 15)->default('client')->after('photo');
            });
        }

        Schema::dropIfExists('verifications');

        Schema::create('verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('photo', 255);
            $table->string('carte', 255);
            $table->string('status', 20)->default('En cours');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('verified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verifications');
    }
};
