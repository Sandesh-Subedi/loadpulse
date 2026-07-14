<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracking_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_id')->unique()->constrained('loads');
            $table->foreignId('truck_id')->constrained('trucks');
            $table->foreignId('driver_id')->nullable()->constrained('drivers');
            $table->string('status', 16)->default('active'); // pending|active|dark|completed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            // Denormalized current position: dashboards and the dark-sweep
            // never have to touch the big location_events table.
            $table->timestamp('last_ping_at', 3)->nullable();
            $table->decimal('last_lat', 10, 7)->nullable();
            $table->decimal('last_lng', 10, 7)->nullable();
            $table->decimal('last_speed_mph', 5, 1)->nullable();
            $table->unsignedSmallInteger('last_heading')->nullable();
            $table->decimal('distance_traveled_m', 12, 1)->default(0);

            // Geofence hysteresis state per stop: {"pickup":{"inside":false,"streak":0}, ...}
            $table->json('geofence_states')->nullable();

            $table->timestamps();

            $table->index(['truck_id', 'status']);
            $table->index(['status', 'last_ping_at']); // the dark-sweep query
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_sessions');
    }
};
