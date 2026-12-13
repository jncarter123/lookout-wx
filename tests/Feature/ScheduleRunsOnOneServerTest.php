<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;

/*
 * The app runs on more than one host, each with its own scheduler container. An entry
 * without ->onOneServer() runs once per host, so a new schedule that forgets it would
 * poll NWS and prune twice.
 */
test('every scheduled event runs on one server', function () {
    app(Kernel::class)->bootstrap();

    $events = app(Schedule::class)->events();

    $missing = collect($events)
        ->reject(fn (Event $event): bool => $event->onOneServer)
        ->map(fn (Event $event): string => $event->description ?: $event->command)
        ->values()
        ->all();

    expect($events)->not->toBeEmpty()
        ->and($missing)->toBe([]);
});
