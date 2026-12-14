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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->text('description');
            $table->string('difficulty', 20)->default('medium')->index();
            $table->unsignedTinyInteger('required_players')->default(2);
            $table->json('branches');
            $table->unsignedInteger('time_limit_seconds')->default(600);
            $table->unsignedSmallInteger('wrong_penalty_seconds')->default(30);
            $table->string('boss_name', 120);
            $table->unsignedInteger('boss_max_hp')->default(500);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
