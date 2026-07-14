<?php

namespace App\Console\Commands;

use App\Domain\Tracking\Events\TruckWentDark;
use App\Models\TrackingSession;
use Illuminate\Console\Command;
use Illuminate\Contracts\Events\Dispatcher;

class SweepDarkSessions extends Command
{
    protected $signature = 'tracking:sweep-dark';

    protected $description = 'Mark active sessions with no recent ping as dark and alert';

    public function handle(Dispatcher $events): int
    {
        $threshold = now()->subSeconds((int) config('tracking.dark_after_seconds', 120));

        // Index-backed: (status, last_ping_at). Never scans the events table.
        $stale = TrackingSession::query()
            ->where('status', TrackingSession::STATUS_ACTIVE)
            ->whereNotNull('last_ping_at')
            ->where('last_ping_at', '<', $threshold)
            ->with('truck')
            ->get();

        foreach ($stale as $session) {
            $session->update(['status' => TrackingSession::STATUS_DARK]);
            $events->dispatch(new TruckWentDark($session));
            $this->info("Session {$session->id} ({$session->truck->label}) marked dark.");
        }

        return self::SUCCESS;
    }
}
