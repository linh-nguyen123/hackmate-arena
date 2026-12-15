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
            $table->string('scenario_code', 40)->default('OP-FIREWALL')->after('code')->index();
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->string('scenario_code', 40)->nullable()->after('team_name')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropIndex(['scenario_code']);
            $table->dropColumn('scenario_code');
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->dropIndex(['scenario_code']);
            $table->dropColumn('scenario_code');
        });
    }
};
