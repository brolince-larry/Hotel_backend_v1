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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // Changed from UUID to String to match your Model's SAV- random generator
            $table->string('customer_name');
            $table->string('customer_phone')->index();

            // ── Delivery Logic ──
            $table->enum('order_type', ['dine_in', 'delivery'])->default('dine_in')->index();
            $table->string('table_number')->nullable()->index(); // Now nullable for delivery
            $table->text('delivery_address')->nullable();

            // ── Mapbox Integration (Spatial Data) ──
            // Using 10,8 and 11,8 for high precision GPS coordinates
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // ── Financials ──
            $table->decimal('delivery_fee', 8, 2)->default(0); // Transport Tax
            $table->decimal('total_price', 12, 2)->default(0); // Increased precision for high-volume orders

            // ── Logistics & Status ──
            $table->foreignId('handled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Added 'preparing' and 'ready' for better kitchen/rider workflow
            $table->enum('status', ['pending', 'processing', 'ready', 'out_for_delivery', 'completed', 'cancelled'])
                ->default('pending')
                ->index();

            $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending')->index();

            $table->string('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamps();

            // Compound Indexes for high-performance Admin/Kitchen queries
            $table->index(['status', 'created_at']);
            $table->index(['customer_phone', 'payment_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
