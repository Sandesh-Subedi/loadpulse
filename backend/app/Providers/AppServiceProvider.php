<?php

namespace App\Providers;

use App\Domain\Tracking\Contracts\HotLocationStore;
use App\Domain\Tracking\Contracts\LocationRepository;
use App\Domain\Tracking\Repositories\EloquentLocationRepository;
use App\Domain\Tracking\Services\GeofenceEvaluator;
use App\Domain\Tracking\Services\LocationIngestService;
use App\Domain\Tracking\Stores\CacheHotLocationStore;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Interfaces -> implementations. Tests swap these for in-memory
        // fakes; a future PostGIS repository or Redis-GEO store slots in
        // here without touching the domain.
        $this->app->bind(LocationRepository::class, EloquentLocationRepository::class);

        $this->app->singleton(HotLocationStore::class, function () {
            return new CacheHotLocationStore(Cache::store());
        });

        $this->app->singleton(GeofenceEvaluator::class, function () {
            return new GeofenceEvaluator(
                requiredStreak: (int) config('tracking.geofence_streak', 2),
            );
        });

        $this->app->bind(LocationIngestService::class, function ($app) {
            return new LocationIngestService(
                repository: $app->make(LocationRepository::class),
                hotStore: $app->make(HotLocationStore::class),
                geofences: $app->make(GeofenceEvaluator::class),
                events: $app->make(Dispatcher::class),
                maxPlausibleSpeedMph: (float) config('tracking.max_plausible_speed_mph', 90),
                jitterFloorMeters: (float) config('tracking.jitter_floor_meters', 30),
            );
        });
    }

    public function boot(): void
    {
        //
    }
}
