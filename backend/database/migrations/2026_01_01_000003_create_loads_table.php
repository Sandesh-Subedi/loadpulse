<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broker_id')->constrained('companies');
            $table->foreignId('carrier_id')->nullable()->constrained('companies');
            $table->string('reference', 64)->unique();
            $table->string('status', 16)->default('booked'); // booked|in_transit|delivered|cancelled
            $table->string('origin_city', 96);
            $table->string('destination_city', 96);
            // Circular geofences for pickup/delivery stops.
            $table->decimal('pickup_lat', 10, 7);
            $table->decimal('pickup_lng', 10, 7);
            $table->unsignedInteger('pickup_radius_m')->default(2000);
            $table->decimal('delivery_lat', 10, 7);
            $table->decimal('delivery_lng', 10, 7);
            $table->unsignedInteger('delivery_radius_m')->default(2000);
            $table->timestamps();

            $table->index(['broker_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loads');
    }
};
