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
        Schema::table('challenges', function (Blueprint $table) {
            $table->json('workspace_config')->nullable()->after('options');
        });

        Schema::table('room_challenge_states', function (Blueprint $table) {
            $table->timestamp('hint_unlocked_at')->nullable()->after('attempts');
            $table->foreignId('hint_unlocked_by_user_id')
                ->nullable()
                ->after('hint_unlocked_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->json('branch_locks')->nullable()->after('hint_unlocked_by_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('room_challenge_states', function (Blueprint $table) {
            $table->dropForeign(['hint_unlocked_by_user_id']);
            $table->dropColumn([
                'hint_unlocked_at',
                'hint_unlocked_by_user_id',
                'branch_locks',
            ]);
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->dropColumn('workspace_config');
        });
    }
};
