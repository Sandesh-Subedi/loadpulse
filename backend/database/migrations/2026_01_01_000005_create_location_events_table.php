<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only history. At production scale this table is partitioned
        // by day on recorded_at (RANGE partitioning) and old partitions are
        // dropped/archived to S3 - see docs/ARCHITECTURE.md.
        Schema::create('location_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracking_session_id')->constrained('tracking_sessions');
            $table->foreignId('truck_id')->constrained('trucks');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('speed_mph', 5, 1)->nullable();
            $table->unsignedSmallInteger('heading')->nullable();
            $table->decimal('accuracy_m', 6, 1)->nullable();
            $table->string('source', 32)->default('mobile');
            $table->char('dedup_hash', 40);
            $table->timestamp('recorded_at', 3); // device time - orders events
            $table->timestamp('received_at', 3); // server time - measures lag

            // Dedup backstop + the dominant read ("history for this session").
            $table->unique(['tracking_session_id', 'dedup_hash'], 'le_session_dedup_unique');
            $table->index(['tracking_session_id', 'recorded_at'], 'le_session_recorded_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_events');
    }
};
