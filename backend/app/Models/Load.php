<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Load extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pickup_lat' => 'float',
            'pickup_lng' => 'float',
            'delivery_lat' => 'float',
            'delivery_lng' => 'float',
            'pickup_radius_m' => 'integer',
            'delivery_radius_m' => 'integer',
        ];
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'broker_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'carrier_id');
    }

    public function trackingSession(): HasOne
    {
        return $this->hasOne(TrackingSession::class);
    }

    /** Geofence definitions used by the GeofenceEvaluator. */
    public function geofences(): array
    {
        return [
            'pickup' => [
                'lat' => $this->pickup_lat,
                'lng' => $this->pickup_lng,
                'radius_m' => $this->pickup_radius_m,
            ],
            'delivery' => [
                'lat' => $this->delivery_lat,
                'lng' => $this->delivery_lng,
                'radius_m' => $this->delivery_radius_m,
            ],
        ];
    }
}
