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
        Schema::create('foods', function (Blueprint $table) {
            $table->id();

            $table->string('name')->index();
            $table->string('slug')->unique();

            $table->foreignId('category_id')->nullable()
                ->constrained()
                ->cascadeOnDelete()
                ->index();

            $table->decimal('price', 10, 2);
            $table->decimal('original_price', 10, 2)->nullable();
            $table->decimal('percentage_discount', 10, 2)->nullable();
            $table->unsignedInteger('stock_quantity')->default(0);

            $table->boolean('is_available')->default(true)->index();

            // use decimal instead of float for better DB precision
            $table->decimal('popularity_score', 8, 2)->default(0)->index();
            $table->decimal('weekly_popularity', 8, 2)->default(0)->index();

            $table->text('description')->nullable();

            // FULLTEXT on name + description (critical)
            $table->fullText(['name', 'description']);

            $table->string('image_path')->nullable();

            $table->timestamps();

            // composite index for frequent filtering
            $table->index(['is_available', 'category_id']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
