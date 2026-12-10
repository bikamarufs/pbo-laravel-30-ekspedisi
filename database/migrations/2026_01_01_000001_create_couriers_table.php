<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('courier_code', 30)->unique();
            $table->string('name', 100);
            $table->string('phone', 25)->nullable();
            $table->string('vehicle_type', 50);
            $table->string('license_plate', 25);
            $table->enum('status', ['available', 'on_delivery', 'off'])->default('available');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couriers');
    }
};
