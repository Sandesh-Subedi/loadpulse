<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_GEOFENCE_ARRIVAL = 'geofence_arrival';
    public const TYPE_GEOFENCE_DEPARTURE = 'geofence_departure';
    public const TYPE_GONE_DARK = 'gone_dark';
    public const TYPE_RECOVERED = 'recovered';
    public const TYPE_FRAUD_SIGNAL = 'fraud_signal';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'immutable_datetime',
            'acknowledged_at' => 'immutable_datetime',
        ];
    }

    public function trackingSession(): BelongsTo
    {
        return $this->belongsTo(TrackingSession::class);
    }
}
