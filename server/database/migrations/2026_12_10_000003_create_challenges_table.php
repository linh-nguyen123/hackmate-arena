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
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('branch_code', 30)->index();
            $table->unsignedTinyInteger('order_index');
            $table->string('title', 160);
            $table->string('topic', 80);
            $table->text('prompt');
            $table->string('question_type', 20);
            $table->json('options')->nullable();
            $table->text('correct_answer');
            $table->text('hint')->nullable();
            $table->json('prerequisite_codes')->nullable();
            $table->json('intel_map')->nullable();
            $table->unsignedTinyInteger('boss_phase')->nullable()->index();
            $table->unsignedInteger('boss_damage')->default(0);
            $table->timestamps();

            $table->unique(['campaign_id', 'code']);
            $table->index(['campaign_id', 'order_index']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('challenges');
    }
};
