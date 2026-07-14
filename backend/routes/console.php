<?php

use Illuminate\Support\Facades\Schedule;

// Gone-dark detection: sub-minute scheduling (Laravel 11) so the demo
// reacts quickly. Production would run every minute with a larger threshold.
Schedule::command('tracking:sweep-dark')->everyThirtySeconds();
