<?php

namespace App\Listeners;

use App\Domain\Tracking\Events\SuspiciousSpeedDetected;
use App\Models\Alert;

class RecordFraudAlert
{
    public function handle(SuspiciousSpeedDetected $event): void
    {
        // Cooldown: one fraud alert per session per N seconds. A spoofed
        // device pings continuously - one alert per burst is actionable,
        // three hundred are noise.
        $cooldown = (int) config('tracking.fraud_alert_cooldown_seconds', 300);

        $recent = Alert::query()
            ->where('tracking_session_id', $event->session->id)
            ->where('type', Alert::TYPE_FRAUD_SIGNAL)
            ->where('created_at', '>=', now()->subSeconds($cooldown))
            ->exists();

        if ($recent) {
            return;
        }

        Alert::create([
            'tracking_session_id' => $event->session->id,
            'type' => Alert::TYPE_FRAUD_SIGNAL,
            'message' => sprintf(
                'Fraud signal: truck %s jumped %.0f mi (implied %s mph)',
                $event->session->truck->label,
                $event->jumpMeters / 1609.344,
                $event->impliedMph > 0 ? number_format($event->impliedMph) : '∞',
            ),
            'payload' => [
                'implied_mph' => $event->impliedMph,
                'jump_meters' => $event->jumpMeters,
                'lat' => $event->ping->lat,
                'lng' => $event->ping->lng,
                'recorded_at' => $event->ping->recordedAt->toIso8601String(),
            ],
            'created_at' => now(),
        ]);
    }
}
