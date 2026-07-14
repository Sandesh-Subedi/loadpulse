<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Truck extends Model
{
    protected $guarded = [];

    protected $hidden = ['api_token'];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'carrier_id');
    }

    public function trackingSessions(): HasMany
    {
        return $this->hasMany(TrackingSession::class);
    }

    public function activeSession(): ?TrackingSession
    {
        return $this->trackingSessions()
            ->whereIn('status', [TrackingSession::STATUS_ACTIVE, TrackingSession::STATUS_DARK])
            ->latest('id')
            ->first();
    }
}
