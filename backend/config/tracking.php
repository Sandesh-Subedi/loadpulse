<?php

return [
    // Implied speed (from consecutive coordinates) above which a ping is
    // flagged as a fraud signal. The demo simulator runs time-compressed
    // (~10x), so docker-compose raises this via TRACKING_MAX_SPEED_MPH.
    'max_plausible_speed_mph' => env('TRACKING_MAX_SPEED_MPH', 90),

    // Movements smaller than this are treated as GPS jitter: they never
    // count toward distance traveled or fraud checks.
    'jitter_floor_meters' => env('TRACKING_JITTER_FLOOR_M', 30),

    // A session with no ping for this long is marked "dark".
    'dark_after_seconds' => env('TRACKING_DARK_AFTER_SECONDS', 120),

    // Consecutive pings inside/outside a geofence required before an
    // arrival/departure fires (hysteresis - prevents flapping at docks).
    'geofence_streak' => env('TRACKING_GEOFENCE_STREAK', 2),

    // Minimum seconds between fraud alerts for the same session.
    'fraud_alert_cooldown_seconds' => env('TRACKING_FRAUD_COOLDOWN', 300),
];
