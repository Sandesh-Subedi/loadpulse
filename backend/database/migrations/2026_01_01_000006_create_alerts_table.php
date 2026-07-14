<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracking_session_id')->constrained('tracking_sessions');
            // geofence_arrival|geofence_departure|gone_dark|recovered|fraud_signal
            $table->string('type', 32);
            $table->string('message');
            $table->json('payload')->nullable();
            $table->timestamp('created_at', 3);
            $table->timestamp('acknowledged_at')->nullable();

            $table->index(['tracking_session_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        // Queue failure record (redis queue driver stores failures here).
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('alerts');
    }
};
