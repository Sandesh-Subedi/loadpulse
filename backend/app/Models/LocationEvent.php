<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationEvent extends Model
{
    public $timestamps = false; // append-only; recorded_at/received_at are explicit

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'speed_mph' => 'float',
            'accuracy_m' => 'float',
            'recorded_at' => 'immutable_datetime',
            'received_at' => 'immutable_datetime',
        ];
    }

    public function trackingSession(): BelongsTo
    {
        return $this->belongsTo(TrackingSession::class);
    }
}
