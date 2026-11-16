<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('signalements') && !Schema::hasColumn('signalements', 'reported_user_id')) {
            Schema::table('signalements', function (Blueprint $table) {
                $table->foreignId('reported_user_id')
                    ->nullable()
                    ->after('annonce_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('signalements') && Schema::hasColumn('signalements', 'reported_user_id')) {
            Schema::table('signalements', function (Blueprint $table) {
                $table->dropConstrainedForeignId('reported_user_id');
            });
        }
    }
};
