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
        Schema::create('food_similarities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_id')->index();
            $table->foreignId('similar_food_id')->index();
            $table->float('similar_score')->index();
            $table->unique(['food_id', 'similar_food_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_similarities');
    }
};
