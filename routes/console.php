<?php

use App\Jobs\PollNwsAlerts;
use App\Jobs\PruneAlertChanges;
use App\Jobs\PruneExpiredAlerts;

// Every entry runs ->onOneServer(): the app is deployed to more than one host, and
// without it each host's scheduler runs the job. The lock is in the default cache
// store, which both hosts share. ScheduleRunsOnOneServerTest enforces it.

// Run NWS polling every minute (schedule the job directly)
Schedule::job(new PollNwsAlerts)
    ->everyMinute()
    ->onOneServer()
    ->withoutOverlapping();

// Prune alerts expired more than 24 hours ago, runs daily
Schedule::job(new PruneExpiredAlerts)
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();

// Prune the alert change feed beyond its retention window, runs hourly
Schedule::job(new PruneAlertChanges)
    ->hourly()
    ->onOneServer()
    ->withoutOverlapping();
