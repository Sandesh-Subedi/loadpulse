<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrackingSession extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DARK = 'dark';
    public const STATUS_COMPLETED = 'completed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'last_ping_at' => 'immutable_datetime',
            'last_lat' => 'float',
            'last_lng' => 'float',
            'last_speed_mph' => 'float',
            'distance_traveled_m' => 'float',
            'geofence_states' => 'array',
        ];
    }

    public function load_(): BelongsTo
    {
        // Named load_() because Model::load() is taken by Eloquent.
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function locationEvents(): HasMany
    {
        return $this->hasMany(LocationEvent::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function isTrackable(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_DARK], true);
    }
}
