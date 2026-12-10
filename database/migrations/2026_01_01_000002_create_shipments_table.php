<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 40)->unique();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('couriers')->nullOnDelete();
            $table->string('receiver_name', 120);
            $table->string('receiver_phone', 25);
            $table->text('receiver_address');
            $table->string('origin_city', 100);
            $table->string('destination_city', 100);
            $table->enum('service_type', ['reguler', 'express', 'kargo'])->default('reguler');
            $table->decimal('total_weight', 8, 2)->default(0);
            $table->decimal('volumetric_weight', 8, 2)->default(0);
            $table->decimal('chargeable_weight', 8, 2)->default(0);
            $table->decimal('distance_km', 8, 2)->default(100);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->unsignedInteger('estimated_days')->default(3);
            $table->enum('current_status', [
                'Pending',
                'Picked Up',
                'In Transit',
                'Out for Delivery',
                'Delivered',
                'Returned',
            ])->default('Pending');
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
