<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Historical demonstration only; production must schedule explicit tenant/actor inputs.
if (config('inspectra-notifications.demo_schedule') === true && !app()->environment('production')) {
    Schedule::command(
        'inspectra:generate-tasks',
        [
            '01m9f4n8554yk8d1ese56a4p4x',
            'inspector@example.test',
            '--limit' => 30,
        ]
    )
        ->name('inspectra-generate-tasks-demo-a')
        ->everyMinute()
        ->withoutOverlapping(10);
}

// Independent opt-in flags inside each command; no mail from the generator.
Schedule::command('inspectra:notifications:generate')->everyFifteenMinutes()->withoutOverlapping(30);
Schedule::command('inspectra:notifications:deliver --limit=50')->everyMinute()->withoutOverlapping(30);

// Separate FCM queue; independent from the existing email queue.
Schedule::command('inspectra:push:deliver --limit=25')->everyMinute()->withoutOverlapping(30);
Schedule::command('inspectra:photos:purge --limit=250')->hourly()->withoutOverlapping(30);
