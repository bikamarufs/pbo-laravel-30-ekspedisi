<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->string('category', 80);
            $table->decimal('weight_kg', 8, 2);
            $table->decimal('length_cm', 8, 2)->default(10);
            $table->decimal('width_cm', 8, 2)->default(10);
            $table->decimal('height_cm', 8, 2)->default(10);
            $table->boolean('is_fragile')->default(false);
            $table->decimal('declared_value', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
