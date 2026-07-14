<?php

use App\Http\Controllers\Api\V1\AlertController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\IngestController;
use App\Http\Controllers\Api\V1\TrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Device-facing: trucks (or the simulator) post GPS batches here.
    Route::middleware('auth.device')
        ->post('/ingest/locations', [IngestController::class, 'store']);

    // Dashboard-facing reads. Open for the demo; in production these sit
    // behind auth:sanctum + per-load policies (see docs/ARCHITECTURE.md).
    Route::get('/dashboard/overview', [DashboardController::class, 'overview']);
    Route::get('/loads/{load}/tracking', [TrackingController::class, 'show']);
    Route::get('/loads/{load}/tracking/history', [TrackingController::class, 'history']);
    Route::get('/alerts', [AlertController::class, 'index']);
});
